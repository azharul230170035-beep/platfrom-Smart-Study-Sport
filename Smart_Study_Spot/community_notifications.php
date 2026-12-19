<?php
require_once __DIR__ . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (empty($_SESSION['user']['id'])) {
    http_response_code(401);
    echo json_encode([
        'count' => 0,
        'error' => 'unauthorized'
    ]);
    exit;
}

$userId = (int) $_SESSION['user']['id'];
$role = $_SESSION['user']['role'] ?? '';

try {

    // ======================================
    // NOTIFIKASI ADMIN
    // ======================================

    if ($role === 'admin') {

        // Pengajuan lokasi yang belum dibaca.
        $pendingStmt = $pdo->query("
            SELECT COUNT(*)
            FROM locations
            WHERE status = 'pending'
              AND admin_notification_read = 0
        ");

        $pendingCount = (int) $pendingStmt->fetchColumn();

        // Pemberitahuan penghapusan lokasi yang belum dibaca.
        $deletionStmt = $pdo->query("
            SELECT COUNT(*)
            FROM location_deletion_notifications
            WHERE is_read = 0
        ");

        $deletionCount = (int) $deletionStmt->fetchColumn();

        echo json_encode([
            'count' => $pendingCount + $deletionCount
        ]);

        exit;
    }

    // ======================================
    // NOTIFIKASI PESAN KOMUNITAS
    // ======================================

    $sql = "
        SELECT COUNT(*)
        FROM study_group_messages m
        JOIN study_groups g ON g.id = m.group_id
        LEFT JOIN study_group_message_reads r
            ON r.group_id = m.group_id
            AND r.user_id = ?
        WHERE m.user_id <> ?
          AND m.id > COALESCE(r.last_read_message_id, 0)
          AND (
                g.user_id = ?
                OR EXISTS (
                    SELECT 1
                    FROM study_group_members sm
                    WHERE sm.group_id = g.id
                      AND sm.user_id = ?
                )
          )
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $userId,
        $userId,
        $userId,
        $userId
    ]);

    $count = (int) $stmt->fetchColumn();

    // ======================================
    // NOTIFIKASI TAMBAHAN OWNER
    // ======================================

    if ($role === 'owner') {

        // Ulasan yang belum dibaca.
        $reviewStmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM review_notifications
            WHERE owner_id = ?
              AND is_read = 0
        ");

        $reviewStmt->execute([$userId]);

        $count += (int) $reviewStmt->fetchColumn();

        // Keputusan Admin yang belum dibaca.
        $locationStmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM location_notifications
            WHERE owner_id = ?
              AND is_read = 0
        ");

        $locationStmt->execute([$userId]);

        $count += (int) $locationStmt->fetchColumn();
    }

    echo json_encode([
        'count' => $count
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'count' => 0,
        'error' => 'notification_unavailable'
    ]);
}