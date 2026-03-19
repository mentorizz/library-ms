<?php include 'includes/header1.php'; $page_title = 'Book Catalog'; require_once 'includes/db.php'; 
$search = $_GET['search'] ?? '';
$q = $search ? "WHERE title LIKE '%$search%' OR book_number LIKE '%$search%' OR author LIKE '%$search%'" : '';
$result = mysqli_query($conn, "SELECT b.*, (b.total_copies - COALESCE((SELECT COUNT(*) FROM borrowings br WHERE br.book_id = b.id AND br.returned=0), 0)) AS available FROM books b $q");
?>
<h2>Online Public Access Catalogue</h2>
<input class="form-control mb-3" placeholder="Search title, number, author..." value="<?php echo $search; ?>">
<table class="table">
    <thead><tr><th>Number</th><th>Title</th><th>Year</th><th>Category</th><th>Subjects</th><th>Author</th><th>Available Copies</th></tr></thead>
    <tbody>
<?php while($row = mysqli_fetch_assoc($result)): ?>
    <tr><td><?php echo $row['book_number']; ?></td><td><?php echo $row['title']; ?></td><td><?php echo $row['year']; ?></td><td><?php echo $row['category']; ?></td><td><?php echo $row['subjects']; ?></td><td><?php echo $row['author']; ?></td><td><strong><?php echo max(0, $row['available']); ?></strong></td></tr>
<?php endwhile; ?>
    </tbody>
</table>
<?php include 'includes/footer.php'; ?>
