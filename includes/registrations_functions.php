<?php
/**
 * Registration helpers (owner: C)
 * Needs a PDO connection ($pdo) from config/db.php
 */

// Number of free places (capacity - confirmed - pending)
function getRemainingPlaces(PDO $pdo): int {
    $capacity = (int)$pdo->query("SELECT capacity FROM conference_info LIMIT 1")->fetchColumn();
    $taken = (int)$pdo->query("SELECT COUNT(*) FROM inscriptions
                               WHERE statut IN ('pending','confirmed')")->fetchColumn();
    return max(0, $capacity - $taken);
}

/**
 * Promote the oldest 'waiting' registrations to 'pending' while places are free.
 * Call it after a registration is rejected or deleted.
 * Returns how many registrations were promoted.
 */
function promoteFromWaitingList(PDO $pdo): int {
    $ownTransaction = !$pdo->inTransaction();
    $promoted = 0;

    try {
        if ($ownTransaction) $pdo->beginTransaction();

        // Lock the active rows so nobody else takes the free place at the same time
        $taken = count($pdo->query("SELECT id FROM inscriptions
                                    WHERE statut IN ('pending','confirmed') FOR UPDATE")->fetchAll());
        $capacity = (int)$pdo->query("SELECT capacity FROM conference_info LIMIT 1")->fetchColumn();
        $free = $capacity - $taken;

        if ($free > 0) {
            $stmt = $pdo->prepare("SELECT id FROM inscriptions
                                   WHERE statut = 'waiting'
                                   ORDER BY created_at ASC, id ASC
                                   LIMIT :n");
            $stmt->bindValue(':n', $free, PDO::PARAM_INT);
            $stmt->execute();
            $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $upd = $pdo->prepare("UPDATE inscriptions SET statut = 'pending' WHERE id = ?");
            foreach ($ids as $id) {
                $upd->execute([$id]);
                $promoted++;
            }
        }

        if ($ownTransaction) $pdo->commit();
    } catch (Throwable $e) {
        if ($ownTransaction && $pdo->inTransaction()) $pdo->rollBack();
        error_log('promoteFromWaitingList failed: ' . $e->getMessage());
        return 0;
    }

    return $promoted;
}