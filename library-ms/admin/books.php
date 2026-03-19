<?php
include '../includes/header.php';
$page_title = 'Manage Books';
require_once '../includes/auth.php';
require_login();
require_once '../includes/db.php';

$edit_id  = 0;
$edit_row = [];
$error    = '';

// STEP 1: read ?edit only if not POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
}

// STEP 2: handle POST (ADD / UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $book_number  = trim($_POST['book_number'] ?? '');
    $title        = trim($_POST['title'] ?? '');
    $year         = (int)($_POST['year'] ?? 0);
    $category     = $_POST['category'] ?? '';
    $subjects     = trim($_POST['subjects'] ?? '');
    $author       = trim($_POST['author'] ?? '');
    $total_copies = (int)($_POST['total_copies'] ?? 0);
    $posted_edit  = (int)($_POST['edit_id'] ?? 0);

    if (!$book_number || !$title || !$year || !$category || !$author || $total_copies <= 0) {
        $error   = "Please fill all required fields (Book No., Title, Year, Category, Author, Copies).";
        $edit_id = $posted_edit;
    } else {
        if ($posted_edit > 0) {
            // UPDATE
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE books 
                 SET book_number=?, title=?, year=?, category=?, subjects=?, author=?, total_copies=? 
                 WHERE id=?"
            );
            mysqli_stmt_bind_param(
                $stmt,
                "ssisssii",
                $book_number, $title, $year, $category, $subjects, $author, $total_copies, $posted_edit
            );
            if (mysqli_stmt_execute($stmt)) {
                // silent redirect
                header("Location: books.php");
                exit;
            } else {
                if (mysqli_errno($conn) == 1062) {
                    $error = "Book number already exists. Please use a different Book No.";
                } else {
                    $error = "Update failed: " . mysqli_error($conn);
                }
                $edit_id = $posted_edit;
            }
        } else {
            // ADD NEW
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO books 
                 (book_number, title, year, category, subjects, author, total_copies) 
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param(
                $stmt,
                "ssisssi",
                $book_number, $title, $year, $category, $subjects, $author, $total_copies
            );
            if (mysqli_stmt_execute($stmt)) {
                // silent redirect
                header("Location: books.php");
                exit;
            } else {
                if (mysqli_errno($conn) == 1062) {
                    $error = "Book number already exists. Please use a different Book No.";
                } else {
                    $error = "Add failed: " . mysqli_error($conn);
                }
            }
        }
    }
}

// STEP 3: load edit row when needed
if ($edit_id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM books WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $result   = mysqli_stmt_get_result($stmt);
    $edit_row = mysqli_fetch_assoc($result) ?: [];
    if (!$edit_row) {
        $error  = "Book ID $edit_id not found.";
        $edit_id = 0;
    }
}

// STEP 4: delete
if (isset($_GET['delete']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $del_id = (int)$_GET['delete'];
    $stmt   = mysqli_prepare($conn, "DELETE FROM books WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $del_id);
    if (mysqli_stmt_execute($stmt)) {
        header("Location: books.php");
        exit;
    } else {
        $error = "Delete failed: " . mysqli_error($conn);
    }
}

// STEP 5: load table - FRESH DATA
$stmt = mysqli_prepare($conn, "SELECT * FROM books ORDER BY category, title");
mysqli_stmt_execute($stmt);
$table_result = mysqli_stmt_get_result($stmt);
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">Manage Books</h2>
        <a href="index.php" class="btn btn-outline-primary">
            <i class="bi bi-house"></i> Dashboard
        </a>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- FORM -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><?php echo $edit_id ? 'Edit Book #' . $edit_id : 'Add New Book'; ?></h5>
        </div>
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="edit_id" value="<?php echo $edit_id; ?>">

                <div class="row g-3">
                    <div class="col-lg-2 col-md-3">
                        <label class="form-label fw-semibold">Book No. <span class="text-danger">*</span></label>
                        <input type="text" name="book_number" class="form-control" required
                               value="<?php echo htmlspecialchars($edit_row['book_number'] ?? ''); ?>">
                    </div>
                    <div class="col-lg-4 col-md-5">
                        <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" required
                               value="<?php echo htmlspecialchars($edit_row['title'] ?? ''); ?>">
                    </div>
                    <div class="col-lg-2 col-md-4">
                        <label class="form-label fw-semibold">Year <span class="text-danger">*</span></label>
                        <input type="number" name="year" class="form-control" min="1900" max="<?php echo date('Y')+1; ?>" required
                               value="<?php echo htmlspecialchars($edit_row['year'] ?? date('Y')); ?>">
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                        <select name="category" class="form-select" required>
                            <?php
                            $cats = ['Textbooks','Workbooks','Journals','Dictionaries','Research paper','Reference','Fiction'];
                            $cur  = $edit_row['category'] ?? '';
                            foreach ($cats as $c): ?>
                                <option value="<?php echo htmlspecialchars($c); ?>" <?php echo $cur===$c ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label fw-semibold">Total Copies <span class="text-danger">*</span></label>
                        <input type="number" name="total_copies" class="form-control" min="1" max="100" required
                               value="<?php echo htmlspecialchars($edit_row['total_copies'] ?? 1); ?>">
                    </div>
                </div>

                <div class="row g-3 mt-3">
                    <div class="col-lg-4">
                        <label class="form-label">Subjects</label>
                        <input type="text" name="subjects" class="form-control"
                               placeholder="e.g. Math, Physics, Algebra"
                               value="<?php echo htmlspecialchars($edit_row['subjects'] ?? ''); ?>">
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label fw-semibold">Author <span class="text-danger">*</span></label>
                        <input type="text" name="author" class="form-control" required
                               value="<?php echo htmlspecialchars($edit_row['author'] ?? ''); ?>">
                    </div>
                    <div class="col-lg-4 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-success flex-fill">
                            <i class="bi bi-<?php echo $edit_id ? 'pencil' : 'plus'; ?>-circle"></i>
                            <?php echo $edit_id ? 'Update Book' : 'Add New Book'; ?>
                        </button>
                        <?php if ($edit_id): ?>
                            <a href="books.php" class="btn btn-outline-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- TABLE -->
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Books Library (<?php echo mysqli_num_rows($table_result); ?> total)</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 60px;">ID</th>
                            <th>Book No.</th>
                            <th>Title</th>
                            <th style="width: 80px;">Year</th>
                            <th style="width: 120px;">Category</th>
                            <th style="width: 120px;">Subjects</th>
                            <th style="width: 150px;">Author</th>
                            <th style="width: 80px;">Copies</th>
                            <th style="width: 160px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        mysqli_data_seek($table_result, 0);
                        while ($row = mysqli_fetch_assoc($table_result)): 
                        ?>
                        <tr>
                            <td><strong>#<?php echo $row['id']; ?></strong></td>
                            <td><code><?php echo htmlspecialchars($row['book_number']); ?></code></td>
                            <td><?php echo htmlspecialchars($row['title']); ?></td>
                            <td class="text-center"><?php echo $row['year']; ?></td>
                            <td>
                                <span class="badge bg-info text-dark px-2 py-1">
                                    <?php echo htmlspecialchars($row['category']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($row['subjects'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars($row['author']); ?></td>
                            <td class="text-center">
                                <span class="badge bg-primary fs-6"><?php echo $row['total_copies']; ?></span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-outline-warning">Edit</a>
                                    <a href="?delete=<?php echo $row['id']; ?>"
                                       class="btn btn-outline-danger"
                                       onclick="return confirm('Delete book #<?php echo $row['id']; ?>?');">
                                        Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>

                        <?php if (mysqli_num_rows($table_result) == 0): ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-book-half display-4 opacity-25 mb-3 d-block"></i>
                                <h5>No books in library</h5>
                                <p class="mb-0">Add your first book using the form above!</p>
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
