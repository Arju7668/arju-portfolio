<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$projects = $conn->query(
    "SELECT * FROM projects
     WHERE status = 'active'
     ORDER BY featured DESC, created_at DESC"
);

require_once 'includes/header.php';
?>

<style>
.container {
    width: 100%;
    max-width: 1150px;
    min-width: 0;
    margin: auto;
    padding: 45px 20px;
}

.page-title {
    text-align: center;
    color: #00d4ff;
    font-size: 36px;
    margin-bottom: 12px;
}

.subtitle {
    color: #94a3b8;
    text-align: center;
    margin-bottom: 35px;
}

.project-grid {
    display: grid;
    grid-template-columns: repeat(
        auto-fit,
        minmax(min(280px, 100%), 1fr)
    );
    gap: 25px;
    width: 100%;
}

.project-card {
    min-width: 0;
    max-width: 100%;
    background: #0d1b2a;
    border: 1px solid #1e3448;
    border-radius: 10px;
    overflow: hidden;
    padding-bottom: 22px;
}

.project-image {
    width: 100%;
    max-width: 100%;
    height: 200px;
    object-fit: cover;
    display: block;
}

.project-content {
    padding: 20px;
    min-width: 0;
    overflow-wrap: anywhere;
}

.project-content h2 {
    color: #00d4ff;
    font-size: 21px;
}

.project-content p {
    color: #cbd5e1;
    line-height: 1.7;
    overflow-wrap: anywhere;
}

.category {
    color: #94a3b8 !important;
    font-size: 13px;
}

.featured {
    display: inline-block;
    background: #164e63;
    color: #a5f3fc;
    padding: 5px 10px;
    font-size: 12px;
    border-radius: 20px;
}

.project-btn {
    display: inline-block;
    max-width: 100%;
    background: #00d4ff;
    color: #08111f;
    text-decoration: none;
    padding: 10px 15px;
    margin: 5px 5px 0 0;
    border-radius: 5px;
    font-weight: bold;
    font-size: 13px;
}

.empty {
    color: #94a3b8;
    text-align: center;
    grid-column: 1 / -1;
    padding: 35px;
}

@media(max-width: 650px) {
    .container {
        padding: 30px 15px;
    }

    .page-title {
        font-size: 29px;
    }

    .project-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .project-content {
        padding: 16px;
    }
}
</style>

<main class="container">

    <h1 class="page-title">My Projects</h1>

    <p class="subtitle">
        Explore some of my work and development projects.
    </p>

    <div class="project-grid">

        <?php if ($projects->num_rows > 0): ?>

            <?php while ($project = $projects->fetch_assoc()): ?>

                <article class="project-card">

                    <?php if (!empty($project['project_image'])): ?>

                        <img
                            src="uploads/projects/<?= e(basename($project['project_image'])) ?>"
                            alt="<?= e($project['project_name']) ?>"
                            class="project-image"
                            loading="lazy"
                        >

                    <?php endif; ?>

                    <div class="project-content">

                        <?php if (!empty($project['featured'])): ?>
                            <span class="featured">Featured Project</span>
                        <?php endif; ?>

                        <h2><?= e($project['project_name']) ?></h2>

                        <?php if (!empty($project['category'])): ?>
                            <p class="category">
                                <?= e($project['category']) ?>
                            </p>
                        <?php endif; ?>

                        <p>
                            <?= nl2br(e($project['description'] ?? '')) ?>
                        </p>

                        <?php if (!empty($project['technologies'])): ?>
                            <p>
                                <strong>Technologies:</strong><br>
                                <?= nl2br(e($project['technologies'])) ?>
                            </p>
                        <?php endif; ?>

                        <?php
                        $projectUrl = validExternalUrl(
                            $project['project_url'] ?? ''
                        );

                        $githubUrl = validExternalUrl(
                            $project['github_url'] ?? ''
                        );
                        ?>

                        <?php if ($projectUrl): ?>
                            <a
                                href="<?= e($projectUrl) ?>"
                                class="project-btn"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                Visit Project
                            </a>
                        <?php endif; ?>

                        <?php if ($githubUrl): ?>
                            <a
                                href="<?= e($githubUrl) ?>"
                                class="project-btn"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                GitHub
                            </a>
                        <?php endif; ?>

                    </div>

                </article>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="empty">
                No projects are available right now.
            </div>

        <?php endif; ?>

    </div>

</main>

<?php require_once 'includes/footer.php'; ?>