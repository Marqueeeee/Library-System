<?php /* Dashboard stats cards - included by adminDash.php ($conn is available here) */ ?>
<!-- ============== DASHBOARD SECTION ============== -->
<?php require_once "../Controller/loanCharts.php"; ?>
<!-- take-home books -->
<div id="section-dashboard" class="section active">

    <!-- Toolbar -->
    <!-- <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h1 class="h4 mb-0">Dashboard</h1>
                    
                </div> -->

    <!-- //Status-cards -->
    <div class="row card-stat">
        <div class="col-sm-2 ">
            <div class="btn stat-card" data-section="books" onclick="showSection(this);"
                style="background-color: #045224;">
                <i class="bi bi-stack stat-icon"></i>
                <div>
                    <?php countBooks($conn); ?>
                    <div class="stat-label">Total <br> Book Accessions</div>
                </div>
            </div>
        </div>
        <!-- <div class="col-sm-2">
                        <div class="btn stat-card" data-section="books" onclick="showSection(this);" style="background-color: #116434;">
                            <i class="bi bi-book-half stat-icon"></i>
                            <div>
                                <?php countBooks($conn); ?>
                                <div class="stat-label">Total Book Compilations</div>
                            </div>
                        </div>
                    </div> -->
        <div class="col-sm-2">
            <div class="btn stat-card" data-section="members" onclick="showSection(this);"
                style="background-color: #287936 ;">
                <i class="bi bi-people-fill stat-icon"></i>
                <div>
                    <?php countMembers($conn); ?>
                    <div class="stat-label">Registered <br> Members</div>
                </div>
            </div>
        </div>
        <div class="col-sm-2">
            <div class="btn stat-card" data-section="faculty" onclick="showSection(this);"
                style="background-color: #268d3c;">
                <i class="bi bi-person-badge stat-icon"></i>
                <div>
                    <?php countFaculty($conn); ?>
                    <div class="stat-label">Staff <br> Members</div>
                </div>
            </div>
        </div>
        <div class="col-sm-2">
            <div class="btn stat-card" data-section="borrowed" onclick="showSection(this);"
                style="background-color: #58a32d;">
                <i class="bi bi-bag-plus-fill stat-icon"></i>
                <div>
                    <?php countBorrowedBooks($conn); ?>
                    <div class="stat-label">Books <br> Borrowed</div>
                </div>
            </div>
        </div>
        <div class="col-sm-2">
            <div class="btn stat-card" data-section="returned" onclick="showSection(this);"
                style="background-color: #3cac20; ;">
                <i class="bi bi-back stat-icon"></i>
                <div>
                    <?php countReturnedBooks($conn); ?>
                    <div class="stat-label">Books <br> Returned</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search bar -->
    <!-- <div class="reports-toolbar">
                    <div class="toolbar">
                        <div class="input-group ">
                            <span class="input-group-text"><i class="bi bi-search me-3"></i></span>
                            <input type="text" name="member-search" id="member-search" class="form-control"
                            placeholder="Search anything ..." oninput="filterTable('booksTable', this.value)">

                            
                        </div>
                    </div>
                </div> -->


    <!-- Charts -->
    <?php renderLoanCharts($conn, 7); ?>
    <!-- <div class="col-lg-3 ">
                        <div class="card border-0 w-100 h-100">
                                <div class="card-body p-2 most-borrowed-body">
                                        <h2 class="h6 card-title">Recently Borrowed Book</h2>
                                         <select id="range" class="form-select-sm most-borrowed-toolbar">
                                            <option value="this-week" selected>This week</option>
                                            <option value="this-month" >This month</option>
                                            <option value="this-last-month" >Last month</option>
                                            <option value="this-year">This year</option>
                                        </select>

                                    <div class="card-body most-borrowed-book">
                                        <img src="../View/wh.jpg" alt="book-img">

                                        <div class="most-borrowed-title">
                                            <p class="card-text author"> Emily Brontë</p>
                                            <h6 class="card-title">Wuthering Heights</h6>
                                        </div>

                                        <div class="most-borrowed-details">
                                            <p><span>Accession No:</span> 1234 </p>
                                            <p><span>Borrowers:</span> 15</p>
                                        </div>
                                    </div>

                                    <div class="card-body most-borrowed-book">
                                        <img src="../View/wh.jpg" alt="book-img">

                                        <div class="most-borrowed-title">
                                            <p class="card-text author"> Emily Brontë</p>
                                            <h6 class="card-title">Wuthering Heights</h6>
                                        </div>

                                        <div class="most-borrowed-details2">
                                            <p><span>Accession No:</span> 1234 </p>
                                            <p><span>Borrowers:</span> 15</p>
                                        </div>

                                    </div>
                                </div>
                        </div>
                    </div> -->
    <!-- Library table -->
    <div class="row">
        <div class="col-lg-6">
            <div class="card shadow-md bot-analytics w-100">
                <div class="card-body">
                    <h2 class="h6 card-title">Library Monitoring </h2>
                    <div class="top-right">

                        <span class="view-details"><a href="">View Details <i
                                    class=" bi bi-arrow-right  "></i></a></span>
                    </div>
                    <div class="table-responsive">
                        <table class="table lms-table table-striped">
                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Member</th>
                                    <th>Borrow & Due date</th>
                                    <th>Return Date</th>
                                    <th>Fine</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="book-transaction-log">
                                <tr>
                                    <td>Atomic Habits</td>
                                    <td>Fernando Basibas</td>
                                    <td>January 23 - 26, 2025</td>
                                    <td>January 26, 2025</td>
                                    <td> ----- </td>
                                    <td><span class="badge-status badge-returned">Returned</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Library table -->
        <div class="col-lg-6">
            <div class="card shadow-md bot-analytics w-100">
                <div class="card-body">
                    <h2 class="h6 card-title">Recent Activities</h2>
                    <div class="top-right">

                        <span class="view-details"><a href="">View Details <i
                                    class=" bi bi-arrow-right  "></i></a></span>
                    </div>
                    <div class="table-responsive">
                        <table class="table lms-table table-striped">
                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Member</th>
                                    <th>Borrow & Due date</th>
                                    <th>Return Date</th>
                                    <th>Fine</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="book-transaction-log">
                                <tr>
                                    <td>Atomic Habits</td>
                                    <td>Fernando Basibas</td>
                                    <td>January 23 - 26, 2025</td>
                                    <td>January 26, 2025</td>
                                    <td> ----- </td>
                                    <td><span class="badge-status badge-pending">Pending</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="tip" class="badge text-dark fs-6 fw-normal"></div>


</div>



<!-- mini-table for activity logs (activity in last 7 days,  month, year) -->
<!-- book circulation analytics -->