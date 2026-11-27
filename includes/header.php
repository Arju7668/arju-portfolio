<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

$siteSettings = getSiteSettings($conn);

$websiteName = getSetting(
    $siteSettings,
    'website_name',
    'Arju Devi'
);

$websiteTitle = getSetting(
    $siteSettings,
    'website_title',
    'Arju Devi | Portfolio'
);

$metaDescription = getSetting(
    $siteSettings,
    'meta_description',
    'Welcome to my professional portfolio.'
);

$logoPath = getSetting($siteSettings, 'logo_path');
$faviconPath = getSetting($siteSettings, 'favicon_path');

$logoUrl = !empty($logoPath)
    ? $logoPath
    : 'assets/images/logo.png';

$faviconUrl = !empty($faviconPath)
    ? $faviconPath
    : 'assets/images/favicon.png';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta
        name="description"
        content="<?= e($metaDescription) ?>"
    >

    <title><?= e($websiteTitle) ?></title>

    <link
        rel="icon"
        href="<?= e($faviconUrl) ?>"
    >

    <style>
* {
    box-sizing: border-box;
}

html {
    width: 100%;
    max-width: 100%;
    scroll-behavior: smooth;
}

body {
    width: 100%;
    max-width: 100%;
    margin: 0;
    background: #08111f;
    color: #e2e8f0;
    font-family: Arial, sans-serif;
}

img,
video,
iframe {
    max-width: 100%;
}

img {
    height: auto;
}

h1, h2, h3, h4, p, a, span {
    overflow-wrap: anywhere;
}

.site-header {
    width: 100%;
    max-width: 100%;
    background: #0d1b2a;
    border-bottom: 1px solid #1e293b;
    padding: 15px 6%;
}

.site-nav {
    width: 100%;
    max-width: 1200px;
    min-width: 0;
    margin: auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}

.site-brand {
    color: white;
    text-decoration: none;
    font-size: 23px;
    font-weight: bold;
    min-width: 0;
}

.site-brand span {
    color: #00d4ff;
}

.site-logo {
    display: block;
    max-width: 200px;
    max-height: 75px;
    width: auto;
    height: auto;
    object-fit: contain;
}

.site-links {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 22px;
    flex-wrap: wrap;
    min-width: 0;
}

.site-links a {
    color: #cbd5e1;
    text-decoration: none;
    font-size: 14px;
    transition: 0.3s;
}

.site-links a:hover {
    color: #00d4ff;
}

/* Common responsive layout */
.container,
main,
section,
.card,
.grid {
    min-width: 0;
    max-width: 100%;
}

.container {
    width: 100%;
}

.grid {
    grid-template-columns: repeat(
        auto-fit,
        minmax(min(250px, 100%), 1fr)
    );
}

.card img {
    max-width: 100%;
    height: auto;
}

input,
textarea,
select,
button {
    max-width: 100%;
    font: inherit;
}

input,
textarea,
select {
    width: 100%;
}

table {
    max-width: 100%;
}

@media (max-width: 768px) {

    .site-header {
        padding: 15px 4%;
    }

    .site-nav {
        flex-direction: column;
        gap: 15px;
    }

    .site-links {
        width: 100%;
        gap: 12px 18px;
    }

    .container {
        padding-left: 15px;
        padding-right: 15px;
    }

    .page-title {
        font-size: clamp(25px, 7vw, 32px);
    }

    .card {
        padding: 18px;
    }

    .grid {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (max-width: 400px) {

    .site-links {
        gap: 10px 14px;
    }

    .site-links a {
        font-size: 13px;
    }

    .site-logo {
        max-width: 170px;
        max-height: 65px;
    }
}
</style>

</head>

<body>

<header class="site-header">

    <nav class="site-nav">

        <a href="index.php" class="site-brand">

            <?php if (!empty($logoPath)): ?>

                <img
                    src="<?= e($logoUrl) ?>"
                    alt="<?= e($websiteName) ?>"
                    class="site-logo"
                >

            <?php else: ?>

                ARJU <span>DEVI</span>

            <?php endif; ?>

        </a>

        <div class="site-links">

            <a href="index.php">Home</a>

            <a href="about.php">About</a>

            <a href="projects.php">Projects</a>

            <a href="contact.php">Contact</a>

        </div>

    </nav>

</header>