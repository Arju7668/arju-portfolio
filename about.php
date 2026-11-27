<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$profile = $conn->query(
    "SELECT * FROM profile LIMIT 1"
)->fetch_assoc();

$education = $conn->query(
    "SELECT * FROM education
     WHERE status = 'active'
     ORDER BY end_year DESC, id DESC"
);

$skills = $conn->query(
    "SELECT * FROM skills
     WHERE status = 'active'
     ORDER BY sort_order ASC, id ASC"
);

$experiences = $conn->query(
    "SELECT * FROM experience
     WHERE status = 'active'
     ORDER BY is_current DESC, start_date DESC"
);

$certifications = $conn->query(
    "SELECT * FROM certifications
     WHERE status = 'active'
     ORDER BY issue_date DESC, id DESC"
);

require_once 'includes/header.php';
?>

<style>
.container {
    max-width: 1100px;
    margin: auto;
    padding: 45px 20px;
}

.page-title {
    text-align: center;
    color: #00d4ff;
    font-size: 36px;
    margin-bottom: 35px;
}

.card {
    background: #0d1b2a;
    border: 1px solid #1e3448;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 22px;
}

.card h2,
.card h3 {
    color: #00d4ff;
}

.card p {
    color: #cbd5e1;
    line-height: 1.8;
}

.grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.muted {
    color: #94a3b8 !important;
}

.certificate-link {
    display: inline-block;
    padding: 9px 16px;
    background: #00d4ff;
    color: #08111f;
    text-decoration: none;
    font-weight: 600;
    border-radius: 6px;
    margin-top: 8px;
}

.certificate-link:hover {
    background: #7ceaff;
}

@media(max-width:600px) {
    .page-title {
        font-size: 29px;
    }
}
</style>

<main class="container">

    <h1 class="page-title">About Me</h1>

    <section class="card">

        <h2><?= e($profile['full_name'] ?? 'Arju Devi') ?></h2>

        <h3><?= e($profile['professional_title'] ?? 'Web Developer') ?></h3>

        <p>
            <?= nl2br(e($profile['about_me'] ?? 'About information will be added soon.')) ?>
        </p>

        <?php if (!empty($profile['email'])): ?>
            <p><strong>Email:</strong> <?= e($profile['email']) ?></p>
        <?php endif; ?>

        <?php if (!empty($profile['phone'])): ?>
            <p><strong>Phone:</strong> <?= e($profile['phone']) ?></p>
        <?php endif; ?>

        <?php if (!empty($profile['location'])): ?>
            <p><strong>Location:</strong> <?= e($profile['location']) ?></p>
        <?php endif; ?>

    </section>

    <section>

        <h2 class="page-title">Education</h2>

        <div class="grid">

            <?php if ($education->num_rows > 0): ?>

                <?php while ($item = $education->fetch_assoc()): ?>

                    <div class="card">

                        <h3><?= e($item['degree']) ?></h3>
                        <p><?= e($item['institution']) ?></p>

                        <p class="muted">
                            <?= e($item['start_year'] ?? '') ?>
                            -
                            <?= e($item['end_year'] ?? '') ?>
                        </p>

                        <?php if (!empty($item['result'])): ?>
                            <p>Result: <?= e($item['result']) ?></p>
                        <?php endif; ?>

                        <p><?= nl2br(e($item['description'] ?? '')) ?></p>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="muted">Education details will be added soon.</p>

            <?php endif; ?>

        </div>

    </section>

    <section>

        <h2 class="page-title">Skills</h2>

        <div class="grid">

            <?php if ($skills->num_rows > 0): ?>

                <?php while ($skill = $skills->fetch_assoc()): ?>

                    <div class="card">

                        <h3><?= e($skill['skill_name']) ?></h3>
                        <p><?= e($skill['category'] ?? '') ?></p>
                        <p>Proficiency: <?= (int)$skill['proficiency'] ?>%</p>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="muted">Skills will be added soon.</p>

            <?php endif; ?>

        </div>

    </section>

    <section>

        <h2 class="page-title">Experience</h2>

        <?php if ($experiences->num_rows > 0): ?>

            <?php while ($item = $experiences->fetch_assoc()): ?>

                <div class="card">

                    <h3><?= e($item['job_title']) ?></h3>
                    <p><?= e($item['company_name']) ?></p>

                    <p class="muted">
                        <?= e($item['employment_type'] ?? '') ?>
                    </p>

                    <p class="muted">
                        <?= !empty($item['start_date']) ? e(date('M Y', strtotime($item['start_date']))) : '' ?>

                        -

                        <?= !empty($item['is_current'])
                            ? 'Present'
                            : (!empty($item['end_date']) ? e(date('M Y', strtotime($item['end_date']))) : '')
                        ?>
                    </p>

                    <p><?= nl2br(e($item['description'] ?? '')) ?></p>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p class="muted">Experience details will be added soon.</p>

        <?php endif; ?>

    </section>

    <section>

        <h2 class="page-title">Certifications</h2>

        <div class="grid">

            <?php if ($certifications->num_rows > 0): ?>

                <?php while ($certificate = $certifications->fetch_assoc()): ?>

                    <div class="card">

                        <h3><?= e($certificate['certificate_name']) ?></h3>

                        <?php if (!empty($certificate['issuing_organization'])): ?>
                            <p>
                                <strong>Issued by:</strong>
                                <?= e($certificate['issuing_organization']) ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($certificate['issue_date'])): ?>
                            <p class="muted">
                                Issue Date:
                                <?= e(date('M Y', strtotime($certificate['issue_date']))) ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($certificate['certificate_file'])): ?>
                            <a
                                class="certificate-link"
                                href="<?= e($certificate['certificate_file']) ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                View Certificate
                            </a>
                        <?php endif; ?>

                        <?php
                        $certificateUrl = validExternalUrl(
                            $certificate['certificate_url'] ?? ''
                        );
                        ?>

                        <?php if (!empty($certificateUrl)): ?>
                            <a
                                class="certificate-link"
                                href="<?= e($certificateUrl) ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                Verify Certificate
                            </a>
                        <?php endif; ?>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="muted">
                    Certifications will be added soon.
                </p>

            <?php endif; ?>

        </div>

    </section>

</main>

<?php require_once 'includes/footer.php'; ?>