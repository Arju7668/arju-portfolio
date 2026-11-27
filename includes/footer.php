<?php

$facebook = validExternalUrl(
    getSetting($siteSettings, 'facebook_url')
);

$instagram = validExternalUrl(
    getSetting($siteSettings, 'instagram_url')
);

$linkedin = validExternalUrl(
    getSetting($siteSettings, 'linkedin_url')
);

$youtube = validExternalUrl(
    getSetting($siteSettings, 'youtube_url')
);

?>

<style>

    .site-footer {
        background: #0d1b2a;
        border-top: 1px solid #1e293b;
        padding: 30px 6%;
        text-align: center;
        margin-top: 50px;
    }

    .footer-socials {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 20px;
        margin-bottom: 18px;
    }

    .footer-socials a {
        color: #00d4ff;
        text-decoration: none;
    }

    .footer-socials a:hover {
        color: white;
    }

    .site-footer p {
        color: #94a3b8;
        font-size: 13px;
        margin: 0;
    }

</style>

<footer class="site-footer">

    <div class="footer-socials">

        <?php if ($facebook): ?>
            <a href="<?= e($facebook) ?>" target="_blank" rel="noopener noreferrer">Facebook</a>
        <?php endif; ?>

        <?php if ($instagram): ?>
            <a href="<?= e($instagram) ?>" target="_blank" rel="noopener noreferrer">Instagram</a>
        <?php endif; ?>

        <?php if ($linkedin): ?>
            <a href="<?= e($linkedin) ?>" target="_blank" rel="noopener noreferrer">LinkedIn</a>
        <?php endif; ?>

        <?php if ($youtube): ?>
            <a href="<?= e($youtube) ?>" target="_blank" rel="noopener noreferrer">YouTube</a>
        <?php endif; ?>

    </div>

    <p>
        &copy; <?= date('Y') ?>
        <?= e($websiteName) ?>.
        All Rights Reserved.
    </p>

</footer>

</body>
</html>