<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$message = '';
$error = '';

function deleteOldProfileImage($relativePath)
{
    $prefix = 'uploads/profile/';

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

    $path = __DIR__ . '/../uploads/profile/' . $filename;

    if (is_file($path)) {
        unlink($path);
    }
}

if (empty($_SESSION['profile_csrf_token'])) {
    $_SESSION['profile_csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch existing profile
$stmt = $conn->prepare("SELECT * FROM profile LIMIT 1");
$stmt->execute();

$result = $stmt->get_result();
$profile = $result->fetch_assoc();

$stmt->close();

if (!$profile) {
    $error = "Profile record not found.";
}

// Process profile form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $profile) {

    if (
    !isset($_POST['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !hash_equals(
        $_SESSION['profile_csrf_token'],
        $_POST['csrf_token']
    )
) {
        $error = "Invalid request. Please try again.";

    } else {

        $full_name = trim($_POST['full_name'] ?? '');
        $professional_title = trim($_POST['professional_title'] ?? '');
        $short_bio = trim($_POST['short_bio'] ?? '');
        $about_me = trim($_POST['about_me'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $location = trim($_POST['location'] ?? '');

        $profileImage = $profile['profile_image'];
        $newImageUploaded = false;
        $newImagePath = '';

        // Basic validation
        if ($full_name === '') {
            $error = "Full name is required.";

        } elseif (
            $email !== '' &&
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $error = "Please enter a valid email address.";

        } else {

            // Profile image upload
            if (
                isset($_FILES['profile_image']) &&
                $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                $file = $_FILES['profile_image'];

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $error = "Image upload failed. Please try again.";

                } elseif ($file['size'] > 2 * 1024 * 1024) {
                    $error = "Image size must not exceed 2 MB.";

                } else {

                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/webp' => 'webp'
                    ];

                    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                    $mimeType = $fileInfo->file($file['tmp_name']);

                    $imageInfo = @getimagesize($file['tmp_name']);

                    if (
                        !isset($allowedTypes[$mimeType]) ||
                        $imageInfo === false
                    ) {
                        $error = "Only valid JPG, PNG and WEBP images are allowed.";

                    } else {

                        $uploadDirectory = __DIR__ . '/../uploads/profile/';

if (
    !is_dir($uploadDirectory) &&
    !mkdir($uploadDirectory, 0755, true)
) {
    $error = "Unable to create profile upload directory.";
}

                        if (!is_dir($uploadDirectory)) {
                            mkdir($uploadDirectory, 0755, true);
                        }

                        $extension = $allowedTypes[$mimeType];

                        $fileName = bin2hex(random_bytes(16))
                            . '.' . $extension;

                        $destination = $uploadDirectory . $fileName;

                        if (move_uploaded_file(
                            $file['tmp_name'],
                            $destination
                        )) {
                            $profileImage = 'uploads/profile/' . $fileName;
                            $newImagePath = $destination;
                            $newImageUploaded = true;

                        } else {
                            $error = "Unable to save uploaded image.";
                        }
                    }
                }
            }

            // Update profile in database
            if ($error === '') {

                $stmt = $conn->prepare("
                    UPDATE profile SET
                        full_name = ?,
                        professional_title = ?,
                        short_bio = ?,
                        about_me = ?,
                        email = ?,
                        phone = ?,
                        location = ?,
                        profile_image = ?,
                        updated_at = NOW()
                    LIMIT 1
                ");

                $stmt->bind_param(
                    "ssssssss",
                    $full_name,
                    $professional_title,
                    $short_bio,
                    $about_me,
                    $email,
                    $phone,
                    $location,
                    $profileImage
                );

                if ($stmt->execute()) {

    $message = "Profile updated successfully!";

    if (
        $newImageUploaded &&
        !empty($profile['profile_image']) &&
        $profile['profile_image'] !== $profileImage
    ) {
        deleteOldProfileImage($profile['profile_image']);
    }

                } else {
                    $error = "Unable to update profile.";

                    // Remove newly uploaded file if DB update fails
                    if ($newImageUploaded && file_exists($newImagePath)) {
                        unlink($newImagePath);
                    }
                }

                $stmt->close();
            }
        }
    }

    // Refresh profile data
    $stmt = $conn->prepare("SELECT * FROM profile LIMIT 1");
    $stmt->execute();

    $result = $stmt->get_result();
    $profile = $result->fetch_assoc();

    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Admin Panel</title>

    <style>
        * {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    background: #08111f;
    color: #ffffff;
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
    overflow-x: hidden;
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
    transition: 0.3s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #123247;
    color: #00d4ff;
}

.sidebar a.logout {
    color: #ff8585 !important;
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

.profile-card {
    max-width: 950px;
    background: #0d1b2a;
    border: 1px solid #1c354a;
    padding: 28px;
    border-radius: 12px;
}

.form-group {
    margin-bottom: 22px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #ffffff;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #1c354a;
    border-radius: 7px;
    font-size: 15px;
    font-family: Arial, sans-serif;
    color: #ffffff;
    outline: none;
    background: #08111f;
}

.form-group input:focus,
.form-group textarea:focus {
    border-color: #00d4ff;
    box-shadow: 0 0 0 3px rgba(0, 212, 255, 0.12);
}

.form-group textarea {
    resize: vertical;
}

.save-btn {
    background: #00d4ff;
    color: #08111f;
    border: none;
    padding: 13px 25px;
    border-radius: 7px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
}

.save-btn:hover {
    background: #00bde5;
}

.profile-card p {
    line-height: 1.6;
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

@media (max-width: 650px) {
    .sidebar {
        position: static;
        width: 100%;
        height: auto;
    }

    .main-content {
        margin-left: 0;
        padding: 22px 16px;
    }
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
        <a href="profile.php" class="active">My Profile</a>
        <a href="education.php">Education</a>
        <a href="skills.php">Skills</a>
        <a href="experience.php">Experience</a>
        <a href="projects.php">Projects</a>
        <a href="certifications.php">Certifications</a>
        <a href="messages.php">Contact Messages</a>
        <a href="settings.php">Settings</a>
        <a href="logout.php" class="logout">Logout</a>
    </nav>

</aside>

<div class="main-content">

    <div class="page-header">
        <h1>My Profile</h1>
        <p>Manage your personal and professional information.</p>
    </div>

    <div class="profile-card">
        <?php if ($message): ?>
    <div class="success-message">
        <?php echo e($message); ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="error-message">
        <?php echo e($error); ?>
    </div>
<?php endif; ?>

       <form method="POST" action="" enctype="multipart/form-data">

    <input type="hidden" name="csrf_token"
           value="<?php echo e($_SESSION['profile_csrf_token']); ?>">

    <div class="form-group">
        <label>Full Name</label>
        <input type="text" name="full_name"
               value="<?php echo e($profile['full_name']); ?>"
               maxlength="150" required>
    </div>

    <div class="form-group">
        <label>Professional Title</label>
        <input type="text" name="professional_title"
               value="<?php echo e($profile['professional_title']); ?>"
               maxlength="150">
    </div>

    <div class="form-group">
        <label>Short Bio</label>
        <textarea name="short_bio" rows="3"><?php
            echo e($profile['short_bio']);
        ?></textarea>
    </div>

    <div class="form-group">
        <label>About Me</label>
        <textarea name="about_me" rows="6"><?php
            echo e($profile['about_me']);
        ?></textarea>
    </div>

    <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email"
               value="<?php echo e($profile['email']); ?>">
    </div>

    <div class="form-group">
        <label>Phone Number</label>
        <input type="text" name="phone"
               value="<?php echo e($profile['phone']); ?>"
               maxlength="30">
    </div>

    <div class="form-group">
        <label>Location</label>
        <input type="text" name="location"
               value="<?php echo e($profile['location']); ?>"
               maxlength="150">
    </div>

    <?php if (!empty($profile['profile_image'])): ?>
    <div class="form-group">
        <label>Current Profile Image</label>
        <br>
        <img
            src="../<?php echo e($profile['profile_image']); ?>"
            alt="Profile Image"
            style="width:120px;height:120px;object-fit:cover;border-radius:50%;border:2px solid #00d4ff;"
        >
    </div>
<?php endif; ?>

    <div class="form-group">
    <label>Profile Image</label>
    <input
        type="file"
        name="profile_image"
        accept=".jpg,.jpeg,.png,.webp"
    >
    <small style="color: #9fb3c8;">
        Allowed formats: JPG, JPEG, PNG, WEBP
    </small>
</div>

    <button type="submit" class="save-btn">
        Save Profile
    </button>

</form>
    </div>

</div>

</body>
</html>