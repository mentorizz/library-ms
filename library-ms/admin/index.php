<?php 
include '../includes/header.php'; 
$page_title = 'Admin Dashboard';
require_once '../includes/auth.php';
require_login();
require_once '../includes/db.php';

$borrowers_count = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM borrowers"))[0];
$books_count = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM books"))[0];
$active_borrows = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM borrowings WHERE returned=0"))[0];
?>
<h2>Dashboard</h2>
<div class="row">
    <div class="col-md-4"><div class="card"><div class="card-body"><h5><?php echo $borrowers_count; ?> Borrowers</h5><a href="borrowers.php" class="btn btn-primary">Manage</a></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><h5><?php echo $books_count; ?> Books</h5><a href="books.php" class="btn btn-primary">Manage</a></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><h5><?php echo $active_borrows; ?> Active Borrows</h5><a href="borrow.php" class="btn btn-primary">Manage</a></div></div></div>
</div>
<?php include '../includes/footer.php'; // Close body + scripts ?>
