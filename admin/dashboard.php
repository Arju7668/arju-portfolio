<?php

require_once 'includes/auth_check.php';
require_once '../config/database.php';

function getCount($conn, $table) {
    $allowedTables = [
        'projects',
        'skills',
        'education',
        'experience',
        'contact_messages'
    ];

    if (!in_array($table, $allowedTables, true)) {
        return 0;
    }

    $result = $conn->query("SELECT COUNT(*) AS total FROM `$table`");

    if ($result) {
        return (int) $result->fetch_assoc()['total'];
    }

    return 0;
}

$projectsCount = getCount($conn, 'projects');
$skillsCount = getCount($conn, 'skills');
$educationCount = getCount($conn, 'education');
$experienceCount = getCount($conn, 'experience');
$messagesCount = getCount($conn, 'contact_messages');

$adminName = e($_SESSION['admin_name'] ?? 'Admin');

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Arju Devi Portfolio</title>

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

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 35px;
        }

        .topbar h1 {
            font-size: 27px;
        }

        .admin-name {
            color: #00d4ff;
            font-weight: bold;
        }

        .welcome {
            margin-bottom: 30px;
        }

        .welcome h2 {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .welcome p {
            color: #9fb3c8;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .stat-card {
            background: #0d1b2a;
            border: 1px solid #1c354a;
            border-radius: 13px;
            padding: 25px;
            transition: 0.3s;
        }

        .stat-card:hover {
            border-color: #00d4ff;
            transform: translateY(-3px);
        }

        .stat-card p {
            color: #9fb3c8;
            margin-bottom: 16px;
            font-size: 14px;
        }

        .stat-card h2 {
            color: #00d4ff;
            font-size: 32px;
        }

        .section-title {
            margin: 35px 0 18px;
            font-size: 20px;
        }

        .info-card {
            background: #0d1b2a;
            border: 1px solid #1c354a;
            border-radius: 12px;
            padding: 22px;
            color: #a9bbcd;
            line-height: 1.8;
        }

        .logout {
            color: #ff8585 !important;
        }

        @media (max-width: 900px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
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

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .topbar h1 {
                font-size: 22px;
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
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="profile.php">My Profile</a>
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

    <main class="main-content">

        <header class="topbar">
            <h1>Admin Dashboard</h1>

            <p>
                Welcome,
                <span class="admin-name">
                    <?= $adminName ?>
                </span>
            </p>
        </header>

        <section class="welcome">
            <h2>Dashboard Overview</h2>
            <p>Manage your portfolio content from one place.</p>
        </section>

        <section class="stats-grid">

            <div class="stat-card">
                <p>Total Projects</p>
                <h2><?= $projectsCount ?></h2>
            </div>

            <div class="stat-card">
                <p>Total Skills</p>
                <h2><?= $skillsCount ?></h2>
            </div>

            <div class="stat-card">
                <p>Education Records</p>
                <h2><?= $educationCount ?></h2>
            </div>

            <div class="stat-card">
                <p>Experience Records</p>
                <h2><?= $experienceCount ?></h2>
            </div>

            <div class="stat-card">
                <p>Contact Messages</p>
                <h2><?= $messagesCount ?></h2>
            </div>

        </section>

        <h3 class="section-title">Quick Overview</h3>

        <div class="info-card">
            Welcome to your Portfolio Management System.

            <br>

            You can manage your personal information,
            projects, education, skills and experience
            through the admin panel.
        </div>

    </main>

</body>
</html>