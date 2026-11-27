<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$message = '';
$error = '';

if (!empty($_SESSION['messages_message'])) {
    $message = $_SESSION['messages_message'];
    unset($_SESSION['messages_message']);
}

if (!empty($_SESSION['messages_error'])) {
    $error = $_SESSION['messages_error'];
    unset($_SESSION['messages_error']);
}

if (empty($_SESSION['messages_csrf'])) {
    $_SESSION['messages_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['messages_csrf'];

$allowedStatuses = ['new', 'read', 'replied'];

/* Handle actions */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['messages_csrf'], $_POST['csrf_token'])
    ) {
        $error = 'Invalid request. Please try again.';
    } else {

        $action = $_POST['action'] ?? '';
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

        if (!$id || $id < 1) {
            $error = 'Invalid message ID.';
        } elseif ($action === 'update_status') {

            $status = $_POST['status'] ?? '';

            if (!in_array($status, $allowedStatuses, true)) {
                $error = 'Invalid message status.';
            } else {
                $stmt = $conn->prepare(
                    "UPDATE contact_messages SET status = ? WHERE id = ?"
                );
                $stmt->bind_param("si", $status, $id);
                $stmt->execute();

                if ($stmt->affected_rows >= 0) {
                    $_SESSION['messages_message'] =
                        'Message status updated successfully.';
                }

                $stmt->close();

                header("Location: messages.php");
                exit;
            }

        } elseif ($action === 'delete') {

            $stmt = $conn->prepare(
                "DELETE FROM contact_messages WHERE id = ?"
            );
            $stmt->bind_param("i", $id);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                $_SESSION['messages_message'] =
                    'Message deleted successfully.';
            } else {
                $_SESSION['messages_error'] =
                    'Message not found.';
            }

            $stmt->close();

            header("Location: messages.php");
            exit;

        } else {
            $error = 'Invalid action.';
        }
    }
}

/* Search */
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $searchTerm = '%' . $search . '%';

    $stmt = $conn->prepare(
        "SELECT * FROM contact_messages
         WHERE sender_name LIKE ?
            OR sender_email LIKE ?
            OR subject LIKE ?
         ORDER BY created_at DESC"
    );

    $stmt->bind_param(
        "sss",
        $searchTerm,
        $searchTerm,
        $searchTerm
    );
} else {
    $stmt = $conn->prepare(
        "SELECT * FROM contact_messages ORDER BY created_at DESC"
    );
}

$stmt->execute();
$messages = $stmt->get_result();

/* Statistics */
$stats = $conn->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'new') AS new_count,
        SUM(status = 'read') AS read_count,
        SUM(status = 'replied') AS replied_count
     FROM contact_messages"
)->fetch_assoc();

/* Selected message */
$selectedMessage = null;

if (isset($_GET['view'])) {
    $viewId = filter_var($_GET['view'], FILTER_VALIDATE_INT);

    if ($viewId && $viewId > 0) {
        $stmtView = $conn->prepare(
            "SELECT * FROM contact_messages WHERE id = ?"
        );
        $stmtView->bind_param("i", $viewId);
        $stmtView->execute();
        $selectedMessage = $stmtView->get_result()->fetch_assoc();
        $stmtView->close();

        if ($selectedMessage && $selectedMessage['status'] === 'new') {
            $readStatus = 'read';

            $stmtRead = $conn->prepare(
                "UPDATE contact_messages SET status = ? WHERE id = ?"
            );
            $stmtRead->bind_param("si", $readStatus, $viewId);
            $stmtRead->execute();
            $stmtRead->close();

            $selectedMessage['status'] = 'read';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Contact Messages</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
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

h1 {
    color: #00d4ff;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin: 25px 0;
}

.stat-card {
    background: #0d1b2a;
    padding: 20px;
    border-radius: 10px;
}

.stat-card h3 {
    color: #94a3b8;
    font-size: 14px;
}

.stat-card p {
    font-size: 27px;
    font-weight: bold;
    margin: 8px 0 0;
}

.panel {
    background: #0d1b2a;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 25px;
    overflow-x: auto;
}

.search-form {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.search-form input {
    flex: 1;
    min-width: 0;
    padding: 11px;
    background: #08111f;
    border: 1px solid #34465a;
    border-radius: 6px;
    color: white;
}

.btn {
    display: inline-block;
    padding: 9px 13px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
}

.primary {
    background: #00d4ff;
    color: #08111f;
}

.view {
    background: #2563eb;
    color: white;
}

.delete {
    background: #dc2626;
    color: white;
}

.read-btn {
    background: #475569;
    color: white;
}

.replied-btn {
    background: #15803d;
    color: white;
}

table {
    width: 100%;
    min-width: 750px;
    border-collapse: collapse;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #26384a;
    text-align: left;
    vertical-align: middle;
}

th {
    color: #00d4ff;
}

.status {
    font-weight: bold;
    text-transform: capitalize;
}

.status-new {
    color: #fbbf24;
}

.status-read {
    color: #60a5fa;
}

.status-replied {
    color: #4ade80;
}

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

.detail-row {
    margin-bottom: 18px;
}

.detail-row strong {
    display: block;
    color: #00d4ff;
    margin-bottom: 7px;
}

.message-content {
    background: #08111f;
    border: 1px solid #26384a;
    padding: 18px;
    border-radius: 8px;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    line-height: 1.7;
}

@media(max-width: 1000px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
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

@media(max-width: 500px) {
    .stats {
        grid-template-columns: 1fr 1fr;
    }

    .search-form {
        flex-wrap: wrap;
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
        <a href="profile.php">My Profile</a>
        <a href="education.php">Education</a>
        <a href="skills.php">Skills</a>
        <a href="experience.php">Experience</a>
        <a href="projects.php">Projects</a>
        <a href="certifications.php">Certifications</a>
        <a href="messages.php" class="active">Contact Messages</a>
        <a href="settings.php">Settings</a>
        <a href="logout.php" class="logout">Logout</a>
    </nav>

</aside>

<div class="main-content">

<h1>Contact Messages</h1>
<p style="color:#94a3b8;">Manage messages received from your portfolio website.</p>

<?php if ($message): ?>
    <div class="message"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="error"><?= e($error) ?></div>
<?php endif; ?>

<div class="stats">

    <div class="stat-card">
        <h3>Total Messages</h3>
        <p><?= (int)$stats['total'] ?></p>
    </div>

    <div class="stat-card">
        <h3>New Messages</h3>
        <p style="color:#fbbf24;">
            <?= (int)$stats['new_count'] ?>
        </p>
    </div>

    <div class="stat-card">
        <h3>Read Messages</h3>
        <p style="color:#60a5fa;">
            <?= (int)$stats['read_count'] ?>
        </p>
    </div>

    <div class="stat-card">
        <h3>Replied Messages</h3>
        <p style="color:#4ade80;">
            <?= (int)$stats['replied_count'] ?>
        </p>
    </div>

</div>

<?php if ($selectedMessage): ?>

<div class="panel">

    <h2 style="color:#00d4ff;">Message Details</h2>

    <div class="detail-row">
        <strong>Sender Name</strong>
        <?= e($selectedMessage['sender_name']) ?>
    </div>

    <div class="detail-row">
        <strong>Email Address</strong>
        <?= e($selectedMessage['sender_email']) ?>
    </div>

    <div class="detail-row">
        <strong>Subject</strong>
        <?= e($selectedMessage['subject'] ?: 'No subject') ?>
    </div>

    <div class="detail-row">
        <strong>Received On</strong>
        <?= e($selectedMessage['created_at']) ?>
    </div>

    <div class="detail-row">
        <strong>Message</strong>
        <div class="message-content"><?= e($selectedMessage['message']) ?></div>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;">

        <a class="btn primary"
           href="mailto:<?= e($selectedMessage['sender_email']) ?>?subject=<?= rawurlencode('Re: ' . ($selectedMessage['subject'] ?: 'Your message')) ?>">
            Reply by Email
        </a>

        <a class="btn read-btn" href="messages.php">
            Back to Messages
        </a>

    </div>

</div>

<?php endif; ?>

<div class="panel">

<h2>All Messages</h2>

<form method="GET" class="search-form">

    <input type="text" name="search"
           placeholder="Search name, email or subject..."
           value="<?= e($search) ?>">

    <button type="submit" class="btn primary">Search</button>

    <a href="messages.php" class="btn read-btn">Reset</a>

</form>

<table>

<thead>
<tr>
    <th>#</th>
    <th>Sender</th>
    <th>Subject</th>
    <th>Date</th>
    <th>Status</th>
    <th>Actions</th>
</tr>
</thead>

<tbody>

<?php if ($messages->num_rows > 0): ?>

<?php $count = 1; ?>

<?php while ($row = $messages->fetch_assoc()): ?>

<tr>

    <td><?= $count++ ?></td>

    <td>
        <strong><?= e($row['sender_name']) ?></strong><br>
        <small style="color:#94a3b8;">
            <?= e($row['sender_email']) ?>
        </small>
    </td>

    <td><?= e($row['subject'] ?: 'No subject') ?></td>

    <td><?= e($row['created_at']) ?></td>

    <td>
        <span class="status status-<?= e($row['status']) ?>">
            <?= e($row['status']) ?>
        </span>
    </td>

    <td>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">

            <a class="btn view"
               href="messages.php?view=<?= (int)$row['id'] ?>">
                View
            </a>

            <?php if ($row['status'] !== 'read'): ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                    <input type="hidden" name="status" value="read">
                    <button class="btn read-btn" type="submit">Mark Read</button>
                </form>
            <?php endif; ?>

            <?php if ($row['status'] !== 'replied'): ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                    <input type="hidden" name="status" value="replied">
                    <button class="btn replied-btn" type="submit">Replied</button>
                </form>
            <?php endif; ?>

            <form method="POST"
                  onsubmit="return confirm('Are you sure you want to delete this message?');">

                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">

                <button type="submit" class="btn delete">Delete</button>
            </form>

        </div>
    </td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
    <td colspan="6" style="text-align:center;color:#94a3b8;">
        No messages found.
    </td>
</tr>

<?php endif; ?>

</tbody>
</table>
</div>

</div>

</body>
</html>