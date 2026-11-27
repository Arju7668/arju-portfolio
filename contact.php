<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['contact_csrf'])) {
    $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

$name = '';
$email = '';
$subject = '';
$userMessage = '';

if (!empty($_SESSION['contact_success'])) {
    $message = $_SESSION['contact_success'];
    unset($_SESSION['contact_success']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['sender_name'] ?? '');
    $email = trim($_POST['sender_email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $userMessage = trim($_POST['message'] ?? '');

    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['contact_csrf'], $_POST['csrf_token'])
    ) {
        $error = 'Invalid request. Please refresh and try again.';

    } elseif ($name === '' || $email === '' || $userMessage === '') {
        $error = 'Please fill all required fields.';

    } elseif (mb_strlen($name) > 150) {
        $error = 'Name must not exceed 150 characters.';

    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        mb_strlen($email) > 150
    ) {
        $error = 'Please enter a valid email address.';

    } elseif (mb_strlen($subject) > 200) {
        $error = 'Subject must not exceed 200 characters.';

    } else {

        try {

            $stmt = $conn->prepare(
                "INSERT INTO contact_messages
                (sender_name, sender_email, subject, message)
                VALUES (?, ?, ?, ?)"
            );

            $subjectValue = $subject !== '' ? $subject : null;

            $stmt->bind_param(
                "ssss",
                $name,
                $email,
                $subjectValue,
                $userMessage
            );

            $stmt->execute();
            $stmt->close();

            $_SESSION['contact_success'] =
                'Thank you! Your message has been sent successfully.';

            $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));

            header("Location: contact.php");
            exit;

        } catch (Throwable $e) {

            $error = 'Unable to send your message. Please try again.';

        }
    }
}

require_once 'includes/header.php';
?>

<style>
.container {
    max-width: 850px;
    margin: 55px auto;
    padding: 0 20px;
}

.heading {
    text-align: center;
    margin-bottom: 35px;
}

.heading h1 {
    color: #00d4ff;
    font-size: 36px;
}

.heading p {
    color: #94a3b8;
    line-height: 1.7;
}

.contact-box {
    background: #0d1b2a;
    padding: 35px;
    border-radius: 12px;
    border: 1px solid #1e3448;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 9px;
    color: #cbd5e1;
    font-weight: 600;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 13px;
    background: #08111f;
    color: #fff;
    border: 1px solid #34465a;
    border-radius: 6px;
    font-size: 15px;
    font-family: Arial, sans-serif;
}

.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #00d4ff;
}

.form-group textarea {
    min-height: 150px;
    resize: vertical;
}

.submit-btn {
    display: inline-block;
    background: #00d4ff;
    color: #08111f;
    padding: 13px 25px;
    border: none;
    border-radius: 6px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

.submit-btn:hover {
    background: #00b8df;
}

.success {
    background: #123d32;
    color: #86efac;
    padding: 14px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.error {
    background: #451b24;
    color: #fca5a5;
    padding: 14px;
    border-radius: 6px;
    margin-bottom: 20px;
}

@media(max-width:600px) {
    .container {
        margin-top: 35px;
    }

    .contact-box {
        padding: 22px;
    }

    .heading h1 {
        font-size: 29px;
    }
}
</style>

<main class="container">

    <div class="heading">
        <h1>Contact Me</h1>

        <p>
            Have a question, project idea, or opportunity?
            Feel free to send me a message.
        </p>
    </div>

    <div class="contact-box">

        <?php if ($message): ?>
            <div class="success"><?= e($message) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="contact.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['contact_csrf']) ?>"
            >

            <div class="form-group">

                <label for="sender_name">Your Name *</label>

                <input
                    type="text"
                    id="sender_name"
                    name="sender_name"
                    maxlength="150"
                    value="<?= e($name) ?>"
                    placeholder="Enter your name"
                    required
                >

            </div>

            <div class="form-group">

                <label for="sender_email">Email Address *</label>

                <input
                    type="email"
                    id="sender_email"
                    name="sender_email"
                    maxlength="150"
                    value="<?= e($email) ?>"
                    placeholder="Enter your email"
                    required
                >

            </div>

            <div class="form-group">

                <label for="subject">Subject</label>

                <input
                    type="text"
                    id="subject"
                    name="subject"
                    maxlength="200"
                    value="<?= e($subject) ?>"
                    placeholder="Enter message subject"
                >

            </div>

            <div class="form-group">

                <label for="message">Your Message *</label>

                <textarea
                    id="message"
                    name="message"
                    placeholder="Write your message here..."
                    required
                ><?= e($userMessage) ?></textarea>

            </div>

            <button type="submit" class="submit-btn">
                Send Message
            </button>

        </form>

    </div>

</main>

<?php require_once 'includes/footer.php'; ?>