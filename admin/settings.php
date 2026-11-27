<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$message = '';
$error = '';

$uploadDirectory = __DIR__ . '/../uploads/settings/';

$allowedMimes = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp'
];

$settingKeys = [
    'website_name',
    'website_title',
    'meta_description',
    'logo_path',
    'favicon_path',
    'facebook_url',
    'instagram_url',
    'linkedin_url',
    'youtube_url'
];

function getPortfolioSettings($conn, $keys)
{
    $settings = [];

    $result = $conn->query(
        "SELECT setting_key, setting_value FROM site_settings"
    );

    while ($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    foreach ($keys as $key) {
        if (!isset($settings[$key])) {
            $settings[$key] = '';
        }
    }

    return $settings;
}

function uploadSettingImage($field, $directory, $allowedMimes)
{
    if (
        !isset($_FILES[$field]) ||
        $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Image upload failed. Please try again.');
    }

    if ($_FILES[$field]['size'] > 2 * 1024 * 1024) {
        throw new Exception('Image size must be less than 2 MB.');
    }

    $tmpFile = $_FILES[$field]['tmp_name'];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpFile);

    if (!isset($allowedMimes[$mime])) {
        throw new Exception(
            'Only JPG, PNG and WEBP images are allowed.'
        );
    }

    if (@getimagesize($tmpFile) === false) {
        throw new Exception('Invalid image file.');
    }

    $extension = $allowedMimes[$mime];
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;

    if (!move_uploaded_file(
        $tmpFile,
        $directory . $filename
    )) {
        throw new Exception('Unable to save uploaded image.');
    }

    return 'uploads/settings/' . $filename;
}

function deleteOldSettingImage($relativePath)
{
    $prefix = 'uploads/settings/';

    if (
        !is_string($relativePath) ||
        strpos($relativePath, $prefix) !== 0
    ) {
        return;
    }

    $filename = substr($relativePath, strlen($prefix));

    if (
        $filename === '' ||
        basename($filename) !== $filename
    ) {
        return;
    }

    $path = __DIR__ . '/../uploads/settings/' . $filename;

    if (is_file($path)) {
        unlink($path);
    }
}

function savePortfolioSetting($conn, $key, $value)
{
    $stmt = $conn->prepare(
        "SELECT id FROM site_settings WHERE setting_key = ? LIMIT 1"
    );

    $stmt->bind_param("s", $key);
    $stmt->execute();

    $result = $stmt->get_result();
    $existing = $result->fetch_assoc();
    $stmt->close();

    if ($existing) {
        $stmt = $conn->prepare(
            "UPDATE site_settings
             SET setting_value = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?"
        );

        $stmt->bind_param("si", $value, $existing['id']);
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO site_settings (setting_key, setting_value)
             VALUES (?, ?)"
        );

        $stmt->bind_param("ss", $key, $value);
    }

    $stmt->execute();
    $stmt->close();
}

$settings = getPortfolioSettings($conn, $settingKeys);

if (empty($_SESSION['settings_csrf_token'])) {
    $_SESSION['settings_csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $newUploads = [];
    $oldFilesToDelete = [];

    try {

        if (
    !isset($_POST['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !hash_equals(
        $_SESSION['settings_csrf_token'],
        $_POST['csrf_token']
    )
) {
    throw new Exception(
        'Invalid request. Please refresh the page and try again.'
    );
}

        $textKeys = [
            'website_name',
            'website_title',
            'meta_description'
        ];

        $urlKeys = [
            'facebook_url',
            'instagram_url',
            'linkedin_url',
            'youtube_url'
        ];

        $updatedSettings = [];

        foreach ($textKeys as $key) {
            $updatedSettings[$key] = trim($_POST[$key] ?? '');
        }

        foreach ($urlKeys as $key) {

            $url = trim($_POST[$key] ?? '');

            if ($url !== '') {
                if (
                    !filter_var($url, FILTER_VALIDATE_URL) ||
                    !in_array(
                        strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''),
                        ['http', 'https'],
                        true
                    )
                ) {
                    throw new Exception(
                        'Please enter valid social media URLs.'
                    );
                }
            }

            $updatedSettings[$key] = $url;
        }

        if (
            strlen($updatedSettings['website_name']) > 150 ||
            strlen($updatedSettings['website_title']) > 200 ||
            strlen($updatedSettings['meta_description']) > 500
        ) {
            throw new Exception('Please check the length of your settings.');
        }

        $updatedSettings['logo_path'] = $settings['logo_path'];
        $updatedSettings['favicon_path'] = $settings['favicon_path'];

        if (
    !is_dir($uploadDirectory) &&
    !mkdir($uploadDirectory, 0755, true)
) {
    throw new Exception(
        'Unable to create settings upload directory.'
    );
}

        $newLogo = uploadSettingImage(
            'website_logo',
            $uploadDirectory,
            $allowedMimes
        );

        if ($newLogo !== null) {
            $updatedSettings['logo_path'] = $newLogo;
            $newUploads[] = $newLogo;

            if (!empty($settings['logo_path'])) {
                $oldFilesToDelete[] = $settings['logo_path'];
            }
        }

        $newFavicon = uploadSettingImage(
            'website_favicon',
            $uploadDirectory,
            $allowedMimes
        );

        if ($newFavicon !== null) {
            $updatedSettings['favicon_path'] = $newFavicon;
            $newUploads[] = $newFavicon;

            if (!empty($settings['favicon_path'])) {
                $oldFilesToDelete[] = $settings['favicon_path'];
            }
        }

        $conn->begin_transaction();

        foreach ($updatedSettings as $key => $value) {
            savePortfolioSetting($conn, $key, $value);
        }

        $conn->commit();

        foreach ($oldFilesToDelete as $oldFile) {
    deleteOldSettingImage($oldFile);
}

        $settings = getPortfolioSettings($conn, $settingKeys);

        $message = 'Website settings updated successfully!';

        $_SESSION['settings_csrf_token'] = bin2hex(random_bytes(32));

    } catch (Throwable $e) {

        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }

        foreach ($newUploads as $newFile) {
            $safePath = '../' . ltrim($newFile, '/');

            if (
                strpos($newFile, 'uploads/settings/') === 0 &&
                is_file($safePath)
            ) {
                @unlink($safePath);
            }
        }

        $error = $e->getMessage();

        $settings = getPortfolioSettings($conn, $settingKeys);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Website Settings | Admin</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #08111f;
            color: #e2e8f0;
            font-family: Arial, sans-serif;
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

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h1 {
            margin: 0 0 8px;
            color: #00d4ff;
        }

        .page-header p {
            color: #94a3b8;
            margin: 0;
        }

        .settings-card {
            background: #0d1b2a;
            border: 1px solid #1e293b;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            max-width: 950px;
        }

        .settings-card h2 {
            color: #00d4ff;
            font-size: 19px;
            margin: 0 0 22px;
            padding-bottom: 12px;
            border-bottom: 1px solid #263548;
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
        .form-group textarea {
            width: 100%;
            padding: 12px;
            background: #08111f;
            border: 1px solid #334155;
            border-radius: 6px;
            color: white;
            outline: none;
            font-size: 14px;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #00d4ff;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-group input[type="file"] {
            padding: 10px;
        }

        .help-text {
            color: #94a3b8;
            font-size: 12px;
            margin-top: 7px;
        }

        .preview-image {
            display: block;
            max-width: 200px;
            max-height: 100px;
            object-fit: contain;
            background: #ffffff;
            padding: 8px;
            border-radius: 6px;
            margin-top: 12px;
        }

        .favicon-preview {
            max-width: 64px;
            max-height: 64px;
        }

        .save-btn {
            background: #00d4ff;
            color: #08111f;
            border: none;
            padding: 13px 25px;
            border-radius: 6px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        .save-btn:hover {
            background: #38bdf8;
        }

        .alert {
            padding: 14px;
            border-radius: 6px;
            margin-bottom: 20px;
            max-width: 950px;
        }

        .success {
            background: #064e3b;
            color: #a7f3d0;
        }

        .danger {
            background: #7f1d1d;
            color: #fecaca;
        }

        @media(max-width: 900px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main-content {
                margin-left: 0;
                padding: 18px;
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
        <a href="projects.php">Projects</a>
        <a href="certifications.php">Certifications</a>
        <a href="messages.php">Contact Messages</a>
        <a href="settings.php" class="active">Settings</a>
        <a href="logout.php" class="logout">Logout</a>
    </nav>
</aside>

<main class="main-content">

    <div class="page-header">
        <h1>Website Settings</h1>
        <p>Manage your portfolio website information and appearance.</p>
    </div>

    <?php if ($message): ?>
        <div class="alert success">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert danger">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($_SESSION['settings_csrf_token']) ?>"
        >

        <section class="settings-card">

            <h2>General Website Information</h2>

            <div class="form-group">
                <label>Website Name</label>
                <input
                    type="text"
                    name="website_name"
                    maxlength="150"
                    value="<?= e($settings['website_name']) ?>"
                    placeholder="Arju Devi"
                >
            </div>

            <div class="form-group">
                <label>Website Title</label>
                <input
                    type="text"
                    name="website_title"
                    maxlength="200"
                    value="<?= e($settings['website_title']) ?>"
                    placeholder="Arju Devi | Portfolio"
                >
            </div>

            <div class="form-group">
                <label>Meta Description</label>
                <textarea
                    name="meta_description"
                    maxlength="500"
                    placeholder="Write a short description of your portfolio website..."
                ><?= e($settings['meta_description']) ?></textarea>
                <div class="help-text">
                    Short description for search engines.
                </div>
            </div>

        </section>

        <section class="settings-card">

            <h2>Website Logo & Favicon</h2>

            <div class="form-group">
                <label>Website Logo</label>

                <input
                    type="file"
                    name="website_logo"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <div class="help-text">
                    Allowed: JPG, PNG, WEBP. Maximum size: 2 MB.
                </div>

                <?php if (!empty($settings['logo_path'])): ?>
                    <img
                        src="../<?= e($settings['logo_path']) ?>"
                        class="preview-image"
                        alt="Current Website Logo"
                    >
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Website Favicon</label>

                <input
                    type="file"
                    name="website_favicon"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <div class="help-text">
                    Allowed: JPG, PNG, WEBP. Maximum size: 2 MB.
                </div>

                <?php if (!empty($settings['favicon_path'])): ?>
                    <img
                        src="../<?= e($settings['favicon_path']) ?>"
                        class="preview-image favicon-preview"
                        alt="Current Favicon"
                    >
                <?php endif; ?>
            </div>

        </section>

        <section class="settings-card">

            <h2>Social Media Links</h2>

            <div class="form-group">
                <label>Facebook URL</label>
                <input
                    type="url"
                    name="facebook_url"
                    value="<?= e($settings['facebook_url']) ?>"
                    placeholder="https://www.facebook.com/yourprofile"
                >
            </div>

            <div class="form-group">
                <label>Instagram URL</label>
                <input
                    type="url"
                    name="instagram_url"
                    value="<?= e($settings['instagram_url']) ?>"
                    placeholder="https://www.instagram.com/yourprofile"
                >
            </div>

            <div class="form-group">
                <label>LinkedIn URL</label>
                <input
                    type="url"
                    name="linkedin_url"
                    value="<?= e($settings['linkedin_url']) ?>"
                    placeholder="https://www.linkedin.com/in/yourprofile"
                >
            </div>

            <div class="form-group">
                <label>YouTube URL</label>
                <input
                    type="url"
                    name="youtube_url"
                    value="<?= e($settings['youtube_url']) ?>"
                    placeholder="https://www.youtube.com/@yourchannel"
                >
            </div>

        </section>

        <button type="submit" class="save-btn">
            Save Website Settings
        </button>

    </form>

</main>

</body>
</html>