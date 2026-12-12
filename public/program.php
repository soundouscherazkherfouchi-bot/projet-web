<?php include '../includes/header.php'; ?>

<?php

$stmt = $pdo->query("
    SELECT
        p.day,
        p.start_time,
        p.end_time,
        p.title,
        p.room,
        i.name AS speaker_name
    FROM programme p
    LEFT JOIN intervenants i
        ON p.intervenant_id = i.id
    ORDER BY p.day ASC, p.start_time ASC
");

$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$programByDay = [];

foreach ($sessions as $session) {
    $programByDay[$session['day']][] = $session;
}

?>

<main class="program-section">

    <div class="program-header">

        <span class="section-label">PLAN YOUR EXPERIENCE</span>

        <h1>Conference Program</h1>

        <p>
            Explore the conference schedule and discover
            three days of innovation, learning and collaboration.
        </p>

    </div>


    <div class="program-container">

        <?php if (!empty($programByDay)): ?>

            <?php $dayNumber = 1; ?>

            <?php foreach ($programByDay as $date => $daySessions): ?>

                <div class="program-card">

                    <span>
                        DAY <?= sprintf('%02d', $dayNumber) ?>
                    </span>

                    <h2>
                        <?= date('F j, Y', strtotime($date)) ?>
                    </h2>

                    <ul>

                        <?php foreach ($daySessions as $session): ?>

                            <li>

                                <strong>
                                    <?= date('H:i', strtotime($session['start_time'])) ?>
                                    -
                                    <?= date('H:i', strtotime($session['end_time'])) ?>
                                </strong>

                                <h3><?= e($session['title']) ?></h3>

                                <p>
                                    <strong>Speaker:</strong>
                                    <?= e($session['speaker_name'] ?? 'To be announced') ?>
                                </p>

                                <p>
                                    <strong>Room:</strong>
                                    <?= e($session['room'] ?? 'Not specified') ?>
                                </p>

                            </li>

                        <?php endforeach; ?>

                    </ul>

                </div>

                <?php $dayNumber++; ?>

            <?php endforeach; ?>

        <?php else: ?>

            <p>No program sessions available at the moment.</p>

        <?php endif; ?>

    </div>

</main>

<?php include '../includes/footer.php'; ?>
