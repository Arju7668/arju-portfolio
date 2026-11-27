<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$message = '';
$error = '';

if (!empty($_SESSION['certifications_message'])) {
    $message = $_SESSION['certifications_message'];
    unset($_SESSION['certifications_message']);
}

if (!empty($_SESSION['certifications_error'])) {
    $error = $_SESSION['certifications_error'];
    unset($_SESSION['certifications_error']);
}

if (empty($_SESSION['certifications_csrf'])) {
    $_SESSION['certifications_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['certifications_csrf'];

$editingCertification = null;

$uploadDir = __DIR__ . '/../uploads/certifications/';

if (
    !is_dir($uploadDir) &&
    !mkdir($uploadDir, 0755, true)
) {
    $error = 'Unable to create certificate upload directory.';
}

function deleteCertificationFile($filename)
{
    if (!$filename) {
        return;
    }

    $path = __DIR__ . '/../uploads/certifications/' . basename($filename);

    if (is_file($path)) {
        unlink($path);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
    !isset($_POST['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !hash_equals(
        $_SESSION['certifications_csrf'],
        $_POST['csrf_token']
    )
) {
        $error = 'Invalid request. Please try again.';
    } else {

        $action = $_POST['action'] ?? '';

        if ($action === 'delete') {

            $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

            if (!$id || $id < 1) {
                $error = 'Invalid certification ID.';
            } else {
                $stmt = $conn->prepare(
                    "SELECT certificate_file FROM certifications WHERE id = ?"
                );
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $record = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$record) {
                    $error = 'Certification not found.';
                } else {
                    $stmt = $conn->prepare(
                        "DELETE FROM certifications WHERE id = ?"
                    );
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $stmt->close();

                    deleteCertificationFile($record['certificate_file']);

                    $_SESSION['certifications_message'] =
                        'Certification deleted successfully.';

                    header("Location: certifications.php");
                    exit;
                }
            }

        } elseif ($action === 'save') {

            $id = (int)($_POST['id'] ?? 0);
            $certificateName = trim($_POST['certificate_name'] ?? '');
            $organization = trim($_POST['issuing_organization'] ?? '');
            $issueDate = trim($_POST['issue_date'] ?? '');
            $certificateUrl = trim($_POST['certificate_url'] ?? '');
            $status = $_POST['status'] ?? 'active';

            $oldFile = '';
            $newFile = null;

            if ($id > 0) {
                $stmt = $conn->prepare(
                    "SELECT certificate_file FROM certifications WHERE id = ?"
                );
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $existing = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$existing) {
                    $error = 'Certification not found.';
                } else {
                    $oldFile = $existing['certificate_file'] ?? '';
                }
            }

            if ($certificateName === '') {
                $error = 'Certificate name is required.';
            } elseif (strlen($certificateName) > 200) {
                $error = 'Certificate name is too long.';
            } elseif (strlen($organization) > 200) {
                $error = 'Organization name is too long.';
            } elseif (!in_array($status, ['active', 'inactive'], true)) {
                $error = 'Invalid status selected.';
            }

            if ($issueDate !== '') {
                $date = DateTime::createFromFormat('Y-m-d', $issueDate);

                if (!$date || $date->format('Y-m-d') !== $issueDate) {
                    $error = 'Please enter a valid issue date.';
                }
            }

            if (
                $error === '' &&
                $certificateUrl !== '' &&
                (
                    !filter_var($certificateUrl, FILTER_VALIDATE_URL) ||
                    !in_array(
                        strtolower(parse_url($certificateUrl, PHP_URL_SCHEME) ?? ''),
                        ['http', 'https'],
                        true
                    )
                )
            ) {
                $error = 'Please enter a valid HTTP or HTTPS certificate URL.';
            }

            if (
                $error === '' &&
                isset($_FILES['certificate_file']) &&
                $_FILES['certificate_file']['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                $file = $_FILES['certificate_file'];

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $error = 'Certificate upload failed.';
                } elseif ($file['size'] > 2 * 1024 * 1024) {
                    $error = 'Maximum certificate file size is 2 MB.';
                } else {
                    $allowed = [
                        'application/pdf' => 'pdf',
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png'
                    ];

                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']);

                    if (!isset($allowed[$mime])) {
                        $error = 'Only PDF, JPG and PNG files are allowed.';
                    } elseif (
                        str_starts_with($mime, 'image/') &&
                        @getimagesize($file['tmp_name']) === false
                    ) {
                        $error = 'Invalid image file.';
                    } else {
                        $newFile = 'certificate_' .
                            bin2hex(random_bytes(16)) . '.' .
                            $allowed[$mime];

                        if (!move_uploaded_file(
                            $file['tmp_name'],
                            $uploadDir . $newFile
                        )) {
                            $error = 'Unable to save certificate file.';
                            $newFile = null;
                        }
                    }
                }
            }

            if ($error === '') {
                $fileValue = $newFile ?? $oldFile;
                $dateValue = $issueDate !== '' ? $issueDate : null;
                $organizationValue = $organization !== '' ? $organization : null;
                $urlValue = $certificateUrl !== '' ? $certificateUrl : null;

                try {
                    if ($id > 0) {
                        $stmt = $conn->prepare(
                            "UPDATE certifications
                             SET certificate_name = ?,
                                 issuing_organization = ?,
                                 issue_date = ?,
                                 certificate_file = ?,
                                 certificate_url = ?,
                                 status = ?
                             WHERE id = ?"
                        );

                        $stmt->bind_param(
                            "ssssssi",
                            $certificateName,
                            $organizationValue,
                            $dateValue,
                            $fileValue,
                            $urlValue,
                            $status,
                            $id
                        );
                    } else {
                        $stmt = $conn->prepare(
                            "INSERT INTO certifications
                             (certificate_name, issuing_organization,
                              issue_date, certificate_file,
                              certificate_url, status)
                             VALUES (?, ?, ?, ?, ?, ?)"
                        );

                        $stmt->bind_param(
                            "ssssss",
                            $certificateName,
                            $organizationValue,
                            $dateValue,
                            $fileValue,
                            $urlValue,
                            $status
                        );
                    }

                    $stmt->execute();
                    $stmt->close();

                    if ($newFile && $oldFile) {
                        deleteCertificationFile($oldFile);
                    }

                    $_SESSION['certifications_message'] =
                        $id > 0
                            ? 'Certification updated successfully.'
                            : 'Certification added successfully.';

                    header("Location: certifications.php");
                    exit;

                } catch (Throwable $e) {
                    if ($newFile) {
                        deleteCertificationFile($newFile);
                    }

                    $error = 'Unable to save certification. Please try again.';
                }
            }

            if ($error !== '' && $newFile) {
                deleteCertificationFile($newFile);
            }
        }
    }
}

if (isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editId && $editId > 0) {
        $stmt = $conn->prepare(
            "SELECT * FROM certifications WHERE id = ?"
        );
        $stmt->bind_param("i", $editId);
        $stmt->execute();
        $editingCertification = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$editingCertification) {
            $error = 'Certification not found.';
        }
    }
}

$stmt = $conn->prepare(
    "SELECT * FROM certifications ORDER BY id DESC"
);
$stmt->execute();
$certifications = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Certifications</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    background: #08111f;
    color: #fff;
    font-family: Arial, sans-serif;
}

.main-content {
    margin-left: 250px;
    padding: 30px;
}

h1 { color: #00d4ff; }

.form-box, .table-box {
    background: #0d1b2a;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    overflow-x: auto;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.field label {
    display: block;
    margin-bottom: 8px;
    color: #cbd5e1;
}

.field input, .field select {
    width: 100%;
    padding: 11px;
    background: #08111f;
    color: white;
    border: 1px solid #34465a;
    border-radius: 6px;
}

.full-width { grid-column: 1 / -1; }

.btn {
    display: inline-block;
    padding: 10px 16px;
    border: none;
    border-radius: 6px;
    text-decoration: none;
    cursor: pointer;
    font-weight: 600;
    font-size: 13px;
}

.primary { background: #00d4ff; color: #08111f; }
.edit { background: #2563eb; color: white; }
.delete { background: #dc2626; color: white; }
.view { background: #00d4ff; color: #08111f; }

table {
    width: 100%;
    min-width: 750px;
    border-collapse: collapse;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #26384a;
    text-align: left;
}

th { color: #00d4ff; }

.status-active { color: #22c55e; }
.status-inactive { color: #f87171; }

.message {
    background: #123d32;
    color: #86efac;
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 18px;
}

.error {
    background: #451b24;
    color: #fca5a5;
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 18px;
}

.sidebar {
    width: 250px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: #0d1b2a;
    padding: 25px 15px;
    overflow-y: auto;
}

.brand {
    font-size: 23px;
    font-weight: bold;
    color: white;
    text-align: center;
    margin-bottom: 35px;
}

.brand span {
    color: #00d4ff;
}

.sidebar nav a {
    display: block;
    color: #cbd5e1;
    text-decoration: none;
    padding: 13px 15px;
    margin-bottom: 5px;
    border-radius: 6px;
}

.sidebar nav a:hover,
.sidebar nav a.active {
    background: #00d4ff;
    color: #08111f;
}

.sidebar nav a.logout {
    color: #f87171;
}

.sidebar nav a.logout:hover {
    background: #dc2626;
    color: white;
}

@media(max-width: 900px) {
    .main-content {
        margin-left: 0;
        padding: 18px;
    }
}

@media(max-width: 600px) {
    .form-grid { grid-template-columns: 1fr; }
    .full-width { grid-column: auto; }
}
</style>
</head>

<body>

<aside class="sidebar">

    <div class="brand">
        ARJU <span>DEVI</span>
    </div>

    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="profile.php">My Profile</a>
        <a href="education.php">Education</a>
        <a href="skills.php">Skills</a>
        <a href="experience.php">Experience</a>
        <a href="projects.php">Projects</a>
        <a href="certifications.php" class="active">Certifications</a>
        <a href="messages.php">Contact Messages</a>
        <a href="settings.php">Settings</a>
        <a href="logout.php" class="logout">Logout</a>
    </nav>

</aside>

<div class="main-content">

<h1>Manage Certifications</h1>
<p style="color:#94a3b8;">Add and manage your certificates.</p>

<?php if ($message): ?>
    <div class="message"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="error"><?= e($error) ?></div>
<?php endif; ?>

<div class="form-box">

<h2><?= $editingCertification ? 'Edit Certification' : 'Add Certification' ?></h2>

<form method="POST" enctype="multipart/form-data">

<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
<input type="hidden" name="action" value="save">
<input type="hidden" name="id" value="<?= (int)($editingCertification['id'] ?? 0) ?>">

<div class="form-grid">

    <div class="field">
        <label>Certificate Name *</label>
        <input type="text" name="certificate_name" maxlength="200"
               required value="<?= e($editingCertification['certificate_name'] ?? '') ?>">
    </div>

    <div class="field">
        <label>Issuing Organization</label>
        <input type="text" name="issuing_organization" maxlength="200"
               value="<?= e($editingCertification['issuing_organization'] ?? '') ?>">
    </div>

    <div class="field">
        <label>Issue Date</label>
        <input type="date" name="issue_date"
               value="<?= e($editingCertification['issue_date'] ?? '') ?>">
    </div>

    <div class="field">
        <label>Certificate URL</label>
        <input type="url" name="certificate_url"
               placeholder="https://example.com/certificate"
               value="<?= e($editingCertification['certificate_url'] ?? '') ?>">
    </div>

    <div class="field">
        <label>Certificate File (PDF, JPG, PNG - Max 2 MB)</label>
        <input type="file" name="certificate_file"
               accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">

        <?php if (!empty($editingCertification['certificate_file'])): ?>
            <p>
                Current file:
                <a style="color:#00d4ff;"
                   href="../uploads/certifications/<?= rawurlencode(basename($editingCertification['certificate_file'])) ?>"
                   target="_blank" rel="noopener noreferrer">
                    View Current Certificate
                </a>
            </p>
        <?php endif; ?>
    </div>

    <div class="field">
        <label>Status</label>
        <select name="status">
            <option value="active"
                <?= ($editingCertification['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>
                Active
            </option>
            <option value="inactive"
                <?= ($editingCertification['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>
                Inactive
            </option>
        </select>
    </div>

    <div class="full-width">
        <button type="submit" class="btn primary">
            <?= $editingCertification ? 'Update Certification' : 'Add Certification' ?>
        </button>

        <?php if ($editingCertification): ?>
            <a href="certifications.php" class="btn edit">Cancel</a>
        <?php endif; ?>
    </div>

</div>
</form>
</div>

<div class="table-box">

<h2>All Certifications</h2>

<table>
<thead>
<tr>
    <th>#</th>
    <th>Certificate</th>
    <th>Organization</th>
    <th>Issue Date</th>
    <th>File / URL</th>
    <th>Status</th>
    <th>Actions</th>
</tr>
</thead>

<tbody>

<?php if ($certifications->num_rows > 0): ?>

<?php $count = 1; ?>

<?php while ($row = $certifications->fetch_assoc()): ?>

<tr>
    <td><?= $count++ ?></td>
    <td><?= e($row['certificate_name']) ?></td>
    <td><?= e($row['issuing_organization'] ?: '-') ?></td>
    <td><?= e($row['issue_date'] ?: '-') ?></td>

    <td>
        <?php if (!empty($row['certificate_file'])): ?>
            <a class="btn view"
               href="../uploads/certifications/<?= rawurlencode(basename($row['certificate_file'])) ?>"
               target="_blank" rel="noopener noreferrer">View File</a>
        <?php elseif (!empty($row['certificate_url'])): ?>
            <a class="btn view"
               href="<?= e($row['certificate_url']) ?>"
               target="_blank" rel="noopener noreferrer">View Certificate</a>
        <?php else: ?>
            -
        <?php endif; ?>
    </td>

    <td class="status-<?= e($row['status']) ?>">
        <?= ucfirst(e($row['status'])) ?>
    </td>

    <td>
        <a class="btn edit"
           href="certifications.php?edit=<?= (int)$row['id'] ?>">Edit</a>

        <form method="POST" style="display:inline;"
              onsubmit="return confirm('Are you sure you want to delete this certification?');">

            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">

            <button type="submit" class="btn delete">Delete</button>
        </form>
    </td>
</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
    <td colspan="7" style="text-align:center;color:#94a3b8;">
        No certifications added yet.
    </td>
</tr>

<?php endif; ?>

</tbody>
</table>
</div>

</div>
</body>
</html>