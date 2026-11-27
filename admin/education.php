<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$message = $_SESSION['education_message'] ?? '';
$error = $_SESSION['education_error'] ?? '';

unset($_SESSION['education_message'], $_SESSION['education_error']);

if (empty($_SESSION['education_csrf_token'])) {
    $_SESSION['education_csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['education_csrf_token'];

function educationPostString($key, $default = '')
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($csrfToken, $_POST['csrf_token'])
    ) {
        $_SESSION['education_error'] = "Invalid request. Please try again.";
        header("Location: education.php");
        exit;
    }

    $action = educationPostString('action');

    if ($action === 'delete') {

        $deleteIdRaw = $_POST['education_id'] ?? '';

        if (
            !is_string($deleteIdRaw) ||
            filter_var($deleteIdRaw, FILTER_VALIDATE_INT) === false ||
            (int)$deleteIdRaw <= 0
        ) {
            $_SESSION['education_error'] = "Invalid education record.";
        } else {
            $deleteId = (int)$deleteIdRaw;

            $stmt = $conn->prepare("
                DELETE FROM education
                WHERE id = ?
                LIMIT 1
            ");

            $stmt->bind_param("i", $deleteId);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                $_SESSION['education_message'] = "Education deleted successfully!";
            } else {
                $_SESSION['education_error'] = "Education record not found or could not be deleted.";
            }

            $stmt->close();
        }

        header("Location: education.php");
        exit;
    }

    if ($action === 'save') {

        $educationIdRaw = $_POST['education_id'] ?? '0';

        $degree = educationPostString('degree');
        $institution = educationPostString('institution');
        $start_year = educationPostString('start_year');
        $end_year = educationPostString('end_year');
        $result = educationPostString('result');
        $description = educationPostString('description');

        $validId = is_string($educationIdRaw) &&
            filter_var($educationIdRaw, FILTER_VALIDATE_INT) !== false &&
            (int)$educationIdRaw >= 0;

        $educationId = $validId ? (int)$educationIdRaw : 0;

        if (!$validId) {
            $_SESSION['education_error'] = "Invalid education record.";

        } elseif ($degree === '' || $institution === '') {
            $_SESSION['education_error'] = "Degree and institution are required.";

        } elseif (
            strlen($degree) > 150 ||
            strlen($institution) > 200 ||
            strlen($start_year) > 20 ||
            strlen($end_year) > 20 ||
            strlen($result) > 50
        ) {
            $_SESSION['education_error'] = "One or more fields exceed the allowed length.";

        } else {

            if ($educationId > 0) {

                $checkStmt = $conn->prepare("
                    SELECT id FROM education
                    WHERE id = ?
                    LIMIT 1
                ");

                $checkStmt->bind_param("i", $educationId);
                $checkStmt->execute();
                $recordExists = $checkStmt->get_result()->num_rows > 0;
                $checkStmt->close();

                if (!$recordExists) {
                    $_SESSION['education_error'] = "Education record not found.";
                } else {
                    $stmt = $conn->prepare("
                        UPDATE education SET
                            degree = ?,
                            institution = ?,
                            start_year = ?,
                            end_year = ?,
                            result = ?,
                            description = ?
                        WHERE id = ?
                        LIMIT 1
                    ");

                    $stmt->bind_param(
                        "ssssssi",
                        $degree,
                        $institution,
                        $start_year,
                        $end_year,
                        $result,
                        $description,
                        $educationId
                    );

                    if ($stmt->execute()) {
                        $_SESSION['education_message'] = "Education updated successfully!";
                    } else {
                        $_SESSION['education_error'] = "Unable to update education.";
                    }

                    $stmt->close();
                }

            } else {

                $stmt = $conn->prepare("
                    INSERT INTO education
                    (
                        degree,
                        institution,
                        start_year,
                        end_year,
                        result,
                        description
                    )
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "ssssss",
                    $degree,
                    $institution,
                    $start_year,
                    $end_year,
                    $result,
                    $description
                );

                if ($stmt->execute()) {
                    $_SESSION['education_message'] = "Education added successfully!";
                } else {
                    $_SESSION['education_error'] = "Unable to add education.";
                }

                $stmt->close();
            }
        }

        header("Location: education.php");
        exit;
    }

    $_SESSION['education_error'] = "Invalid action.";
    header("Location: education.php");
    exit;
}

$editingEducation = null;

if (isset($_GET['edit'])) {

    $editIdRaw = $_GET['edit'];

    if (
        is_string($editIdRaw) &&
        filter_var($editIdRaw, FILTER_VALIDATE_INT) !== false &&
        (int)$editIdRaw > 0
    ) {
        $editId = (int)$editIdRaw;

        $stmt = $conn->prepare("
            SELECT * FROM education
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->bind_param("i", $editId);
        $stmt->execute();

        $editingEducation = $stmt->get_result()->fetch_assoc();

        $stmt->close();
    }

    if (!$editingEducation) {
        $error = "Education record not found.";
    }
}

$educationList = [];

$stmt = $conn->prepare("
    SELECT * FROM education
    ORDER BY id DESC
");

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $educationList[] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Education Management | Arju Devi</title>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #08111f; color: #fff; font-family: Arial, sans-serif; }
        .sidebar { width: 250px; height: 100vh; position: fixed; top: 0; left: 0; background: #0d1b2a; border-right: 1px solid #1c354a; padding: 25px 18px; overflow-y: auto; }
        .brand { font-size: 23px; font-weight: bold; margin-bottom: 40px; text-align: center; }
        .brand span { color: #00d4ff; }
        .sidebar a { display: block; text-decoration: none; color: #a9bbcd; padding: 13px 15px; border-radius: 8px; margin-bottom: 9px; }
        .sidebar a:hover, .sidebar a.active { background: #123247; color: #00d4ff; }
        .sidebar a.logout { color: #ff8585; }
        .main-content { margin-left: 250px; padding: 30px; }
        .page-header { margin-bottom: 25px; }
        .page-header h1 { font-size: 27px; margin-bottom: 8px; }
        .page-header p { color: #9fb3c8; }
        .education-card { max-width: 950px; background: #0d1b2a; border: 1px solid #1c354a; padding: 28px; border-radius: 12px; margin-bottom: 25px; }
        .form-group { margin-bottom: 22px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px 14px; border: 1px solid #1c354a; border-radius: 7px; font-size: 15px; font-family: Arial, sans-serif; color: #fff; outline: none; background: #08111f; }
        .form-group input:focus, .form-group textarea:focus { border-color: #00d4ff; box-shadow: 0 0 0 3px rgba(0,212,255,.12); }
        .form-group textarea { resize: vertical; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .save-btn, .edit-btn, .delete-btn, .cancel-btn { display: inline-block; border: none; padding: 11px 20px; border-radius: 6px; font-size: 14px; font-weight: bold; cursor: pointer; text-decoration: none; }
        .save-btn { background: #00d4ff; color: #08111f; padding: 13px 25px; font-size: 15px; }
        .save-btn:hover { background: #00bde5; }
        .edit-btn { background: #00d4ff; color: #08111f; }
        .delete-btn { background: #b83245; color: #fff; }
        .delete-btn:hover { background: #922638; }
        .cancel-btn { background: #33475b; color: #fff; margin-left: 8px; }
        .success-message { background: #123b32; color: #65e6b5; border: 1px solid #23775e; padding: 13px 16px; border-radius: 7px; margin-bottom: 20px; }
        .error-message { background: #421f27; color: #ff9b9b; border: 1px solid #8a3947; padding: 13px 16px; border-radius: 7px; margin-bottom: 20px; }
        .record-card { background: #08111f; border: 1px solid #1c354a; border-left: 4px solid #00d4ff; padding: 20px; border-radius: 8px; margin-bottom: 18px; }
        .record-card h3 { color: #00d4ff; margin-bottom: 12px; }
        .record-card p { line-height: 1.7; }
        .record-actions { display: flex; gap: 10px; margin-top: 15px; flex-wrap: wrap; }
        .status-active { color: #65e6b5; }
        .status-inactive { color: #ff9b9b; }
        @media(max-width: 650px) {
            .sidebar { position: static; width: 100%; height: auto; }
            .main-content { margin-left: 0; padding: 22px 16px; }
            .form-row { grid-template-columns: 1fr; }
        }
    </style>
</head>

<body>
<aside class="sidebar">
    <div class="brand">ARJU <span>DEVI</span></div>
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="profile.php">My Profile</a>
        <a href="education.php" class="active">Education</a>
        <a href="skills.php">Skills</a>
        <a href="experience.php">Experience</a>
        <a href="projects.php">Projects</a>
        <a href="certifications.php">Certifications</a>
        <a href="messages.php">Contact Messages</a>
        <a href="settings.php">Settings</a>
        <a href="logout.php" class="logout">Logout</a>
    </nav>
</aside>

<main class="main-content">
    <div class="page-header">
        <h1>Education Management</h1>
        <p>Add and manage your educational qualifications.</p>
    </div>

    <?php if ($message !== ''): ?>
        <div class="success-message"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error-message"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="education-card">
        <h2 style="margin-bottom:25px;">
            <?= $editingEducation ? 'Edit Education' : 'Add Education' ?>
        </h2>

        <form method="POST" action="education.php">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="save">

            <?php if ($editingEducation): ?>
                <input type="hidden" name="education_id" value="<?= (int)$editingEducation['id'] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label>Degree / Qualification *</label>
                <input type="text" name="degree" maxlength="150" placeholder="e.g. Bachelor of Computer Applications" value="<?= e($editingEducation['degree'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label>Institution *</label>
                <input type="text" name="institution" maxlength="200" placeholder="e.g. Shobhit University, Gangoh" value="<?= e($editingEducation['institution'] ?? '') ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Start Year</label>
                    <input type="text" name="start_year" maxlength="20" placeholder="e.g. 2023" value="<?= e($editingEducation['start_year'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>End Year</label>
                    <input type="text" name="end_year" maxlength="20" placeholder="e.g. 2026" value="<?= e($editingEducation['end_year'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Result / CGPA / Percentage</label>
                <input type="text" name="result" maxlength="50" placeholder="e.g. 8 CGPA" value="<?= e($editingEducation['result'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="4" placeholder="Enter education details..."><?= e($editingEducation['description'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="save-btn">
                <?= $editingEducation ? 'Update Education' : 'Save Education' ?>
            </button>

            <?php if ($editingEducation): ?>
                <a href="education.php" class="cancel-btn">Cancel Edit</a>
            <?php endif; ?>
        </form>
    </div>

    <section class="education-card">
        <h2 style="margin-bottom:25px;">My Education Records</h2>

        <?php if (!empty($educationList)): ?>
            <?php foreach ($educationList as $education): ?>
                <div class="record-card">
                    <h3><?= e($education['degree']) ?></h3>

                    <p><strong>Institution:</strong> <?= e($education['institution']) ?></p>
                    <p><strong>Duration:</strong> <?= e($education['start_year'] ?: 'N/A') ?> - <?= e($education['end_year'] ?: 'N/A') ?></p>
                    <p><strong>Result:</strong> <?= e($education['result'] ?: 'N/A') ?></p>

                    <?php if (!empty($education['description'])): ?>
                        <p style="margin-top:10px;"><?= nl2br(e($education['description'])) ?></p>
                    <?php endif; ?>

                    <p style="margin-top:10px;">
                        <strong>Status:</strong>
                        <span class="<?= ($education['status'] ?? '') === 'active' ? 'status-active' : 'status-inactive' ?>">
                            <?= e(ucfirst($education['status'] ?? 'inactive')) ?>
                        </span>
                    </p>

                    <div class="record-actions">
                        <a href="education.php?edit=<?= (int)$education['id'] ?>" class="edit-btn">Edit</a>

                        <form method="POST" action="education.php" onsubmit="return confirm('Are you sure you want to delete this education record? This action cannot be undone.');">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="education_id" value="<?= (int)$education['id'] ?>">
                            <button type="submit" class="delete-btn">Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:#9fb3c8;">No education records found.</p>
        <?php endif; ?>
    </section>
</main>
</body>
</html>