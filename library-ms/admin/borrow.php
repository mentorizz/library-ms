<?php 
include '../includes/header.php'; 
$page_title = 'Manage Borrowing';
require_once '../includes/auth.php'; 
require_login(); 
require_once '../includes/db.php';

// Borrow action (typed name/title)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['borrow'])) {
    $borrower_name = trim($_POST['borrower_name'] ?? '');
    $book_title    = trim($_POST['book_title'] ?? '');
    $date_borrowed = $_POST['date_borrowed'] ?? date('Y-m-d');
    $due_date      = $_POST['due_date'] ?? date('Y-m-d', strtotime($date_borrowed.' +7 days'));

    if ($borrower_name === '' || $book_title === '') {
        $error = "Please type a borrower and a book title.";
    } else {
        // Find borrower ID by name
        $stmt = mysqli_prepare($conn, "SELECT id FROM borrowers WHERE name = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $borrower_name);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $br  = mysqli_fetch_assoc($res);
        $borrower_id = $br['id'] ?? 0;

        // Find book ID by title
        $stmt = mysqli_prepare($conn, "SELECT id, total_copies FROM books WHERE title = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $book_title);
        mysqli_stmt_execute($stmt);
        $res2 = mysqli_stmt_get_result($stmt);
        $bk   = mysqli_fetch_assoc($res2);
        $book_id      = $bk['id'] ?? 0;
        $total_copies = $bk['total_copies'] ?? 0;

        if (!$borrower_id) {
            $error = "Borrower not found. Please make sure the name matches an existing borrower.";
        } elseif (!$book_id) {
            $error = "Book not found. Please make sure the title matches an existing book.";
        } else {
            // Check availability
            $active = mysqli_fetch_row(mysqli_query(
                $conn,
                "SELECT COUNT(*) FROM borrowings WHERE book_id = $book_id AND returned = 0"
            ))[0];

            if ($active < $total_copies) {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO borrowings (borrower_id, book_id, date_borrowed, due_date, returned_date) 
                     VALUES (?, ?, ?, ?, NULL)"
                );
                mysqli_stmt_bind_param($stmt, "iiss", $borrower_id, $book_id, $date_borrowed, $due_date);
                mysqli_stmt_execute($stmt);
                $message = "Borrowed successfully!";
            } else {
                $error = "No available copies for this book.";
            }
        }
    }
}

// Return action with manual date
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_id']) && isset($_POST['returned_date'])) {
    $id            = (int)$_POST['return_id'];
    $returned_date = $_POST['returned_date'] ?: date('Y-m-d');

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE borrowings SET returned=1, returned_date=? WHERE id=?"
    );
    mysqli_stmt_bind_param($stmt, "si", $returned_date, $id);
    if (mysqli_stmt_execute($stmt)) {
        $message = "Marked as returned on $returned_date.";
    } else {
        $error = "Failed to set return date.";
    }
}

// Suggestions for datalist
$borrower_list = mysqli_query($conn, "SELECT name FROM borrowers ORDER BY name");
$book_list     = mysqli_query($conn, "SELECT title FROM books ORDER BY title");

// Borrowings table
$borrowings = mysqli_query(
    $conn,
    "SELECT b.id, br.name, bk.title, b.date_borrowed, b.due_date, b.returned, b.returned_date
     FROM borrowings b 
     JOIN borrowers br ON b.borrower_id=br.id 
     JOIN books bk ON b.book_id=bk.id 
     ORDER BY b.date_borrowed DESC"
);
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">Borrow / Return Books</h2>
            <small class="text-muted">Type borrower and book titles, then set due and return dates.</small>
        </div>
        <div class="btn-group" role="group">
            <a href="index.php" class="btn btn-outline-primary">← Dashboard</a>
            <a href="borrowers.php" class="btn btn-outline-secondary">👥 Borrowers</a>
            <a href="books.php" class="btn btn-outline-info">📚 Books</a>
        </div>
    </div>

    <?php if (!empty($message)): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Borrow Form -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">New Borrow</div>
        <div class="card-body">
            <form method="post">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Borrower (type name)</label>
                        <input type="text" name="borrower_name" class="form-control"
                               list="borrowerNames" placeholder="Start typing borrower name..." required>
                        <datalist id="borrowerNames">
                            <?php while($r = mysqli_fetch_assoc($borrower_list)): ?>
                                <option value="<?php echo htmlspecialchars($r['name']); ?>"></option>
                            <?php endwhile; ?>
                        </datalist>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Book (type title)</label>
                        <input type="text" name="book_title" class="form-control"
                               list="bookTitles" placeholder="Start typing book title..." required>
                        <datalist id="bookTitles">
                            <?php while($r = mysqli_fetch_assoc($book_list)): ?>
                                <option value="<?php echo htmlspecialchars($r['title']); ?>"></option>
                            <?php endwhile; ?>
                        </datalist>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Date Borrowed</label>
                        <input type="date" name="date_borrowed" class="form-control"
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Due Date</label>
                        <input type="date" name="due_date" class="form-control"
                               value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" required>
                    </div>
                </div>
                <div class="mt-3">
                    <button name="borrow" class="btn btn-success">
                        Borrow
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Borrowings List -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            Active & Returned Borrowings
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0" id="borrowingsTable">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Borrower</th>
                            <th>Book</th>
                            <th>Date Borrowed</th>
                            <th>Due Date</th>
                            <th>Returned Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while($row = mysqli_fetch_assoc($borrowings)): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td><?php echo htmlspecialchars($row['title']); ?></td>
                            <td><?php echo $row['date_borrowed']; ?></td>
                            <td><?php echo $row['due_date']; ?></td>
                            <td><?php echo $row['returned_date'] ?: '—'; ?></td>
                            <td>
                                <?php if ($row['returned']): ?>
                                    <span class="badge bg-success">Returned</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Active</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$row['returned']): ?>
                                    <form method="post" class="d-flex align-items-center gap-1">
                                        <input type="hidden" name="return_id" value="<?php echo $row['id']; ?>">
                                        <input type="date" name="returned_date" class="form-control form-control-sm"
                                               value="<?php echo date('Y-m-d'); ?>" required>
                                        <button class="btn btn-sm btn-outline-success"
                                                onclick="return confirm('Mark as returned?');">
                                            Return
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    <?php if (mysqli_num_rows($borrowings) == 0): ?>
                        <tr>
                            <td colspan="8" class="text-center p-4 text-muted">
                                No borrowings yet.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
