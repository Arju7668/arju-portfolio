<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$siteSettings = getSiteSettings($conn);

$profile = $conn->query(
    "SELECT * FROM profile LIMIT 1"
)->fetch_assoc();

$skills = $conn->query(
    "SELECT * FROM skills
     WHERE status = 'active'
     ORDER BY sort_order ASC, id ASC
     LIMIT 12"
);

$experiences = $conn->query(
    "SELECT * FROM experience
     WHERE status = 'active'
     ORDER BY is_current DESC, start_date DESC
     LIMIT 3"
);

$projects = $conn->query(
    "SELECT * FROM projects
     WHERE status = 'active' AND featured = 1
     ORDER BY created_at DESC
     LIMIT 6"
);

require_once 'includes/header.php';
?>

<style>
* {
    box-sizing: border-box;
}

html,
body {
    width: 100%;
    max-width: 100%;
    margin: 0;
}

html {
    overflow-x: clip;
}

body {
    overflow-x: clip;
}

.container {
    width: 100%;
    max-width: 1150px;
    min-width: 0;
    margin: 0 auto;
    padding: 35px 20px;
}

.hero {
    width: 100%;
    min-width: 0;
    min-height: 430px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 40px;
    flex-wrap: wrap;
    padding: 45px 0;
}

.hero-content {
    flex: 1 1 280px;
    min-width: 0;
    max-width: 100%;
}

.hero h1 {
    font-size: 44px;
    margin: 10px 0;
    color: white;
    overflow-wrap: anywhere;
}

.hero h2 {
    color: #00d4ff;
    font-size: 25px;
    overflow-wrap: anywhere;
}

.hero p {
    color: #94a3b8;
    line-height: 1.8;
    max-width: 650px;
    overflow-wrap: anywhere;
}

.hero-image {
    display: block;
    width: 260px;
    max-width: 100%;
    height: 260px;
    flex: 0 1 260px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #00d4ff;
}

.btn {
    display: inline-block;
    max-width: 100%;
    padding: 12px 22px;
    background: #00d4ff;
    color: #08111f;
    text-decoration: none;
    font-weight: bold;
    border-radius: 6px;
    margin: 12px 10px 0 0;
    overflow-wrap: anywhere;
}

.btn-outline {
    background: transparent;
    color: #00d4ff;
    border: 1px solid #00d4ff;
}

.section {
    width: 100%;
    min-width: 0;
    margin-top: 55px;
}

.section-title {
    color: #00d4ff;
    font-size: 28px;
    margin-bottom: 25px;
    overflow-wrap: anywhere;
}

.cards {
    width: 100%;
    min-width: 0;
    display: grid;
    grid-template-columns: repeat(
        auto-fit,
        minmax(min(230px, 100%), 1fr)
    );
    gap: 20px;
}

.card {
    width: 100%;
    min-width: 0;
    max-width: 100%;
    background: #0d1b2a;
    border: 1px solid #1e3448;
    border-radius: 10px;
    padding: 22px;
    overflow-wrap: anywhere;
}

.card h3 {
    color: #00d4ff;
    margin-top: 0;
}

.card p {
    color: #cbd5e1;
    line-height: 1.7;
    overflow-wrap: anywhere;
}

.project-image {
    display: block;
    width: 100%;
    max-width: 100%;
    height: 170px;
    object-fit: cover;
    border-radius: 7px;
    margin-bottom: 15px;
}

.muted {
    color: #94a3b8;
    line-height: 1.7;
    overflow-wrap: anywhere;
}

@media (max-width: 650px) {

    .container {
        padding: 25px 15px;
    }

    .hero {
        min-height: auto;
        text-align: center;
        justify-content: center;
        gap: 25px;
        padding: 30px 0;
    }

    .hero-content {
        flex: 1 1 100%;
        width: 100%;
    }

    .hero h1 {
        font-size: clamp(28px, 8vw, 34px);
    }

    .hero h2 {
        font-size: 21px;
    }

    .hero-image {
        width: 210px;
        height: 210px;
        flex: 0 1 210px;
    }

    .section {
        margin-top: 40px;
    }

    .section-title {
        font-size: 25px;
    }

    .cards {
        grid-template-columns: minmax(0, 1fr);
    }

    .card {
        padding: 18px;
    }

    .btn {
        margin-right: 5px;
        margin-left: 5px;
    }
}

@media (max-width: 350px) {

    .container {
        padding-left: 12px;
        padding-right: 12px;
    }

    .hero h1 {
        font-size: 27px;
    }

    .hero h2 {
        font-size: 19px;
    }

    .hero-image {
        width: 180px;
        height: 180px;
        flex-basis: 180px;
    }

    .btn {
        padding: 10px 14px;
        font-size: 13px;
    }
}
</style>

<main class="container">

    <section class="hero">

        <div class="hero-content">

            <p style="color:#00d4ff;">WELCOME TO MY PORTFOLIO</p>

            <h1>
                Hi, I'm
                <?= e($profile['full_name'] ?? 'Arju Devi') ?>
            </h1>

            <h2>
                <?= e($profile['professional_title'] ?? 'BCA Student | Web Developer') ?>
            </h2>

            <p>
                <?= e($profile['short_bio'] ?? 'Welcome to my professional portfolio.') ?>
            </p>

            <a href="projects.php" class="btn">View My Projects</a>

            <a href="contact.php" class="btn btn-outline">Contact Me</a>

            <?php if (!empty($profile['resume_file'])): ?>
                <a
                    href="<?= e($profile['resume_file']) ?>"
                    class="btn btn-outline"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    View Resume
                </a>
            <?php endif; ?>

        </div>

        <?php if (!empty($profile['profile_image'])): ?>
            <img
                src="<?= e($profile['profile_image']) ?>"
                alt="Profile Photo"
                class="hero-image"
            >
        <?php endif; ?>

    </section>

    <section class="section">

        <h2 class="section-title">About Me</h2>

        <div class="card">
            <p class="muted">
                <?= nl2br(e($profile['about_me'] ?? 'Profile information will be available soon.')) ?>
            </p>

            <a href="about.php" class="btn">Read More</a>
        </div>

    </section>

    <section class="section">

        <h2 class="section-title">My Skills</h2>

        <div class="cards">

            <?php if ($skills->num_rows > 0): ?>

                <?php while ($skill = $skills->fetch_assoc()): ?>

                    <div class="card">
                        <h3><?= e($skill['skill_name']) ?></h3>

                        <p>
                            <?= e($skill['category'] ?? 'Professional Skill') ?>
                        </p>

                        <div style="background:#263548;height:8px;border-radius:10px;">
                            <div style="
                                width:<?= (int)$skill['proficiency'] ?>%;
                                height:8px;
                                background:#00d4ff;
                                border-radius:10px;
                            "></div>
                        </div>

                        <p><?= (int)$skill['proficiency'] ?>%</p>
                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="muted">Skills will be added soon.</p>

            <?php endif; ?>

        </div>

    </section>

    <section class="section">

        <h2 class="section-title">Featured Projects</h2>

        <div class="cards">

            <?php if ($projects->num_rows > 0): ?>

                <?php while ($project = $projects->fetch_assoc()): ?>

                    <div class="card">

                        <?php if (!empty($project['project_image'])): ?>
                            <img
                               src="uploads/projects/<?= e(basename($project['project_image'])) ?>"
                                alt="<?= e($project['project_name']) ?>"
                                class="project-image"
                            >
                        <?php endif; ?>

                        <h3><?= e($project['project_name']) ?></h3>

                        <p><?= e($project['category'] ?? '') ?></p>

                        <p>
                            <?= e($project['description'] ?? '') ?>
                        </p>

                        <a href="projects.php" class="btn">View Details</a>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="muted">Featured projects will be added soon.</p>

            <?php endif; ?>

        </div>

    </section>

    <section class="section">

        <h2 class="section-title">Experience</h2>

        <div class="cards">

            <?php if ($experiences->num_rows > 0): ?>

                <?php while ($experience = $experiences->fetch_assoc()): ?>

                    <div class="card">

                        <h3><?= e($experience['job_title']) ?></h3>

                        <p>
                            <?= e($experience['company_name']) ?>
                        </p>

                        <p class="muted">
                            <?= e($experience['employment_type'] ?? '') ?>
                        </p>

                        <p class="muted">
                            <?= nl2br(e($experience['description'] ?? '')) ?>
                        </p>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="muted">Experience details will be added soon.</p>

            <?php endif; ?>

        </div>

    </section>

</main>

<?php require_once 'includes/footer.php'; ?>