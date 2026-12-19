<?php
require_once __DIR__ . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user']['id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user']['id'];
$role = $_SESSION['user']['role'] ?? '';
$pageTitle = 'Notifikasi';

$notifications = [];
$locationNotifications = [];
$reviewNotifications = [];
$deletionNotifications = [];

// ======================================
// ADMIN: TANDAI PENGAJUAN LOKASI DIBACA
// ======================================

if ($role === 'admin' && isset($_GET['read_application'])) {
    $notificationId = (int) $_GET['read_application'];

    $stmt = $pdo->prepare("
        UPDATE locations
        SET admin_notification_read = 1
        WHERE id = ?
          AND status = 'pending'
    ");
    $stmt->execute([$notificationId]);

    header('Location: notifications.php');
    exit;
}

// ======================================
// ADMIN: TANDAI PENGHAPUSAN LOKASI DIBACA
// ======================================

if ($role === 'admin' && isset($_GET['read_deletion'])) {
    $notificationId = (int) $_GET['read_deletion'];

    $stmt = $pdo->prepare("
        UPDATE location_deletion_notifications
        SET is_read = 1
        WHERE id = ?
    ");
    $stmt->execute([$notificationId]);

    header('Location: notifications.php');
    exit;
}

// ======================================
// OWNER: TANDAI KEPUTUSAN LOKASI DIBACA
// ======================================

if ($role === 'owner' && isset($_GET['read_location'])) {
    $notificationId = (int) $_GET['read_location'];

    $find = $pdo->prepare("
        SELECT id, location_id, status
        FROM location_notifications
        WHERE id = ?
          AND owner_id = ?
        LIMIT 1
    ");
    $find->execute([$notificationId, $userId]);

    $target = $find->fetch(PDO::FETCH_ASSOC);

    if ($target) {
        $update = $pdo->prepare("
            UPDATE location_notifications
            SET is_read = 1
            WHERE id = ?
              AND owner_id = ?
        ");
        $update->execute([$notificationId, $userId]);

        if ($target['status'] === 'approved') {
            header('Location: detail.php?id=' . (int) $target['location_id']);
        } else {
            header('Location: dashboard.php');
        }
        exit;
    }

    header('Location: notifications.php');
    exit;
}

// ======================================
// OWNER: TANDAI ULASAN DIBACA
// ======================================

if ($role === 'owner' && isset($_GET['read_review'])) {
    $notificationId = (int) $_GET['read_review'];

    $find = $pdo->prepare("
        SELECT rn.id, r.location_id
        FROM review_notifications rn
        JOIN reviews r ON r.id = rn.review_id
        WHERE rn.id = ?
          AND rn.owner_id = ?
        LIMIT 1
    ");
    $find->execute([$notificationId, $userId]);

    $reviewTarget = $find->fetch(PDO::FETCH_ASSOC);

    if ($reviewTarget) {
        $update = $pdo->prepare("
            UPDATE review_notifications
            SET is_read = 1
            WHERE id = ?
              AND owner_id = ?
        ");
        $update->execute([$notificationId, $userId]);

        header('Location: detail.php?id=' . (int) $reviewTarget['location_id']);
        exit;
    }

    header('Location: notifications.php');
    exit;
}

// ======================================
// AMBIL NOTIFIKASI ADMIN
// ======================================

if ($role === 'admin') {

    // Pengajuan lokasi yang belum dibaca.
    $stmt = $pdo->query("
        SELECT
            l.id,
            l.name,
            l.address,
            l.created_at,
            u.name AS owner_name
        FROM locations l
        JOIN users u ON u.id = l.owner_id
        WHERE l.status = 'pending'
          AND l.admin_notification_read = 0
        ORDER BY l.created_at DESC, l.id DESC
        LIMIT 100
    ");

    $locationNotifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Lokasi yang dihapus owner dan belum dibaca.
    $stmt = $pdo->query("
        SELECT
            n.id AS notification_id,
            n.created_at AS notification_date,
            l.id AS location_id,
            l.name AS location_name,
            l.address,
            u.name AS owner_name
        FROM location_deletion_notifications n
        JOIN locations l ON l.id = n.location_id
        JOIN users u ON u.id = n.owner_id
        WHERE n.is_read = 0
        ORDER BY n.created_at DESC, n.id DESC
        LIMIT 100
    ");

    $deletionNotifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

} else {

    // ======================================
    // NOTIFIKASI PESAN KOMUNITAS
    // ======================================

    $sql = "
        SELECT
            m.id AS message_id,
            m.group_id,
            m.message,
            m.created_at,
            u.name AS sender_name,
            g.title AS group_title
        FROM study_group_messages m
        JOIN study_groups g ON g.id = m.group_id
        JOIN users u ON u.id = m.user_id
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
        ORDER BY m.created_at DESC, m.id DESC
        LIMIT 100
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, $userId, $userId, $userId]);

    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ======================================
    // NOTIFIKASI KHUSUS OWNER
    // ======================================

    if ($role === 'owner') {

        // Keputusan Admin yang belum dibaca.
        $stmt = $pdo->prepare("
            SELECT
                ln.id AS notification_id,
                ln.location_id,
                ln.status,
                ln.is_read,
                ln.created_at AS notification_date,
                l.name AS location_name
            FROM location_notifications ln
            JOIN locations l ON l.id = ln.location_id
            WHERE ln.owner_id = ?
              AND ln.is_read = 0
            ORDER BY ln.created_at DESC, ln.id DESC
            LIMIT 100
        ");
        $stmt->execute([$userId]);

        $locationNotifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Ulasan yang belum dibaca.
        $sql = "
            SELECT
                rn.id AS notification_id,
                rn.is_read,
                rn.created_at AS notification_date,
                r.location_id,
                r.rating,
                r.comment,
                u.name AS student_name,
                l.name AS location_name
            FROM review_notifications rn
            JOIN reviews r ON r.id = rn.review_id
            JOIN locations l ON l.id = r.location_id
            JOIN users u ON u.id = r.user_id
            WHERE rn.owner_id = ?
              AND rn.is_read = 0
            ORDER BY rn.created_at DESC, rn.id DESC
            LIMIT 100
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);

        $reviewNotifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

require __DIR__ . '/includes/header.php';
?>

<style>
.notification-card {
    background: #fff;
    border: 1px solid #e8e9e2;
    border-radius: 16px;
    padding: 18px;
    margin-bottom: 12px;
    display: flex;
    gap: 15px;
    text-decoration: none;
    color: #34483b;
    transition: .2s;
}

.notification-card:hover {
    background: #f5f8f2;
    border-color: #b7c9b5;
    transform: translateY(-2px);
}

.notification-card.unread {
    border-left: 4px solid #638b68;
    background: #fbfdf9;
}

.notification-icon {
    width: 45px;
    height: 45px;
    min-width: 45px;
    border-radius: 50%;
    background: #e8f0e5;
    color: #52745a;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.notification-icon.review {
    background: #fff3dc;
    color: #c18b2d;
}

.notification-icon.rejected,
.notification-icon.deleted {
    background: #fbe8e5;
    color: #a34d43;
}

.notification-message {
    color: #718075;
    font-size: 14px;
    margin-top: 5px;
    overflow-wrap: anywhere;
}

.notification-time {
    color: #9a9f99;
    font-size: 12px;
    margin-top: 7px;
}

.notification-empty {
    background: #fff;
    border: 1px dashed #cbd5c8;
    border-radius: 16px;
    padding: 45px 20px;
    text-align: center;
    color: #829084;
}

.notification-section {
    color: #52745a;
    font-weight: 700;
    margin: 25px 0 12px;
}
</style>

<div class="container">

    <div class="mb-4">
        <h3 class="fw-bold" style="color:#34483b;">
            <i class="bi bi-bell me-2"></i>Notifikasi
        </h3>

        <p class="text-muted mb-0">
            <?php if ($role === 'admin'): ?>
                Informasi pengajuan lokasi dan pemberitahuan lokasi yang dihapus owner.
            <?php elseif ($role === 'owner'): ?>
                Informasi persetujuan lokasi, ulasan tempat, dan pesan komunitas.
            <?php else: ?>
                Pesan terbaru dari komunitas belajar yang kamu ikuti.
            <?php endif; ?>
        </p>
    </div>

    <?php if ($role === 'admin'): ?>

        <?php
        $hasAdminNotifications =
            !empty($locationNotifications) ||
            !empty($deletionNotifications);
        ?>

        <?php if (!$hasAdminNotifications): ?>

            <div class="notification-empty">
                <i class="bi bi-bell-slash fs-1 d-block mb-3"></i>
                <h5 class="fw-semibold">Tidak ada notifikasi baru</h5>
                <p class="mb-0">
                    Semua notifikasi sudah dibaca atau belum ada pemberitahuan baru.
                </p>
            </div>

        <?php else: ?>

            <?php if (!empty($locationNotifications)): ?>

                <h5 class="notification-section">
                    <i class="bi bi-geo-alt-fill me-2"></i>Pengajuan Lokasi Baru
                </h5>

                <?php foreach ($locationNotifications as $item): ?>

                    <a
                        href="notifications.php?read_application=<?= (int) $item['id'] ?>"
                        class="notification-card unread"
                    >
                        <div class="notification-icon">
                            <i class="bi bi-geo-alt-fill"></i>
                        </div>

                        <div class="flex-grow-1">
                            <strong>Pengajuan lokasi baru</strong>

                            <div class="fw-semibold mt-1">
                                <?= htmlspecialchars($item['name']) ?>
                            </div>

                            <div class="notification-message">
                                Diajukan oleh:
                                <?= htmlspecialchars($item['owner_name']) ?>
                            </div>

                            <div class="notification-message">
                                <?= htmlspecialchars($item['address']) ?>
                            </div>

                            <div class="notification-time">
                                <i class="bi bi-clock me-1"></i>
                                <?= date('d M Y, H:i', strtotime($item['created_at'])) ?>
                            </div>

                            <div class="small fw-semibold mt-2" style="color:#52745a;">
                                Tandai dibaca <i class="bi bi-arrow-right"></i>
                            </div>
                        </div>
                    </a>

                <?php endforeach; ?>

            <?php endif; ?>

            <?php if (!empty($deletionNotifications)): ?>

                <h5 class="notification-section">
                    <i class="bi bi-trash3-fill me-2"></i>Lokasi Dihapus oleh Owner
                </h5>

                <?php foreach ($deletionNotifications as $item): ?>

                    <a
                        href="notifications.php?read_deletion=<?= (int) $item['notification_id'] ?>"
                        class="notification-card unread"
                    >
                        <div class="notification-icon deleted">
                            <i class="bi bi-trash3-fill"></i>
                        </div>

                        <div class="flex-grow-1">
                            <strong>Owner menghapus lokasi</strong>

                            <div class="fw-semibold mt-1">
                                <?= htmlspecialchars($item['location_name']) ?>
                            </div>

                            <div class="notification-message">
                                Dihapus oleh:
                                <?= htmlspecialchars($item['owner_name']) ?>
                            </div>

                            <div class="notification-message">
                                <?= htmlspecialchars($item['address']) ?>
                            </div>

                            <div class="notification-time">
                                <i class="bi bi-clock me-1"></i>
                                <?= date('d M Y, H:i', strtotime($item['notification_date'])) ?>
                            </div>

                            <div class="small fw-semibold mt-2" style="color:#a34d43;">
                                Tandai dibaca <i class="bi bi-arrow-right"></i>
                            </div>
                        </div>
                    </a>

                <?php endforeach; ?>

            <?php endif; ?>

        <?php endif; ?>

    <?php else: ?>

        <?php
        $hasNotifications =
            !empty($notifications) ||
            !empty($reviewNotifications) ||
            !empty($locationNotifications);
        ?>

        <?php if (!$hasNotifications): ?>

            <div class="notification-empty">
                <i class="bi bi-bell-slash fs-1 d-block mb-3"></i>
                <h5 class="fw-semibold">Belum ada notifikasi baru</h5>
                <p class="mb-0">
                    Semua notifikasi sudah dibaca atau belum ada pemberitahuan baru.
                </p>
            </div>

        <?php else: ?>

            <?php if ($role === 'owner' && !empty($locationNotifications)): ?>

                <h5 class="notification-section">
                    <i class="bi bi-geo-alt-fill me-2"></i>Status Pengajuan Lokasi
                </h5>

                <?php foreach ($locationNotifications as $item): ?>

                    <?php
                    $approved = $item['status'] === 'approved';
                    $statusText = $approved ? 'Disetujui' : 'Ditolak';
                    $statusColor = $approved
                        ? 'background:#e8f0e5;color:#52745a;'
                        : 'background:#fbe8e5;color:#a34d43;';
                    ?>

                    <a
                        href="notifications.php?read_location=<?= (int) $item['notification_id'] ?>"
                        class="notification-card unread"
                    >
                        <div class="notification-icon <?= !$approved ? 'rejected' : '' ?>">
                            <i class="bi <?= $approved ? 'bi-check-circle-fill' : 'bi-x-circle-fill' ?>"></i>
                        </div>

                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between flex-wrap gap-2">
                                <strong>
                                    <?= $approved
                                        ? 'Lokasi berhasil disetujui!'
                                        : 'Pengajuan lokasi ditolak' ?>
                                </strong>

                                <span class="badge rounded-pill" style="<?= $statusColor ?>">
                                    <?= $statusText ?>
                                </span>
                            </div>

                            <div class="fw-semibold mt-1">
                                <?= htmlspecialchars($item['location_name']) ?>
                            </div>

                            <div class="notification-message">
                                <?php if ($approved): ?>
                                    Lokasi kamu sudah disetujui Admin dan dapat ditampilkan kepada pengguna.
                                <?php else: ?>
                                    Pengajuan lokasi kamu belum disetujui. Silakan periksa kembali informasi lokasi melalui dashboard.
                                <?php endif; ?>
                            </div>

                            <div class="notification-time">
                                <i class="bi bi-clock me-1"></i>
                                <?= date('d M Y, H:i', strtotime($item['notification_date'])) ?>
                            </div>

                            <div class="small fw-semibold mt-2" style="color:#52745a;">
                                Buka informasi <i class="bi bi-arrow-right"></i>
                            </div>
                        </div>
                    </a>

                <?php endforeach; ?>

            <?php endif; ?>

            <?php if ($role === 'owner' && !empty($reviewNotifications)): ?>

                <h5 class="notification-section">
                    <i class="bi bi-star-fill me-2"></i>Ulasan dan Rating
                </h5>

                <?php foreach ($reviewNotifications as $review): ?>

                    <a
                        href="notifications.php?read_review=<?= (int) $review['notification_id'] ?>"
                        class="notification-card unread"
                    >
                        <div class="notification-icon review">
                            <i class="bi bi-star-fill"></i>
                        </div>

                        <div class="flex-grow-1">
                            <strong>Ulasan baru diterima!</strong>

                            <div class="fw-semibold mt-1">
                                <?= htmlspecialchars($review['student_name']) ?>
                                memberikan ulasan.
                            </div>

                            <div class="notification-message">
                                Tempat:
                                <?= htmlspecialchars($review['location_name']) ?>
                            </div>

                            <div class="mt-2" style="color:#d49b32;">
                                <?= str_repeat('★', max(0, min(5, (int) $review['rating']))) ?>
                                <span class="text-muted small">
                                    (<?= (int) $review['rating'] ?>/5)
                                </span>
                            </div>

                            <div class="notification-message">
                                <?= htmlspecialchars(
                                    mb_strimwidth((string) $review['comment'], 0, 150, '...')
                                ) ?>
                            </div>

                            <div class="notification-time">
                                <i class="bi bi-clock me-1"></i>
                                <?= date('d M Y, H:i', strtotime($review['notification_date'])) ?>
                            </div>

                            <div class="small fw-semibold mt-2" style="color:#52745a;">
                                Baca ulasan <i class="bi bi-arrow-right"></i>
                            </div>
                        </div>
                    </a>

                <?php endforeach; ?>

            <?php endif; ?>

            <?php if (!empty($notifications)): ?>

                <h5 class="notification-section">
                    <i class="bi bi-chat-dots me-2"></i>Pesan Komunitas
                </h5>

                <?php foreach ($notifications as $notification): ?>

                    <a
                        href="community_chat.php?id=<?= (int) $notification['group_id'] ?>"
                        class="notification-card unread"
                    >
                        <div class="notification-icon">
                            <i class="bi bi-chat-dots"></i>
                        </div>

                        <div class="flex-grow-1">
                            <strong>
                                <?= htmlspecialchars($notification['sender_name']) ?>
                            </strong>

                            <div class="fw-semibold mt-1">
                                <?= htmlspecialchars($notification['group_title']) ?>
                            </div>

                            <div class="notification-message">
                                <?= htmlspecialchars(
                                    mb_strimwidth(
                                        $notification['message'],
                                        0,
                                        120,
                                        '...'
                                    )
                                ) ?>
                            </div>

                            <div class="notification-time">
                                <i class="bi bi-clock me-1"></i>
                                <?= date(
                                    'd M Y, H:i',
                                    strtotime($notification['created_at'])
                                ) ?>
                            </div>

                            <div class="small fw-semibold mt-2" style="color:#52745a;">
                                Buka pesan <i class="bi bi-arrow-right"></i>
                            </div>
                        </div>
                    </a>

                <?php endforeach; ?>

            <?php endif; ?>

        <?php endif; ?>

    <?php endif; ?>

    <div class="mt-4">
        <?php if ($role === 'admin'): ?>
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>
                Kembali ke Dashboard
            </a>
        <?php else: ?>
            <a href="community.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>
                Kembali ke Komunitas
            </a>
        <?php endif; ?>
    </div>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>