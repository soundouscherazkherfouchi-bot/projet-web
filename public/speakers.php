<?php include '../includes/header.php'; ?>

<?php

$stmt = $pdo->query("
    SELECT id, name, photo, bio, topic
    FROM intervenants
    ORDER BY id ASC
");

$speakers = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<main class="section">

    <span class="section-label">MEET THE EXPERTS</span>

    <h1>Our Speakers</h1>

    <p>
        Meet the professionals, researchers and experts
        participating in TECHCONF 2027.
    </p>


    <div class="speakers-container">

        <?php if (!empty($speakers)): ?>

            <?php foreach ($speakers as $speaker): ?>

                <article class="speaker-card">

                    <?php if (!empty($speaker['photo'])): ?>

                        <img
                            src="../<?= e(ltrim($speaker['photo'], '/')) ?>"
                            alt="<?= e($speaker['name']) ?>"
                            class="speaker-photo"
                        >

                    <?php else: ?>

                        <div class="speaker-avatar">
                            <?= e(strtoupper(substr($speaker['name'], 0, 1))) ?>
                        </div>

                    <?php endif; ?>

                    <h2><?= e($speaker['name']) ?></h2>

                    <p><?= e($speaker['topic']) ?></p>

                    <span><?= e($speaker['bio']) ?></span>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <p>No speakers available at the moment.</p>

        <?php endif; ?>

    </div>

</main>

<?php include '../includes/footer.php'; ?>

