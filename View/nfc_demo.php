<?php
session_start();
require_once "../Config/connDB.php";

$bridge = "http://127.0.0.1:8765";

function bridgeCall(string $path, ?array $body = null): array {
    global $bridge;
    $ch = curl_init($bridge . $path);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3);

    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);

    if ($response === false || $status >= 400) {
        throw new RuntimeException("Bridge unavailable or returned an error.");
    }
    return json_decode($response, true) ?? [];
}

function jsonOut(array $data): never {
    header("Content-Type: application/json");
    echo json_encode($data);
    exit;
}

function startReader(string $mode): void {
    $op = bin2hex(random_bytes(6));
    $_SESSION["nfc_op"] = [
        "id" => $op,
        "mode" => $mode,
        "stage" => "member",
        "member" => null,
        "started" => time()
    ];
    bridgeCall("/command", ["command" => "READ|$op|$mode"]);
}

function finishLoan(PDO $db, array $op, string $bookId): string {
    $memberId = $op["member"];

    if ($op["mode"] === "BORROW") {
        $db->beginTransaction();
        try {
            $q = $db->prepare("SELECT Remarks FROM tblBooks WHERE AccessionNo = ? FOR UPDATE");
            $q->execute([$bookId]);
            $book = $q->fetch(PDO::FETCH_ASSOC);
            if (!$book) throw new RuntimeException("Book not found.");
            if ($book["Remarks"] !== "Available") throw new RuntimeException("Book is not available.");

            $q = $db->prepare("SELECT COUNT(*) FROM tblBookLoans
                               WHERE MembershipID = ? AND DateReturned IS NULL");
            $q->execute([$memberId]);
            if ((int)$q->fetchColumn() >= 3) throw new RuntimeException("Member has reached the loan limit.");

            $q = $db->prepare("SELECT COUNT(*) FROM tblBookLoans
                               WHERE MembershipID = ? AND AccessionNo = ? AND DateReturned IS NULL");
            $q->execute([$memberId, $bookId]);
            if ((int)$q->fetchColumn() > 0) throw new RuntimeException("Member already has this book.");

            $q = $db->prepare("INSERT INTO tblBookLoans
                (AccessionNo, MembershipID, DateBorrowed, DueDate, Status)
                VALUES (?, ?, CURRENT_DATE, DATE_ADD(CURRENT_DATE, INTERVAL 7 DAY), 'borrowed')");
            $q->execute([$bookId, $memberId]);

            $q = $db->prepare("UPDATE tblBooks SET Remarks = 'Borrowed'
                               WHERE AccessionNo = ? AND Remarks = 'Available'");
            $q->execute([$bookId]);
            if ($q->rowCount() !== 1) throw new RuntimeException("Book availability changed.");

            $db->commit();
            return "Borrow recorded.";
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    $db->beginTransaction();
    try {
        $q = $db->prepare("SELECT BorrowID, DateReturned FROM tblBookLoans
                           WHERE MembershipID = ? AND AccessionNo = ?
                             AND DateReturned IS NULL FOR UPDATE");
        $q->execute([$memberId, $bookId]);
        $loan = $q->fetch(PDO::FETCH_ASSOC);
        if (!$loan) throw new RuntimeException("No active loan found for this member and book.");

        $q = $db->prepare("UPDATE tblBookLoans
                           SET DateReturned = CURRENT_DATE, Status = 'returned'
                           WHERE BorrowID = ? AND DateReturned IS NULL");
        $q->execute([$loan["BorrowID"]]);
        if ($q->rowCount() !== 1) throw new RuntimeException("Could not return the loan.");

        $q = $db->prepare("UPDATE tblBooks SET Remarks = 'Available' WHERE AccessionNo = ?");
        $q->execute([$bookId]);
        $db->commit();
        return "Return recorded.";
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

if (isset($_GET["api"])) {
    try {
        if ($_GET["api"] === "start") {
            $mode = $_POST["mode"] ?? "";
            if (!in_array($mode, ["BORROW", "RETURN"], true)) throw new RuntimeException("Invalid operation.");
            startReader($mode);
            jsonOut(["ok" => true, "message" => "Scan the member tag."]);
        }

        if ($_GET["api"] === "write") {
            $type = $_POST["type"] ?? "";
            $id = trim($_POST["id"] ?? "");
            if (!in_array($type, ["M", "A"], true) ||
                !preg_match('/^[A-Za-z0-9_-]{1,28}$/', $id)) {
                throw new RuntimeException("Enter a valid ID.");
            }
            $op = bin2hex(random_bytes(6));
            $_SESSION["nfc_op"] = ["id" => $op, "mode" => "WRITE", "started" => time()];
            bridgeCall("/command", ["command" => "WRITE|$op|$type:$id"]);
            jsonOut(["ok" => true, "message" => "Tap a blank or writable tag now."]);
        }

        if ($_GET["api"] === "poll") {
            $db = $connDB->getConn();
            $op = $_SESSION["nfc_op"] ?? null;
            if (!$op || time() - $op["started"] > 120) {
                unset($_SESSION["nfc_op"]);
                jsonOut(["ok" => true, "message" => "No active operation."]);
            }

            $messages = [];
            foreach (bridgeCall("/events") as $event) {
                $line = $event["line"] ?? "";
                $parts = explode("|", $line);
                if (count($parts) < 2 || ($parts[1] ?? "") !== $op["id"]) continue;

                if ($parts[0] === "WRITE_OK") {
                    $messages[] = "Tag written: " . ($parts[2] ?? "");
                    unset($_SESSION["nfc_op"]);
                    break;
                }

                if ($parts[0] === "WRITE_ERROR" || $parts[0] === "TIMEOUT") {
                    $messages[] = "Operation failed: " . $line;
                    unset($_SESSION["nfc_op"]);
                    break;
                }

                if ($parts[0] === "TAG") {
                    $tag = $parts[2] ?? "";
                    if (!preg_match('/^([MA]):([A-Za-z0-9_-]{1,28})$/', $tag, $m)) {
                        $messages[] = "Invalid tag value.";
                        continue;
                    }

                    if ($op["stage"] === "member") {
                        if ($m[1] !== "M") {
                            $messages[] = "Expected a member tag.";
                            continue;
                        }
                        $op["member"] = $m[2];
                        $op["stage"] = "book";
                        $_SESSION["nfc_op"] = $op;
                        bridgeCall("/command", ["command" => "READ|{$op["id"]}|{$op["mode"]}"]);
                        $messages[] = "Member recognized. Scan the book tag.";
                    } else {
                        if ($m[1] !== "A") {
                            $messages[] = "Expected a book tag.";
                            continue;
                        }
                        $messages[] = finishLoan($db, $op, $m[2]);
                        unset($_SESSION["nfc_op"]);
                        break;
                    }
                }
            }
            jsonOut(["ok" => true, "messages" => $messages]);
        }

        throw new RuntimeException("Unknown API action.");
    } catch (Throwable $e) {
        http_response_code(400);
        jsonOut(["ok" => false, "error" => $e->getMessage()]);
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Library NFC Demo</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
</head>
<body class="bg-light">
    <main class="container py-5">
    <h1 class="mb-4 fw-bold"><i class="bi bi-upc-scan me-3"></i>Library NFC</h1>
    <div id="status" class="alert alert-secondary mt-3  ">Ready.</div>

    <div class="card mb-4">
        <div class="card-body pb-4">
        <h2 class="h5 fw-bold mb-4">Write a tag</h2>
        <div class="row g-3">
            <div class="col-md-6">
            <label class="form-label" for="memberId">Member ID</label>
            <input class="form-control" id="memberId" autocomplete="off">
            <button class="btn btn-outline-primary mt-4" onclick="writeTag('M','memberId')">
                Write member tag
            </button>
            </div>
            <div class="col-md-6">
            <label class="form-label" for="accessionNo">Accession No.</label>
            <input class="form-control" id="accessionNo" autocomplete="off">
            <button class="btn btn-outline-primary mt-4" onclick="writeTag('A','accessionNo')">
                Write book tag
            </button>
            </div>
        </div>
        </div>
    </div>

    <div class="d-flex gap-3">
        <button class="btn btn-success" onclick="start('BORROW')"><i class="bi bi-bag-plus me-2"></i>Borrow book</button>
        <button class="btn btn-warning" onclick="start('RETURN')"><i class="bi bi-arrow-return-left me-2"></i>Return book</button>
    </div>
    </main>

    <script>
        const statusBox = document.getElementById("status");

        async function postApi(action, data) {
        const body = new URLSearchParams(data);
        const r = await fetch("?api=" + action, {method:"POST", body});
        const j = await r.json();
        if (!r.ok || !j.ok) throw new Error(j.error || "Request failed");
        return j;
        }
        async function start(mode) {
        try {
            const j = await postApi("start", {mode});
            statusBox.textContent = j.message;
        } catch (e) { statusBox.textContent = e.message; }
        }
        async function writeTag(type, inputId) {
        try {
            const id = document.getElementById(inputId).value.trim();
            const j = await postApi("write", {type, id});
            statusBox.textContent = j.message;
        } catch (e) { statusBox.textContent = e.message; }
        }
        async function poll() {
        try {
            const r = await fetch("?api=poll");
            const j = await r.json();
            if (j.messages?.length) statusBox.textContent = j.messages.join(" ");
        } catch (_) {}
        }
        setInterval(poll, 1000);
    </script>
</body>
</html>
