<?php 
include '../includes/header.php'; 
$page_title = 'Manage Borrowers';
require_once '../includes/auth.php'; 
require_login(); 
require_once '../includes/db.php';

$edit_id  = 0;
$edit_row = [];
$error    = '';

// STEP 1: Handle GET ?edit only if NOT POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
}

// STEP 2: PROCESS POST (ADD / UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $grade_level = trim($_POST['grade_level'] ?? '');
    $section     = trim($_POST['section'] ?? '');
    $gender      = $_POST['gender'] ?? '';
    $user_type   = $_POST['user_type'] ?? 'Student';
    $posted_edit = (int)($_POST['edit_id'] ?? 0);

    if ($name === '' || $grade_level === '' || $section === '' || $gender === '' || $user_type === '') {
        $error   = "Please fill all required fields.";
        $edit_id = $posted_edit;
    } else {
        if ($posted_edit > 0) {
            // UPDATE MODE
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE borrowers 
                 SET name=?, grade_level=?, section=?, gender=?, user_type=? 
                 WHERE id=?"
            );
            mysqli_stmt_bind_param(
                $stmt,
                "sssssi",
                $name, $grade_level, $section, $gender, $user_type, $posted_edit
            );
            if (mysqli_stmt_execute($stmt)) {
                // Silent redirect (no message)
                header("Location: borrowers.php");
                exit;
            } else {
                $error   = "Update failed: " . mysqli_error($conn);
                $edit_id = $posted_edit;
            }
        } else {
            // ADD NEW MODE
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO borrowers (name, grade_level, section, gender, user_type) 
                 VALUES (?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param(
                $stmt,
                "sssss",
                $name, $grade_level, $section, $gender, $user_type
            );
            if (mysqli_stmt_execute($stmt)) {
                header("Location: borrowers.php");
                exit;
            } else {
                $error = "Add failed: " . mysqli_error($conn);
            }
        }
    }
}

// STEP 3: LOAD EDIT ROW (GET ONLY)
if ($edit_id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM borrowers WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $result   = mysqli_stmt_get_result($stmt);
    $edit_row = mysqli_fetch_assoc($result) ?: [];
    if (!$edit_row) {
        $error  = "Borrower ID $edit_id not found.";
        $edit_id = 0;
    }
}

// STEP 4: DELETE (GET ONLY)
if (isset($_GET['delete']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $del_id = (int)$_GET['delete'];

    // Delete borrowings first
    $stmt = mysqli_prepare($conn, "DELETE FROM borrowings WHERE borrower_id=?");
    mysqli_stmt_bind_param($stmt, "i", $del_id);
    mysqli_stmt_execute($stmt);

    $stmt = mysqli_prepare($conn, "DELETE FROM borrowers WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $del_id);
    if (mysqli_stmt_execute($stmt)) {
        header("Location: borrowers.php");
        exit;
    } else {
        $error = "Delete failed: " . mysqli_error($conn);
    }
}

// STEP 5: LOAD TABLE DATA
$stmt = mysqli_prepare($conn, "SELECT * FROM borrowers ORDER BY user_type ASC, name ASC");
mysqli_stmt_execute($stmt);
$table_result = mysqli_stmt_get_result($stmt);
?>

<div class="container-fluid py-4">
    <!-- Header + Navigation -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>👥 Manage Borrowers</h2>
            <small class="text-muted">
                Add, edit, or delete borrowers (Total: <?php echo mysqli_num_rows($table_result); ?>)
            </small>
        </div>
        <div class="btn-group" role="group">
            <a href="index.php" class="btn btn-outline-primary">
                Dashboard
            </a>
            <a href="books.php" class="btn btn-outline-info">
                📚 Manage Books
            </a>
            <a href="borrow.php" class="btn btn-outline-success">
                🔄 Borrow/Return
            </a>
        </div>
    </div>

    <!-- Only error messages (no success alerts) -->
    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Form -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">
                <?php echo $edit_id ? 'Edit Borrower' : 'Add New Borrower'; ?>
                <span class="badge <?php echo $edit_id ? 'bg-warning text-dark' : 'bg-success'; ?>">
                    <?php echo $edit_id ? "ID #$edit_id" : 'ADD MODE'; ?>
                </span>
            </h5>
        </div>
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="edit_id" value="<?php echo $edit_id; ?>">

                <div class="row g-3">
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input class="form-control" name="name"
                               value="<?php echo htmlspecialchars($edit_row['name'] ?? ''); ?>" required>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label fw-semibold">Grade/Position <span class="text-danger">*</span></label>
                        <input class="form-control" name="grade_level"
                               value="<?php echo htmlspecialchars($edit_row['grade_level'] ?? ''); ?>" required>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label fw-semibold">Section/Dept <span class="text-danger">*</span></label>
                        <input class="form-control" name="section"
                               value="<?php echo htmlspecialchars($edit_row['section'] ?? ''); ?>" required>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label fw-semibold">Gender <span class="text-danger">*</span></label>
                        <select class="form-select" name="gender" required>
                            <option value="">Select</option>
                            <option value="M" <?php echo ($edit_row['gender']??'')=='M' ? 'selected' : ''; ?>>Male (M)</option>
                            <option value="F" <?php echo ($edit_row['gender']??'')=='F' ? 'selected' : ''; ?>>Female (F)</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label fw-semibold">Type <span class="text-danger">*</span></label>
                        <select class="form-select" name="user_type" required>
                            <option value="Student" <?php echo ($edit_row['user_type']??'Student')=='Student' ? 'selected' : ''; ?>>Student</option>
                            <option value="Faculty" <?php echo ($edit_row['user_type']??'')=='Faculty' ? 'selected' : ''; ?>>Faculty</option>
                        </select>
                    </div>
                    <div class="col-lg-1 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-success flex-fill">
                            <?php echo $edit_id ? 'Update' : 'Add'; ?>
                        </button>
                        <?php if ($edit_id): ?>
                            <a href="borrowers.php" class="btn btn-outline-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white">
            <h6 class="mb-0">📋 Borrowers List (<?php echo mysqli_num_rows($table_result); ?> registered)</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Type</th>
                            <th>Name</th>
                            <th>Grade/Pos</th>
                            <th>Section</th>
                            <th>Gender</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        mysqli_data_seek($table_result, 0);
                        while ($row = mysqli_fetch_assoc($table_result)): 
                        ?>
                        <tr>
                            <td><strong>#<?php echo $row['id']; ?></strong></td>
                            <td>
                                <span class="badge fs-6 px-3 py-2 fw-semibold 
                                    <?php echo $row['user_type']=='Faculty' ? 'bg-warning text-dark' : 'bg-primary'; ?>">
                                    <?php echo $row['user_type']; ?>
                                </span>
                            </td>
                            <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['grade_level']); ?></td>
                            <td><?php echo htmlspecialchars($row['section']); ?></td>
                            <td class="text-center">
                                <span class="badge bg-secondary px-2"><?php echo $row['gender']; ?></span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-outline-warning">Edit</a>
                                    <a href="?delete=<?php echo $row['id']; ?>" 
                                       class="btn btn-outline-danger" 
                                       onclick="return confirm('Delete borrower #<?php echo $row['id']; ?> and all their borrowings?\n\nThis cannot be undone!')">
                                        Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>

                        <?php if (mysqli_num_rows($table_result) == 0): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-people fs-1 opacity-50 d-block mb-3"></i>
                                <h5>No borrowers registered</h5>
                                <p class="mb-0">Add your first borrower using the form above!</p>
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
