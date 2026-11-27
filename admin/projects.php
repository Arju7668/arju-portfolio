<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$message = $_SESSION['projects_message'] ?? '';
$error = $_SESSION['projects_error'] ?? '';

unset($_SESSION['projects_message'], $_SESSION['projects_error']);

if (empty($_SESSION['projects_csrf_token'])) {
    $_SESSION['projects_csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['projects_csrf_token'];

$uploadDir = __DIR__ . '/../uploads/projects/';

// Safely remove a project image
function deleteProjectImage($filename)
{
    if (empty($filename) || basename($filename) !== $filename) {
        return;
    }

    $filePath = __DIR__ . '/../uploads/projects/' . $filename;

    if (is_file($filePath)) {
        unlink($filePath);
    }
}

// Validate optional project URLs
function validProjectUrl($url)
{
    if ($url === '') {
        return true;
    }

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }

    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));

    return in_array($scheme, ['http', 'https'], true);
}

// HANDLE POST REQUESTS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
    !isset($_POST['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !hash_equals($csrfToken, $_POST['csrf_token'])
) {
        $_SESSION['projects_error'] = "Invalid request. Please try again.";
        header("Location: projects.php");
        exit;
    }

    $action = $_POST['action'] ?? '';

    // DELETE PROJECT
    if ($action === 'delete') {

        $deleteId = (int)($_POST['project_id'] ?? 0);

        if ($deleteId <= 0) {
            $_SESSION['projects_error'] = "Invalid project record.";
        } else {

            $stmt = $conn->prepare("
                SELECT project_image
                FROM projects
                WHERE id = ?
                LIMIT 1
            ");

            $stmt->bind_param("i", $deleteId);
            $stmt->execute();

            $result = $stmt->get_result();
            $projectToDelete = $result->fetch_assoc();
            $stmt->close();

            if (!$projectToDelete) {
                $_SESSION['projects_error'] = "Project not found.";
            } else {

                $stmt = $conn->prepare("
                    DELETE FROM projects
                    WHERE id = ?
                    LIMIT 1
                ");

                $stmt->bind_param("i", $deleteId);

                if ($stmt->execute() && $stmt->affected_rows > 0) {

                    deleteProjectImage($projectToDelete['project_image']);

                    $_SESSION['projects_message'] =
                        "Project deleted successfully!";

                } else {
                    $_SESSION['projects_error'] =
                        "Unable to delete project.";
                }

                $stmt->close();
            }
        }

        header("Location: projects.php");
        exit;
    }

    // ADD / UPDATE PROJECT
    if ($action === 'save') {

        $projectId = (int)($_POST['project_id'] ?? 0);

        $projectName = trim($_POST['project_name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $technologies = trim($_POST['technologies'] ?? '');
        $projectUrl = trim($_POST['project_url'] ?? '');
        $githubUrl = trim($_POST['github_url'] ?? '');

        $featured = isset($_POST['featured']) ? 1 : 0;
        $status = $_POST['status'] ?? 'active';

        $oldImage = null;
        $newImage = null;
        $uploadError = '';

        if ($projectName === '') {

            $_SESSION['projects_error'] = "Project name is required.";

        } elseif (
            strlen($projectName) > 200 ||
            strlen($category) > 100
        ) {

            $_SESSION['projects_error'] =
                "Project name or category is too long.";

        } elseif (
            strlen($projectUrl) > 255 ||
            strlen($githubUrl) > 255
        ) {

            $_SESSION['projects_error'] =
                "Project URLs must not exceed 255 characters.";

        } elseif (
            !validProjectUrl($projectUrl) ||
            !validProjectUrl($githubUrl)
        ) {

            $_SESSION['projects_error'] =
                "Please enter valid URLs starting with http:// or https://.";

        } elseif (
            !in_array($status, ['active', 'inactive'], true)
        ) {

            $_SESSION['projects_error'] = "Invalid project status.";

        } else {

            // Fetch old image when editing
            if ($projectId > 0) {

                $stmt = $conn->prepare("
                    SELECT project_image
                    FROM projects
                    WHERE id = ?
                    LIMIT 1
                ");

                $stmt->bind_param("i", $projectId);
                $stmt->execute();

                $result = $stmt->get_result();
                $existingProject = $result->fetch_assoc();

                $stmt->close();

                if (!$existingProject) {
                    $_SESSION['projects_error'] =
                        "Project record not found.";
                } else {
                    $oldImage = $existingProject['project_image'];
                }
            }

            if (!isset($_SESSION['projects_error'])) {

                // HANDLE IMAGE UPLOAD
                if (
                    isset($_FILES['project_image']) &&
                    $_FILES['project_image']['error'] !== UPLOAD_ERR_NO_FILE
                ) {

                    $file = $_FILES['project_image'];

                    if ($file['error'] !== UPLOAD_ERR_OK) {

                        $uploadError = "Image upload failed. Please try again.";

                    } elseif ($file['size'] > 2 * 1024 * 1024) {

                        $uploadError = "Image size must not exceed 2 MB.";

                    } else {

                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mimeType = $finfo->file($file['tmp_name']);

                        $allowedTypes = [
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/webp' => 'webp'
                        ];

                        $imageInfo = @getimagesize($file['tmp_name']);

                        if (
                            !isset($allowedTypes[$mimeType]) ||
                            $imageInfo === false
                        ) {

                            $uploadError =
                                "Only valid JPG, PNG and WEBP images are allowed.";

                        } else {

                            if (
                                !is_dir($uploadDir) &&
                                !mkdir($uploadDir, 0755, true)
                            ) {
                                $uploadError =
                                    "Unable to create project upload directory.";
                            } else {

                                $newImage =
                                    bin2hex(random_bytes(16)) .
                                    '.' .
                                    $allowedTypes[$mimeType];

                                if (
                                    !move_uploaded_file(
                                        $file['tmp_name'],
                                        $uploadDir . $newImage
                                    )
                                ) {
                                    $newImage = null;
                                    $uploadError =
                                        "Unable to save project image.";
                                }
                            }
                        }
                    }
                }

                if ($uploadError !== '') {

                    $_SESSION['projects_error'] = $uploadError;

                } else {

                    $imageValue = $newImage ?? $oldImage;

                    $categoryValue = $category === '' ? null : $category;
                    $descriptionValue = $description === '' ? null : $description;
                    $technologiesValue = $technologies === '' ? null : $technologies;
                    $imageValue = $imageValue === '' ? null : $imageValue;
                    $projectUrlValue = $projectUrl === '' ? null : $projectUrl;
                    $githubUrlValue = $githubUrl === '' ? null : $githubUrl;

                    if ($projectId > 0) {

                        // UPDATE PROJECT
                        $stmt = $conn->prepare("
                            UPDATE projects SET
                                project_name = ?,
                                category = ?,
                                description = ?,
                                technologies = ?,
                                project_image = ?,
                                project_url = ?,
                                github_url = ?,
                                featured = ?,
                                status = ?
                            WHERE id = ?
                            LIMIT 1
                        ");

                        $stmt->bind_param(
                            "sssssssisi",
                            $projectName,
                            $categoryValue,
                            $descriptionValue,
                            $technologiesValue,
                            $imageValue,
                            $projectUrlValue,
                            $githubUrlValue,
                            $featured,
                            $status,
                            $projectId
                        );

                        if ($stmt->execute()) {

                            if ($newImage !== null && $oldImage !== $newImage) {
                                deleteProjectImage($oldImage);
                            }

                            $_SESSION['projects_message'] =
                                "Project updated successfully!";

                        } else {

                            if ($newImage !== null) {
                                deleteProjectImage($newImage);
                            }

                            $_SESSION['projects_error'] =
                                "Unable to update project.";
                        }

                    } else {

                        // ADD PROJECT
                        $stmt = $conn->prepare("
                            INSERT INTO projects
                            (
                                project_name,
                                category,
                                description,
                                technologies,
                                project_image,
                                project_url,
                                github_url,
                                featured,
                                status
                            )
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");

                        $stmt->bind_param(
                            "sssssssis",
                            $projectName,
                            $categoryValue,
                            $descriptionValue,
                            $technologiesValue,
                            $imageValue,
                            $projectUrlValue,
                            $githubUrlValue,
                            $featured,
                            $status
                        );

                        if ($stmt->execute()) {

                            $_SESSION['projects_message'] =
                                "Project added successfully!";

                        } else {

                            if ($newImage !== null) {
                                deleteProjectImage($newImage);
                            }

                            $_SESSION['projects_error'] =
                                "Unable to add project.";
                        }
                    }

                    $stmt->close();
                }
            }
        }

        header("Location: projects.php");
        exit;
    }

    $_SESSION['projects_error'] = "Invalid action.";
    header("Location: projects.php");
    exit;
}

// FETCH PROJECT FOR EDITING
$editingProject = null;

if (isset($_GET['edit'])) {

    $editId = (int)$_GET['edit'];

    if ($editId > 0) {

        $stmt = $conn->prepare("
            SELECT * FROM projects
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->bind_param("i", $editId);
        $stmt->execute();

        $result = $stmt->get_result();
        $editingProject = $result->fetch_assoc();

        $stmt->close();
    }

    if (!$editingProject) {
        $error = "Project record not found.";
    }
}

// FETCH ALL PROJECTS
$projectsList = [];

$stmt = $conn->prepare("
    SELECT * FROM projects
    ORDER BY featured DESC, id DESC
");

$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $projectsList[] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Projects Management | Arju Devi</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background: #08111f;
            color: #fff;
            font-family: Arial, sans-serif;
        }

        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #0d1b2a;
            border-right: 1px solid #1c354a;
            padding: 25px 18px;
            overflow-y: auto;
        }

        .brand {
            font-size: 23px;
            font-weight: bold;
            margin-bottom: 40px;
            text-align: center;
        }

        .brand span {
            color: #00d4ff;
        }

        .sidebar a {
            display: block;
            text-decoration: none;
            color: #a9bbcd;
            padding: 13px 15px;
            border-radius: 8px;
            margin-bottom: 9px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #123247;
            color: #00d4ff;
        }

        .sidebar a.logout {
            color: #ff8585;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h1 {
            font-size: 27px;
            margin-bottom: 8px;
        }

        .page-header p {
            color: #9fb3c8;
        }

        .projects-card {
            max-width: 1050px;
            background: #0d1b2a;
            border: 1px solid #1c354a;
            padding: 28px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #1c354a;
            border-radius: 7px;
            font-size: 15px;
            font-family: Arial, sans-serif;
            color: #fff;
            outline: none;
            background: #08111f;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #00d4ff;
            box-shadow: 0 0 0 3px rgba(0,212,255,.12);
        }

        .form-group textarea {
            resize: vertical;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            color: #c5d5e5;
        }

        .checkbox-group input {
            width: 17px;
            height: 17px;
            accent-color: #00d4ff;
        }

        .save-btn,
        .edit-btn,
        .delete-btn,
        .cancel-btn {
            display: inline-block;
            border: none;
            padding: 11px 20px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
        }

        .save-btn {
            background: #00d4ff;
            color: #08111f;
            padding: 13px 25px;
            font-size: 15px;
        }

        .save-btn:hover {
            background: #00bde5;
        }

        .edit-btn {
            background: #00d4ff;
            color: #08111f;
        }

        .delete-btn {
            background: #b83245;
            color: #fff;
        }

        .delete-btn:hover {
            background: #922638;
        }

        .cancel-btn {
            background: #33475b;
            color: #fff;
            margin-left: 8px;
        }

        .success-message {
            background: #123b32;
            color: #65e6b5;
            border: 1px solid #23775e;
            padding: 13px 16px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .error-message {
            background: #421f27;
            color: #ff9b9b;
            border: 1px solid #8a3947;
            padding: 13px 16px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .project-record {
            background: #08111f;
            border: 1px solid #1c354a;
            border-left: 4px solid #00d4ff;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 18px;
        }

        .project-record h3 {
            color: #00d4ff;
            margin-bottom: 12px;
        }

        .project-record p {
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        .project-preview {
            display: block;
            width: 100%;
            max-width: 300px;
            max-height: 190px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #1c354a;
            margin: 12px 0;
        }

        .current-image {
            max-width: 220px;
            max-height: 140px;
            object-fit: cover;
            border-radius: 8px;
            margin-top: 12px;
            border: 1px solid #1c354a;
        }

        .record-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }

        .status-active {
            color: #65e6b5;
        }

        .status-inactive {
            color: #ff9b9b;
        }

        .featured-label {
            color: #ffd166;
            font-weight: bold;
        }

        .help-text {
            display: block;
            color: #9fb3c8;
            font-size: 12px;
            margin-top: 7px;
        }

        @media(max-width: 650px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 22px 16px;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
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
        <a href="experience.php">Experience</a>
        <a href="projects.php" class="active">Projects</a>
        <a href="certifications.php">Certifications</a>
        <a href="messages.php">Contact Messages</a>
        <a href="settings.php">Settings</a>
        <a href="logout.php" class="logout">Logout</a>
    </nav>

</aside>

<main class="main-content">

    <div class="page-header">
        <h1>Projects Management</h1>
        <p>Add and manage your portfolio projects.</p>
    </div>

    <?php if ($message !== ''): ?>
        <div class="success-message">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error-message">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <!-- ADD / EDIT PROJECT FORM -->

    <div class="projects-card">

        <h2 style="margin-bottom:25px;">
            <?= $editingProject ? 'Edit Project' : 'Add Project' ?>
        </h2>

        <form
            method="POST"
            action="projects.php"
            enctype="multipart/form-data"
        >

            <input type="hidden" name="csrf_token"
                   value="<?= e($csrfToken) ?>">

            <input type="hidden" name="action" value="save">

            <?php if ($editingProject): ?>
                <input
                    type="hidden"
                    name="project_id"
                    value="<?= (int)$editingProject['id'] ?>"
                >
            <?php endif; ?>

            <div class="form-group">
                <label>Project Name *</label>

                <input
                    type="text"
                    name="project_name"
                    maxlength="200"
                    placeholder="Enter project name"
                    value="<?= e($editingProject['project_name'] ?? '') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Project Category</label>

                <input
                    type="text"
                    name="category"
                    maxlength="100"
                    placeholder="e.g. Web Development, PHP Project"
                    value="<?= e($editingProject['category'] ?? '') ?>"
                >
            </div>

            <div class="form-group">
                <label>Project Description</label>

                <textarea
                    name="description"
                    rows="5"
                    placeholder="Describe your project, its purpose and features..."
                ><?= e($editingProject['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label>Technologies Used</label>

                <textarea
                    name="technologies"
                    rows="3"
                    placeholder="e.g. PHP, MySQL, HTML, CSS, JavaScript"
                ><?= e($editingProject['technologies'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label>Project Image</label>

                <input
                    type="file"
                    name="project_image"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                >

                <small class="help-text">
                    Allowed formats: JPG, PNG, WEBP. Maximum size: 2 MB.
                </small>

                <?php if (!empty($editingProject['project_image'])): ?>
                    <p style="margin-top:12px;color:#9fb3c8;">
                        Current Project Image:
                    </p>

                    <img
                        src="../uploads/projects/<?= rawurlencode(basename($editingProject['project_image'])) ?>"
                        alt="Current Project Image"
                        class="current-image"
                    >
                <?php endif; ?>
            </div>

            <div class="form-row">

                <div class="form-group">
                    <label>Live Project URL</label>

                    <input
                        type="url"
                        name="project_url"
                        maxlength="255"
                        placeholder="https://example.com"
                        value="<?= e($editingProject['project_url'] ?? '') ?>"
                    >
                </div>

                <div class="form-group">
                    <label>GitHub URL</label>

                    <input
                        type="url"
                        name="github_url"
                        maxlength="255"
                        placeholder="https://github.com/username/project"
                        value="<?= e($editingProject['github_url'] ?? '') ?>"
                    >
                </div>

            </div>

            <div class="form-row">

                <div class="form-group">
                    <label>Status</label>

                    <select name="status">

                        <option value="active"
                            <?= ($editingProject['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>
                            Active
                        </option>

                        <option value="inactive"
                            <?= ($editingProject['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>
                            Inactive
                        </option>

                    </select>
                </div>

            </div>

            <label class="checkbox-group">

                <input
                    type="checkbox"
                    name="featured"
                    value="1"
                    <?= !empty($editingProject['featured']) ? 'checked' : '' ?>
                >

                Mark this project as Featured

            </label>

            <button type="submit" class="save-btn">
                <?= $editingProject ? 'Update Project' : 'Save Project' ?>
            </button>

            <?php if ($editingProject): ?>
                <a href="projects.php" class="cancel-btn">
                    Cancel Edit
                </a>
            <?php endif; ?>

        </form>

    </div>

    <!-- PROJECT RECORDS -->

    <section class="projects-card">

        <h2 style="margin-bottom:25px;">
            My Projects
        </h2>

        <?php if (!empty($projectsList)): ?>

            <?php foreach ($projectsList as $project): ?>

                <div class="project-record">

                    <h3><?= e($project['project_name']) ?></h3>

                    <?php if (!empty($project['featured'])): ?>
                        <p class="featured-label">★ Featured Project</p>
                    <?php endif; ?>

                    <?php if (!empty($project['project_image'])): ?>
                        <img
                            src="../uploads/projects/<?= rawurlencode(basename($project['project_image'])) ?>"
                            alt="<?= e($project['project_name']) ?>"
                            class="project-preview"
                        >
                    <?php endif; ?>

                    <p>
                        <strong>Category:</strong>
                        <?= e($project['category'] ?: 'N/A') ?>
                    </p>

                    <?php if (!empty($project['description'])): ?>
                        <p style="margin-top:8px;">
                            <strong>Description:</strong><br>
                            <?= nl2br(e($project['description'])) ?>
                        </p>
                    <?php endif; ?>

                    <p style="margin-top:8px;">
                        <strong>Technologies:</strong>
                        <?= e($project['technologies'] ?: 'N/A') ?>
                    </p>

                    <?php if (!empty($project['project_url'])): ?>
                        <p style="margin-top:8px;">
                            <strong>Live Project:</strong>
                            <a
    href="<?= e($project['project_url']) ?>"
    target="_blank"
    rel="noopener noreferrer"
    style="
        display: inline-block;
        padding: 9px 16px;
        background: #00d4ff;
        color: #08111f;
        text-decoration: none;
        font-weight: 600;
        font-size: 13px;
        border-radius: 6px;
        transition: 0.3s;
    "
>
    Visit Project
</a>
                        </p>
                    <?php endif; ?>

                    <?php if (!empty($project['github_url'])): ?>
                        <p style="margin-top:8px;">
                            <strong>GitHub:</strong>
                            <a
                                href="<?= e($project['github_url']) ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                style="color:#00d4ff;"
                            >
                                View Repository
                            </a>
                        </p>
                    <?php endif; ?>

                    <p style="margin-top:8px;">
                        <strong>Status:</strong>

                        <span class="<?= $project['status'] === 'active' ? 'status-active' : 'status-inactive' ?>">
                            <?= e(ucfirst($project['status'])) ?>
                        </span>
                    </p>

                    <div class="record-actions">

                        <a
                            href="projects.php?edit=<?= (int)$project['id'] ?>"
                            class="edit-btn"
                        >
                            Edit
                        </a>

                        <form
                            method="POST"
                            action="projects.php"
                            onsubmit="return confirm('Are you sure you want to delete this project? Its uploaded image will also be deleted.');"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e($csrfToken) ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="delete"
                            >

                            <input
                                type="hidden"
                                name="project_id"
                                value="<?= (int)$project['id'] ?>"
                            >

                            <button type="submit" class="delete-btn">
                                Delete
                            </button>

                        </form>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p style="color:#9fb3c8;">
                No projects found. Add your first project above.
            </p>

        <?php endif; ?>

    </section>

</main>

</body>
</html>