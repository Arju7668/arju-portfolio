<?php

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once '../config/database.php';

if (!empty($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['login_csrf'], $csrfToken)
    ) {
        $error = "Invalid request. Please refresh the page.";

    } else {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (
            $email === '' ||
            $password === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $error = "Please enter valid email and password.";

        } else {

            $stmt = $conn->prepare(
                "SELECT id, full_name, email, password_hash, status
                 FROM admin_users
                 WHERE email = ?
                 LIMIT 1"
            );

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $stmt->bind_result(
                $adminId,
                $fullName,
                $adminEmail,
                $passwordHash,
                $status
            );

            $loginSuccess = (
                $stmt->fetch() &&
                $status === 'active' &&
                password_verify($password, $passwordHash)
            );

            $stmt->close();

            if ($loginSuccess) {

                session_regenerate_id(true);

                $_SESSION['admin_id'] = $adminId;
                $_SESSION['admin_name'] = $fullName;
                $_SESSION['admin_email'] = $adminEmail;

                unset($_SESSION['login_csrf']);

                header("Location: dashboard.php");
                exit;

            } else {
                $error = "Invalid email or password.";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | Arju Devi Portfolio</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: Arial, sans-serif;
            background: #08111f;
            color: #ffffff;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            padding: 40px 32px;
            background: #0d1b2a;
            border: 1px solid #1c354a;
            border-radius: 18px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.35);
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header h1 {
            font-size: 27px;
            margin-bottom: 10px;
        }

        .login-header h1 span {
            color: #00d4ff;
        }

        .login-header p {
            color: #9fb3c8;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 9px;
            font-size: 14px;
            color: #d5e2ee;
        }

        input {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #29465c;
            border-radius: 9px;
            outline: none;
            background: #081522;
            color: #ffffff;
            font-size: 15px;
        }

        input:focus {
            border-color: #00d4ff;
            box-shadow: 0 0 0 3px rgba(0, 212, 255, 0.12);
        }

        .login-button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 9px;
            background: #00d4ff;
            color: #08111f;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }

        .login-button:hover {
            background: #00bce5;
            transform: translateY(-2px);
        }

        .error-message {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 8px;
            background: rgba(255, 75, 75, 0.12);
            border: 1px solid #a94343;
            color: #ff8585;
            font-size: 14px;
        }

        .login-footer {
            text-align: center;
            margin-top: 25px;
            color: #8298ac;
            font-size: 12px;
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 32px 22px;
            }

            .login-header h1 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

    <div class="login-container">

        <div class="login-header">
            <h1>ARJU <span>DEVI</span></h1>
            <p>Portfolio Admin Panel</p>
            <p style="margin-top: 12px;">
                Sign in to manage your portfolio
            </p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="error-message">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <div class="form-group">
                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="login-button">
                Sign In
            </button>

        </form>

        <div class="login-footer">
            &copy; <?= date('Y') ?> Arju Devi. All Rights Reserved.
        </div>

    </div>

</body>
</html>