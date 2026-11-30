<?php

require_once "../Config/connDB.php";
$conn = $connDB->getConn();

$callNo = $_POST['callNo'];
$title = $_POST["title"];
$author = $_POST["author"];
$copyright = $_POST["copyright"];
$publisher= $_POST["publisher"];


try {
    $sql = "INSERT INTO tblbooks (CallNo, Title, Author, Copyright, Publisher, Remarks) VALUES (?, ?, ?, ?, ?, ?)";
    // Prepare the SQL query template
    $stmt = $conn->prepare($sql);
    // Execute with values
    $stmt->execute([$callNo, $title, $author, $copyright, $publisher, "Available"]);

    header("Location: ../View/superAdmin.php?msg=added");
    exit();
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();

    header("Location: ../View/superAdmin.php?msg=error");
    exit();
}


?>