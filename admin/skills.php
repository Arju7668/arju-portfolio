<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$message = $_SESSION['skills_message'] ?? '';
$error = $_SESSION['skills_error'] ?? '';

unset($_SESSION['skills_message'], $_SESSION['skills_error']);

if (empty($_SESSION['skills_csrf_token'])) {
    $_SESSION['skills_csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['skills_csrf_token'];

function skillsPostString($key, $default = '')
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
        $_SESSION['skills_error'] = "Invalid request. Please try again.";
        header("Location: skills.php");
        exit;
    }

    $action = skillsPostString('action');

    if ($action === 'delete') {

        $deleteIdRaw = $_POST['skill_id'] ?? '';

        if (
            !is_string($deleteIdRaw) ||
            filter_var($deleteIdRaw, FILTER_VALIDATE_INT) === false ||
            (int)$deleteIdRaw <= 0
        ) {
            $_SESSION['skills_error'] = "Invalid skill record.";
        } else {
            $deleteId = (int)$deleteIdRaw;

            $stmt = $conn->prepare("
                DELETE FROM skills
                WHERE id = ?
                LIMIT 1
            ");

            $stmt->bind_param("i", $deleteId);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                $_SESSION['skills_message'] = "Skill deleted successfully!";
            } else {
                $_SESSION['skills_error'] = "Skill not found or could not be deleted.";
            }

            $stmt->close();
        }

        header("Location: skills.php");
        exit;
    }

    if ($action === 'save') {

        $skillIdRaw = $_POST['skill_id'] ?? '0';
        $skillName = skillsPostString('skill_name');
        $category = skillsPostString('category');
        $proficiencyRaw = $_POST['proficiency'] ?? '0';
        $sortOrderRaw = $_POST['sort_order'] ?? '0';
        $status = skillsPostString('status', 'active');

        $validId = is_string($skillIdRaw) &&
            filter_var($skillIdRaw, FILTER_VALIDATE_INT) !== false &&
            (int)$skillIdRaw >= 0;

        $skillId = $validId ? (int)$skillIdRaw : 0;

        $validNumbers =
            is_string($proficiencyRaw) &&
            is_string($sortOrderRaw) &&
            filter_var($proficiencyRaw, FILTER_VALIDATE_INT) !== false &&
            filter_var($sortOrderRaw, FILTER_VALIDATE_INT) !== false;

        $proficiency = $validNumbers ? (int)$proficiencyRaw : -1;
        $sortOrder = $validNumbers ? (int)$sortOrderRaw : 0;

        if (!$validId) {
            $_SESSION['skills_error'] = "Invalid skill record.";

        } elseif (!$validNumbers) {
            $_SESSION['skills_error'] = "Please enter valid numeric values.";

        } elseif ($skillName === '') {
            $_SESSION['skills_error'] = "Skill name is required.";

        } elseif (
            strlen($skillName) > 100 ||
            strlen($category) > 100
        ) {
            $_SESSION['skills_error'] = "Skill name or category is too long.";

        } elseif ($proficiency < 0 || $proficiency > 100) {
            $_SESSION['skills_error'] = "Proficiency must be between 0 and 100.";

        } elseif (!in_array($status, ['active', 'inactive'], true)) {
            $_SESSION['skills_error'] = "Invalid skill status.";

        } else {

            $categoryValue = $category === '' ? null : $category;

            if ($skillId > 0) {

                $checkStmt = $conn->prepare("
                    SELECT id FROM skills
                    WHERE id = ?
                    LIMIT 1
                ");

                $checkStmt->bind_param("i", $skillId);
                $checkStmt->execute();
                $recordExists = $checkStmt->get_result()->num_rows > 0;
                $checkStmt->close();

                if (!$recordExists) {
                    $_SESSION['skills_error'] = "Skill record not found.";
                } else {
                    $stmt = $conn->prepare("
                        UPDATE skills SET
                            skill_name = ?,
                            category = ?,
                            proficiency = ?,
                            sort_order = ?,
                            status = ?
                        WHERE id = ?
                        LIMIT 1
                    ");

                    $stmt->bind_param(
                        "ssiisi",
                        $skillName,
                        $categoryValue,
                        $proficiency,
                        $sortOrder,
                        $status,
                        $skillId
                    );

                    if ($stmt->execute()) {
                        $_SESSION['skills_message'] = "Skill updated successfully!";
                    } else {
                        $_SESSION['skills_error'] = "Unable to update skill.";
                    }

                    $stmt->close();
                }

            } else {

                $stmt = $conn->prepare("
                    INSERT INTO skills
                    (
                        skill_name,
                        category,
                        proficiency,
                        sort_order,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "ssiis",
                    $skillName,
                    $categoryValue,
                    $proficiency,
                    $sortOrder,
                    $status
                );

                if ($stmt->execute()) {
                    $_SESSION['skills_message'] = "Skill added successfully!";
                } else {
                    $_SESSION['skills_error'] = "Unable to add skill.";
                }

                $stmt->close();
            }
        }

        header("Location: skills.php");
        exit;
    }

    $_SESSION['skills_error'] = "Invalid action.";
    header("Location: skills.php");
    exit;
}

$editingSkill = null;

if (isset($_GET['edit'])) {

    $editIdRaw = $_GET['edit'];

    if (
        is_string($editIdRaw) &&
        filter_var($editIdRaw, FILTER_VALIDATE_INT) !== false &&
        (int)$editIdRaw > 0
    ) {
        $editId = (int)$editIdRaw;

        $stmt = $conn->prepare("
            SELECT * FROM skills
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->bind_param("i", $editId);
        $stmt->execute();

        $editingSkill = $stmt->get_result()->fetch_assoc();

        $stmt->close();
    }

    if (!$editingSkill) {
        $error = "Skill record not found.";
    }
}

$skillsList = [];

$stmt = $conn->prepare("
    SELECT * FROM skills
    ORDER BY sort_order ASC, id DESC
");

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $skillsList[] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Skills Management | Arju Devi</title>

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
        .skills-card { max-width: 1000px; background: #0d1b2a; border: 1px solid #1c354a; padding: 28px; border-radius: 12px; margin-bottom: 25px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px 14px; border: 1px solid #1c354a; border-radius: 7px; font-size: 15px; font-family: Arial, sans-serif; color: #fff; outline: none; background: #08111f; }
        .form-group input:focus, .form-group select:focus { border-color: #00d4ff; box-shadow: 0 0 0 3px rgba(0,212,255,.12); }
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
        .skill-record { background: #08111f; border: 1px solid #1c354a; border-left: 4px solid #00d4ff; padding: 20px; border-radius: 8px; margin-bottom: 16px; }
        .skill-record h3 { color: #00d4ff; margin-bottom: 12px; }
        .skill-record p { line-height: 1.7; }
        .skill-progress { height: 9px; background: #26384a; border-radius: 20px; overflow: hidden; margin-top: 12px; margin-bottom: 8px; }
        .skill-progress span { display: block; height: 100%; background: #00d4ff; border-radius: 20px; }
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
        <a href="skills.php" class="active">Skills</a>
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
        <h1>Skills Management</h1>
        <p>Add and manage your technical and professional skills.</p>
    </div>

    <?php if ($message !== ''): ?>
        <div class="success-message"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error-message"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="skills-card">
        <h2 style="margin-bottom:25px;">
            <?= $editingSkill ? 'Edit Skill' : 'Add Skill' ?>
        </h2>

        <form method="POST" action="skills.php">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="save">

            <?php if ($editingSkill): ?>
                <input type="hidden" name="skill_id" value="<?= (int)$editingSkill['id'] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label>Skill Name *</label>
                <input type="text" name="skill_name" maxlength="100" placeholder="e.g. PHP, MySQL, HTML" value="<?= e($editingSkill['skill_name'] ?? '') ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Category</label>
                    <input type="text" name="category" maxlength="100" placeholder="e.g. Programming, Database, Web Development" value="<?= e($editingSkill['category'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Proficiency (0–100%)</label>
                    <input type="number" name="proficiency" min="0" max="100" value="<?= e($editingSkill['proficiency'] ?? 0) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Sort Order</label>
                    <input type="number" name="sort_order" value="<?= e($editingSkill['sort_order'] ?? 0) ?>" required>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="active" <?= ($editingSkill['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($editingSkill['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="save-btn">
                <?= $editingSkill ? 'Update Skill' : 'Save Skill' ?>
            </button>

            <?php if ($editingSkill): ?>
                <a href="skills.php" class="cancel-btn">Cancel Edit</a>
            <?php endif; ?>
        </form>
    </div>

    <section class="skills-card">
        <h2 style="margin-bottom:25px;">My Skills</h2>

        <?php if (!empty($skillsList)): ?>
            <?php foreach ($skillsList as $skill): ?>
                <div class="skill-record">
                    <h3><?= e($skill['skill_name']) ?></h3>

                    <p><strong>Category:</strong> <?= e($skill['category'] ?: 'N/A') ?></p>
                    <p><strong>Proficiency:</strong> <?= (int)$skill['proficiency'] ?>%</p>

                    <div class="skill-progress">
                        <span style="width: <?= max(0, min(100, (int)$skill['proficiency'])) ?>%;"></span>
                    </div>

                    <p><strong>Sort Order:</strong> <?= (int)$skill['sort_order'] ?></p>

                    <p>
                        <strong>Status:</strong>
                        <span class="<?= ($skill['status'] ?? '') === 'active' ? 'status-active' : 'status-inactive' ?>">
                            <?= e(ucfirst($skill['status'] ?? 'inactive')) ?>
                        </span>
                    </p>

                    <div class="record-actions">
                        <a href="skills.php?edit=<?= (int)$skill['id'] ?>" class="edit-btn">Edit</a>

                        <form method="POST" action="skills.php" onsubmit="return confirm('Are you sure you want to delete this skill? This action cannot be undone.');">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="skill_id" value="<?= (int)$skill['id'] ?>">
                            <button type="submit" class="delete-btn">Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:#9fb3c8;">No skills found. Add your first skill above.</p>
        <?php endif; ?>
    </section>
</main>
</body>
</html>