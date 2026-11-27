<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$message = $_SESSION['experience_message'] ?? '';
$error = $_SESSION['experience_error'] ?? '';

unset($_SESSION['experience_message'], $_SESSION['experience_error']);

if (empty($_SESSION['experience_csrf_token'])) {
    $_SESSION['experience_csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['experience_csrf_token'];

function experiencePostString($key, $default = '')
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

$allowedEmploymentTypes = [
    '',
    'Internship',
    'Full-time',
    'Part-time',
    'Freelance',
    'Contract',
    'Self-employed'
];

$validDate = function ($date) {
    if ($date === '') {
        return true;
    }

    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    $errors = DateTime::getLastErrors();

    return $parsed !== false &&
        ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0)) &&
        $parsed->format('Y-m-d') === $date;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($csrfToken, $_POST['csrf_token'])
    ) {
        $_SESSION['experience_error'] = "Invalid request. Please try again.";
        header("Location: experience.php");
        exit;
    }

    $action = experiencePostString('action');

    if ($action === 'delete') {

        $deleteIdRaw = $_POST['experience_id'] ?? '';

        if (
            !is_string($deleteIdRaw) ||
            filter_var($deleteIdRaw, FILTER_VALIDATE_INT) === false ||
            (int)$deleteIdRaw <= 0
        ) {
            $_SESSION['experience_error'] = "Invalid experience record.";
        } else {
            $deleteId = (int)$deleteIdRaw;

            $stmt = $conn->prepare("
                DELETE FROM experience
                WHERE id = ?
                LIMIT 1
            ");

            $stmt->bind_param("i", $deleteId);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                $_SESSION['experience_message'] = "Experience deleted successfully!";
            } else {
                $_SESSION['experience_error'] = "Experience not found or could not be deleted.";
            }

            $stmt->close();
        }

        header("Location: experience.php");
        exit;
    }

    if ($action === 'save') {

        $experienceIdRaw = $_POST['experience_id'] ?? '0';
        $jobTitle = experiencePostString('job_title');
        $companyName = experiencePostString('company_name');
        $employmentType = experiencePostString('employment_type');
        $startDate = experiencePostString('start_date');
        $endDate = experiencePostString('end_date');
        $description = experiencePostString('description');
        $status = experiencePostString('status', 'active');

        $validId = is_string($experienceIdRaw) &&
            filter_var($experienceIdRaw, FILTER_VALIDATE_INT) !== false &&
            (int)$experienceIdRaw >= 0;

        $experienceId = $validId ? (int)$experienceIdRaw : 0;

        $isCurrentRaw = $_POST['is_current'] ?? null;
        $isCurrent = ($isCurrentRaw === '1') ? 1 : 0;

        if (!$validId) {
            $_SESSION['experience_error'] = "Invalid experience record.";

        } elseif ($jobTitle === '' || $companyName === '') {
            $_SESSION['experience_error'] = "Job title and company name are required.";

        } elseif (
            strlen($jobTitle) > 150 ||
            strlen($companyName) > 200 ||
            strlen($employmentType) > 100 ||
            !in_array($employmentType, $allowedEmploymentTypes, true)
        ) {
            $_SESSION['experience_error'] = "Please check the job details and employment type.";

        } elseif (
            !$validDate($startDate) ||
            !$validDate($endDate)
        ) {
            $_SESSION['experience_error'] = "Please enter valid dates.";

        } elseif (
            $startDate !== '' &&
            $endDate !== '' &&
            $endDate < $startDate &&
            $isCurrent === 0
        ) {
            $_SESSION['experience_error'] = "End date cannot be earlier than start date.";

        } elseif (!in_array($status, ['active', 'inactive'], true)) {
            $_SESSION['experience_error'] = "Invalid experience status.";

        } else {

            if ($isCurrent === 1) {
                $endDate = '';
            }

            $employmentValue = $employmentType === '' ? null : $employmentType;
            $startDateValue = $startDate === '' ? null : $startDate;
            $endDateValue = $endDate === '' ? null : $endDate;
            $descriptionValue = $description === '' ? null : $description;

            if ($experienceId > 0) {

                $checkStmt = $conn->prepare("
                    SELECT id FROM experience
                    WHERE id = ?
                    LIMIT 1
                ");

                $checkStmt->bind_param("i", $experienceId);
                $checkStmt->execute();
                $recordExists = $checkStmt->get_result()->num_rows > 0;
                $checkStmt->close();

                if (!$recordExists) {
                    $_SESSION['experience_error'] = "Experience record not found.";
                } else {
                    $stmt = $conn->prepare("
                        UPDATE experience SET
                            job_title = ?,
                            company_name = ?,
                            employment_type = ?,
                            start_date = ?,
                            end_date = ?,
                            is_current = ?,
                            description = ?,
                            status = ?
                        WHERE id = ?
                        LIMIT 1
                    ");

                    $stmt->bind_param(
                        "sssssissi",
                        $jobTitle,
                        $companyName,
                        $employmentValue,
                        $startDateValue,
                        $endDateValue,
                        $isCurrent,
                        $descriptionValue,
                        $status,
                        $experienceId
                    );

                    if ($stmt->execute()) {
                        $_SESSION['experience_message'] = "Experience updated successfully!";
                    } else {
                        $_SESSION['experience_error'] = "Unable to update experience.";
                    }

                    $stmt->close();
                }

            } else {

                $stmt = $conn->prepare("
                    INSERT INTO experience
                    (
                        job_title,
                        company_name,
                        employment_type,
                        start_date,
                        end_date,
                        is_current,
                        description,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "sssssiss",
                    $jobTitle,
                    $companyName,
                    $employmentValue,
                    $startDateValue,
                    $endDateValue,
                    $isCurrent,
                    $descriptionValue,
                    $status
                );

                if ($stmt->execute()) {
                    $_SESSION['experience_message'] = "Experience added successfully!";
                } else {
                    $_SESSION['experience_error'] = "Unable to add experience.";
                }

                $stmt->close();
            }
        }

        header("Location: experience.php");
        exit;
    }

    $_SESSION['experience_error'] = "Invalid action.";
    header("Location: experience.php");
    exit;
}

$editingExperience = null;

if (isset($_GET['edit'])) {

    $editIdRaw = $_GET['edit'];

    if (
        is_string($editIdRaw) &&
        filter_var($editIdRaw, FILTER_VALIDATE_INT) !== false &&
        (int)$editIdRaw > 0
    ) {
        $editId = (int)$editIdRaw;

        $stmt = $conn->prepare("
            SELECT * FROM experience
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->bind_param("i", $editId);
        $stmt->execute();

        $editingExperience = $stmt->get_result()->fetch_assoc();

        $stmt->close();
    }

    if (!$editingExperience) {
        $error = "Experience record not found.";
    }
}

$experienceList = [];

$stmt = $conn->prepare("
    SELECT * FROM experience
    ORDER BY start_date DESC, id DESC
");

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $experienceList[] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Experience Management | Arju Devi</title>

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
        .experience-card { max-width: 1000px; background: #0d1b2a; border: 1px solid #1c354a; padding: 28px; border-radius: 12px; margin-bottom: 25px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px 14px; border: 1px solid #1c354a; border-radius: 7px; font-size: 15px; font-family: Arial, sans-serif; color: #fff; outline: none; background: #08111f; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: #00d4ff; box-shadow: 0 0 0 3px rgba(0,212,255,.12); }
        .form-group textarea { resize: vertical; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .checkbox-group { display: flex; align-items: center; gap: 10px; margin-bottom: 22px; color: #c5d5e5; }
        .checkbox-group input { width: 17px; height: 17px; accent-color: #00d4ff; }
        .save-btn, .edit-btn, .delete-btn, .cancel-btn { display: inline-block; border: none; padding: 11px 20px; border-radius: 6px; font-size: 14px; font-weight: bold; cursor: pointer; text-decoration: none; }
        .save-btn { background: #00d4ff; color: #08111f; padding: 13px 25px; font-size: 15px; }
        .save-btn:hover { background: #00bde5; }
        .edit-btn { background: #00d4ff; color: #08111f; }
        .delete-btn { background: #b83245; color: #fff; }
        .delete-btn:hover { background: #922638; }
        .cancel-btn { background: #33475b; color: #fff; margin-left: 8px; }
        .success-message { background: #123b32; color: #65e6b5; border: 1px solid #23775e; padding: 13px 16px; border-radius: 7px; margin-bottom: 20px; }
        .error-message { background: #421f27; color: #ff9b9b; border: 1px solid #8a3947; padding: 13px 16px; border-radius: 7px; margin-bottom: 20px; }
        .experience-record { background: #08111f; border: 1px solid #1c354a; border-left: 4px solid #00d4ff; padding: 20px; border-radius: 8px; margin-bottom: 18px; }
        .experience-record h3 { color: #00d4ff; margin-bottom: 12px; }
        .experience-record p { line-height: 1.7; }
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
        <a href="education.php">Education</a>
        <a href="skills.php">Skills</a>
        <a href="experience.php" class="active">Experience</a>
        <a href="projects.php">Projects</a>
        <a href="certifications.php">Certifications</a>
        <a href="messages.php">Contact Messages</a>
        <a href="settings.php">Settings</a>
        <a href="logout.php" class="logout">Logout</a>
    </nav>
</aside>

<main class="main-content">
    <div class="page-header">
        <h1>Experience Management</h1>
        <p>Add and manage your professional work experience.</p>
    </div>

    <?php if ($message !== ''): ?>
        <div class="success-message"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error-message"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="experience-card">
        <h2 style="margin-bottom:25px;">
            <?= $editingExperience ? 'Edit Experience' : 'Add Experience' ?>
        </h2>

        <form method="POST" action="experience.php">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="save">

            <?php if ($editingExperience): ?>
                <input type="hidden" name="experience_id" value="<?= (int)$editingExperience['id'] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label>Job Title *</label>
                <input type="text" name="job_title" maxlength="150" placeholder="e.g. Software Developer Intern" value="<?= e($editingExperience['job_title'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label>Company Name *</label>
                <input type="text" name="company_name" maxlength="200" placeholder="Enter company name" value="<?= e($editingExperience['company_name'] ?? '') ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Employment Type</label>
                    <select name="employment_type">
                        <option value="">Select Employment Type</option>
                        <?php foreach ($allowedEmploymentTypes as $option): ?>
                            <?php if ($option !== ''): ?>
                                <option value="<?= e($option) ?>" <?= ($editingExperience['employment_type'] ?? '') === $option ? 'selected' : '' ?>>
                                    <?= e($option) ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="active" <?= ($editingExperience['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($editingExperience['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" value="<?= e($editingExperience['start_date'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" value="<?= e($editingExperience['end_date'] ?? '') ?>">
                </div>
            </div>

            <label class="checkbox-group">
                <input type="checkbox" name="is_current" value="1" <?= !empty($editingExperience['is_current']) ? 'checked' : '' ?>>
                I am currently working here
            </label>

            <div class="form-group">
                <label>Work Description</label>
                <textarea name="description" rows="5" placeholder="Describe your responsibilities, work and achievements..."><?= e($editingExperience['description'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="save-btn">
                <?= $editingExperience ? 'Update Experience' : 'Save Experience' ?>
            </button>

            <?php if ($editingExperience): ?>
                <a href="experience.php" class="cancel-btn">Cancel Edit</a>
            <?php endif; ?>
        </form>
    </div>

    <section class="experience-card">
        <h2 style="margin-bottom:25px;">My Work Experience</h2>

        <?php if (!empty($experienceList)): ?>
            <?php foreach ($experienceList as $experience): ?>
                <div class="experience-record">
                    <h3><?= e($experience['job_title']) ?></h3>
                    <p><strong>Company:</strong> <?= e($experience['company_name']) ?></p>
                    <p><strong>Employment Type:</strong> <?= e($experience['employment_type'] ?: 'N/A') ?></p>

                    <p>
                        <strong>Duration:</strong>
                        <?= !empty($experience['start_date']) ? e(date('d M Y', strtotime($experience['start_date']))) : 'N/A' ?>
                        -
                        <?php if (!empty($experience['is_current'])): ?>
                            Present
                        <?php elseif (!empty($experience['end_date'])): ?>
                            <?= e(date('d M Y', strtotime($experience['end_date']))) ?>
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </p>

                    <?php if (!empty($experience['description'])): ?>
                        <p style="margin-top:10px;">
                            <strong>Description:</strong><br>
                            <?= nl2br(e($experience['description'])) ?>
                        </p>
                    <?php endif; ?>

                    <p style="margin-top:10px;">
                        <strong>Status:</strong>
                        <span class="<?= ($experience['status'] ?? '') === 'active' ? 'status-active' : 'status-inactive' ?>">
                            <?= e(ucfirst($experience['status'] ?? 'inactive')) ?>
                        </span>
                    </p>

                    <div class="record-actions">
                        <a href="experience.php?edit=<?= (int)$experience['id'] ?>" class="edit-btn">Edit</a>

                        <form method="POST" action="experience.php" onsubmit="return confirm('Are you sure you want to delete this experience record? This action cannot be undone.');">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="experience_id" value="<?= (int)$experience['id'] ?>">
                            <button type="submit" class="delete-btn">Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:#9fb3c8;">No experience records found. Add your first experience above.</p>
        <?php endif; ?>
    </section>
</main>
</body>
</html>