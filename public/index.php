
<?php
include '../includes/header.php';

// CONFERENCE DATE
$conferenceDateRaw = $conference['start_date'] ?? '';

$conferenceTimestamp = !empty($conferenceDateRaw)
    ? strtotime($conferenceDateRaw)
    : false;

$conferenceDate = ($conferenceTimestamp !== false)
    ? date('Y-m-d\TH:i:s', $conferenceTimestamp)
    : '';

// ORGANIZERS
$organizers = $pdo->query(
    "SELECT name, role, institution, photo
     FROM organisateurs
     ORDER BY id"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="conf-home">

    <!-- HERO SECTION -->
    <section class="hero">

        <div class="hero-content">

            <span class="event-label">
                <span class="label-line"></span>
                THE FUTURE OF ROBOTICS
            </span>

            <p class="event-date">
                <?= $conferenceTimestamp !== false
                    ? date('F jS, Y', $conferenceTimestamp)
                    : 'Date coming soon' ?>

                <span class="date-separator">|</span>

                <?= e($conference['venue_name'] ?? '') ?>
            </p>

            <h1>
                <?= e($conference['title'] ?? 'Welcome to TECHCONF') ?>
            </h1>

            <h2>
                <?= e($conference['theme'] ?? '') ?>
            </h2>

            <p class="hero-description">
                <?= e($conference['description'] ?? '') ?>
            </p>

            <!-- COUNTDOWN -->
            <div
                id="countdown"
                data-date="<?= e($conferenceDate) ?>"
            >

                <div class="countdown">

                    <div class="time-box">
                        <span id="days">00</span>
                        <p>DAYS</p>
                    </div>

                    <div class="time-box">
                        <span id="hours">00</span>
                        <p>HOURS</p>
                    </div>

                    <div class="time-box">
                        <span id="minutes">00</span>
                        <p>MINUTES</p>
                    </div>

                    <div class="time-box">
                        <span id="seconds">00</span>
                        <p>SECONDS</p>
                    </div>

                </div>

            </div>

            <div class="hero-buttons">

                <a href="register.php" class="btn-primary">
                    Join the Conference <span>→</span>
                </a>

                <a href="#about" class="btn-secondary">
                    Discover More
                </a>

            </div>

        </div>


        <!-- HERO VISUAL -->
        <div class="hero-visual" aria-hidden="true">

            <div class="visual-grid"></div>

            <div class="visual-orbit orbit-one"></div>
            <div class="visual-orbit orbit-two"></div>
            <div class="visual-orbit orbit-three"></div>

            <div class="visual-core">

                <div class="core-inner">
                    <div class="core-symbol">T</div>
                    <span class="core-ring"></span>
                </div>

            </div>

            <div class="visual-node node-one"></div>
            <div class="visual-node node-two"></div>
            <div class="visual-node node-three"></div>

            <div class="visual-caption">
                <span class="status-dot"></span>
                INNOVATION IN MOTION
            </div>

        </div>

    </section>


    <!-- ABOUT SECTION -->
    <section class="section about-section" id="about">

        <div class="section-heading">

            <span class="section-label">
                DISCOVER OUR EVENT
            </span>

            <h2>About the Conference</h2>

            <p class="section-description">
                <?= e($conference['objectives'] ?? '') ?>
            </p>

        </div>


        <div class="info-grid">

            <div class="info-card">
                <span class="card-number">01</span>
                <div class="card-icon">AUDIENCE</div>
                <h3>Target Audience</h3>
                <p>
                    <?= e($conference['target_audience'] ?? '') ?>
                </p>
            </div>


            <div class="info-card">
                <span class="card-number">02</span>
                <div class="card-icon">RESEARCH</div>
                <h3>Topics</h3>
                <p>
                    <?= e($conference['topics'] ?? '') ?>
                </p>
            </div>


            <div class="info-card">
                <span class="card-number">03</span>
                <div class="card-icon">SCHEDULE</div>
                <h3>Date</h3>

                <p>
                    <?= $conferenceTimestamp !== false
                        ? date('d/m/Y', $conferenceTimestamp)
                        : 'Date not available' ?>
                </p>
            </div>


            <div class="info-card">
                <span class="card-number">04</span>
                <div class="card-icon">LOCATION</div>
                <h3>Venue</h3>
                <p>
                    <?= e($conference['venue_name'] ?? '') ?>
                </p>
            </div>

        </div>

    </section>


    <!-- ORGANIZERS SECTION -->
    <section class="section team-section">

        <div class="section-heading">

            <span class="section-label">
                THE PEOPLE BEHIND THE EVENT
            </span>

            <h2>Meet Our Team</h2>

            <p class="section-description">
                Meet the organizers who make this conference possible.
            </p>

        </div>


        <div class="team-container">

            <?php if (!empty($organizers)): ?>

                <?php foreach ($organizers as $organizer): ?>

                    <article class="team-card">

                        <?php
                            $organizerPhoto = ltrim((string)($organizer['photo'] ?? ''), '/');
                            $organizerPhotoExists = $organizerPhoto !== ''
                                && is_file(__DIR__ . '/../' . $organizerPhoto);
                            $isGeneralChair = strtolower(trim((string)($organizer['role'] ?? ''))) === 'general chair'
                                || strtolower(trim((string)($organizer['name'] ?? ''))) === 'organizer';
                        ?>

                        <?php if ($organizerPhotoExists): ?>

                            <img
                                src="../<?= e($organizerPhoto) ?>"
                                alt="<?= e($organizer['name']) ?>"
                            >

                        <?php else: ?>

                            <div class="team-placeholder<?= $isGeneralChair ? ' team-placeholder-empty' : '' ?>" aria-label="Profile placeholder">
                                <?php if (!$isGeneralChair): ?>
                                    <?= e(mb_strtoupper(mb_substr(trim((string)$organizer['name']), 0, 1, 'UTF-8'), 'UTF-8')) ?>
                                <?php endif; ?>
                            </div>

                        <?php endif; ?>

                        <h3>
                            <?= e($organizer['name']) ?>
                        </h3>

                        <p class="team-role">
                            <?= e($organizer['role']) ?>
                        </p>

                        <small>
                            <?= e($organizer['institution']) ?>
                        </small>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <p>No organizers available at the moment.</p>

            <?php endif; ?>

        </div>

    </section>


    <!-- CTA SECTION -->
    <section class="cta-section">

        <span class="section-label">
            BE PART OF THE FUTURE
        </span>

        <h2>Ideas That Shape Tomorrow.</h2>

        <p>
            Join researchers, professionals and innovators
            to explore the future of robotics and technology.
        </p>

        <a href="register.php" class="btn-primary">
            Register Now <span>→</span>
        </a>

    </section>

</main>

<?php include '../includes/footer.php'; ?>




