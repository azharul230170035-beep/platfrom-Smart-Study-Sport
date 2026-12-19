
<?php
require 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    empty($_SESSION['user']) ||
    !in_array($_SESSION['user']['role'], ['owner', 'admin'], true)
) {
    header('Location: login.php');
    exit;
}

$u = $_SESSION['user'];
$isAdmin = $u['role'] === 'admin';
$pageTitle = 'Dashboard';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function goDashboard()
{
    header('Location: dashboard.php');
    exit;
}

function saveLocationPhoto($file)
{
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload foto gagal.');
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Ukuran foto maksimal 5 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Foto harus berformat JPG, PNG, atau WEBP.');
    }

    $uploadDir = __DIR__ . '/uploads/';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        throw new RuntimeException('Foto gagal disimpan.');
    }

    return $filename;
}

function deleteUnusedLocationPhoto(PDO $pdo, ?string $filename): void
{
    if (!$filename || basename($filename) !== $filename) {
        return;
    }

    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM locations WHERE photo = ?");
        $stmt->execute([$filename]);

        if ((int)$stmt->fetchColumn() > 0) {
            return;
        }

        $filePath = __DIR__ . '/uploads/' . $filename;

        if (is_file($filePath)) {
            @unlink($filePath);
        }
    } catch (Throwable $e) {
        // Kegagalan menghapus foto tidak membatalkan data lokasi.
    }
}

function validateCoordinates($latitude, $longitude)
{
    if ($latitude === '' && $longitude === '') {
        return [null, null];
    }

    if ($latitude === '' || $longitude === '') {
        throw new RuntimeException('Latitude dan longitude harus diisi bersamaan.');
    }

    if (!is_numeric($latitude) || !is_numeric($longitude)) {
        throw new RuntimeException('Koordinat harus berupa angka.');
    }

    $lat = (float)$latitude;
    $lng = (float)$longitude;

    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        throw new RuntimeException('Koordinat tidak valid.');
    }

    return [$lat, $lng];
}

function validateOperatingHours($opening, $closing, $is24Hours)
{
    if ($is24Hours) {
        return ['00:00:00', '00:00:00', 1];
    }

    foreach ([$opening, $closing] as $time) {
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)) {
            throw new RuntimeException(
                'Jam operasional harus menggunakan format 24 jam, contoh 08:00 atau 22:00.'
            );
        }
    }

    return [$opening . ':00', $closing . ':00', 0];
}

function saveLocationFacilities(PDO $pdo, int $locationId, array $facilityIds): void
{
    $facilityIds = array_values(array_unique(array_filter(
        array_map('intval', $facilityIds),
        fn($id) => $id > 0
    )));

    $delete = $pdo->prepare(
        "DELETE FROM location_facilities WHERE location_id = ?"
    );
    $delete->execute([$locationId]);

    if (!$facilityIds) {
        return;
    }

    $check = $pdo->prepare("SELECT id FROM facilities WHERE id = ?");
    $insert = $pdo->prepare("
        INSERT INTO location_facilities (location_id, facility_id)
        VALUES (?, ?)
    ");

    foreach ($facilityIds as $facilityId) {
        $check->execute([$facilityId]);

        if ($check->fetchColumn()) {
            $insert->execute([$locationId, $facilityId]);
        }
    }
}

// ======================================
// PROSES FORM
// ======================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $uploadedPhoto = null;

    try {
        if (
            empty($_POST['csrf_token']) ||
            !hash_equals($csrfToken, $_POST['csrf_token'])
        ) {
            throw new RuntimeException('Permintaan tidak valid. Silakan muat ulang halaman.');
        }

        $action = $_POST['action'] ?? '';

        // ======================================
        // TAMBAH LOKASI PEMILIK
        // ======================================

        if ($action === 'add_location' && !$isAdmin) {

            $name = trim($_POST['name'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $access = $_POST['access_type'] ?? 'Publik';
            $noise = $_POST['noise_level'] ?? 'Sedang';
            $purchase = trim($_POST['min_purchase'] ?? '');

            $is24Hours = isset($_POST['is_24_hours']) ? 1 : 0;

            [$opening, $closing, $is24Hours] = validateOperatingHours(
                $_POST['opening_time'] ?? '08:00',
                $_POST['closing_time'] ?? '22:00',
                $is24Hours
            );

            $selectedFacilities = $_POST['facilities'] ?? [];

            if (!is_array($selectedFacilities)) {
                $selectedFacilities = [];
            }

            if ($name === '' || $address === '') {
                throw new RuntimeException('Nama tempat dan alamat wajib diisi.');
            }

            if (!in_array($access, ['Publik', 'Semi-publik'], true)) {
                throw new RuntimeException('Jenis akses tidak valid.');
            }

            if (!in_array($noise, ['Tenang', 'Sedang', 'Ramai'], true)) {
                throw new RuntimeException('Tingkat kebisingan tidak valid.');
            }

            [$latitude, $longitude] = validateCoordinates(
                trim($_POST['latitude'] ?? ''),
                trim($_POST['longitude'] ?? '')
            );

            $uploadedPhoto = saveLocationPhoto($_FILES['photo'] ?? null);

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO locations (
                    owner_id, name, address, description,
                    access_type, noise_level,
                    opening_time, closing_time, is_24_hours,
                    min_purchase, latitude, longitude, photo, status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
            ");

            $stmt->execute([
                $u['id'],
                $name,
                $address,
                $description,
                $access,
                $noise,
                $opening,
                $closing,
                $is24Hours,
                $purchase !== '' ? $purchase : null,
                $latitude,
                $longitude,
                $uploadedPhoto
            ]);

            $newLocationId = (int)$pdo->lastInsertId();

            saveLocationFacilities(
                $pdo,
                $newLocationId,
                $selectedFacilities
            );

            $pdo->commit();

            $uploadedPhoto = null;

            $_SESSION['flash'] = 'Lokasi berhasil dikirim dan menunggu verifikasi Admin.';
            goDashboard();
        }

        // ======================================
        // EDIT LOKASI PEMILIK
        // ======================================

        if ($action === 'edit_location' && !$isAdmin) {

            $id = (int)($_POST['id'] ?? 0);

            $stmt = $pdo->prepare("
                SELECT *
                FROM locations
                WHERE id = ? AND owner_id = ?
            ");

            $stmt->execute([$id, $u['id']]);
            $oldLocation = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$oldLocation) {
                throw new RuntimeException('Lokasi tidak ditemukan atau bukan milik Anda.');
            }

            if ($oldLocation['status'] === 'deleted') {
                throw new RuntimeException('Lokasi yang sudah dihapus tidak dapat diedit.');
            }

            $name = trim($_POST['name'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $access = $_POST['access_type'] ?? 'Publik';
            $noise = $_POST['noise_level'] ?? 'Sedang';
            $purchase = trim($_POST['min_purchase'] ?? '');

            $is24Hours = isset($_POST['is_24_hours']) ? 1 : 0;

            [$opening, $closing, $is24Hours] = validateOperatingHours(
                $_POST['opening_time'] ?? '08:00',
                $_POST['closing_time'] ?? '22:00',
                $is24Hours
            );

            $selectedFacilities = $_POST['facilities'] ?? [];

            if (!is_array($selectedFacilities)) {
                $selectedFacilities = [];
            }

            if ($name === '' || $address === '') {
                throw new RuntimeException('Nama tempat dan alamat wajib diisi.');
            }

            if (!in_array($access, ['Publik', 'Semi-publik'], true)) {
                throw new RuntimeException('Jenis akses tidak valid.');
            }

            if (!in_array($noise, ['Tenang', 'Sedang', 'Ramai'], true)) {
                throw new RuntimeException('Tingkat kebisingan tidak valid.');
            }

            [$latitude, $longitude] = validateCoordinates(
                trim($_POST['latitude'] ?? ''),
                trim($_POST['longitude'] ?? '')
            );

            $uploadedPhoto = saveLocationPhoto($_FILES['photo'] ?? null);

            $oldPhoto = $oldLocation['photo'] ?? null;
            $photo = $uploadedPhoto ?: $oldPhoto;

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                UPDATE locations
                SET name = ?,
                    address = ?,
                    description = ?,
                    access_type = ?,
                    noise_level = ?,
                    opening_time = ?,
                    closing_time = ?,
                    is_24_hours = ?,
                    min_purchase = ?,
                    latitude = ?,
                    longitude = ?,
                    photo = ?
                WHERE id = ? AND owner_id = ? AND status <> 'deleted'
            ");

            $stmt->execute([
                $name,
                $address,
                $description,
                $access,
                $noise,
                $opening,
                $closing,
                $is24Hours,
                $purchase !== '' ? $purchase : null,
                $latitude,
                $longitude,
                $photo,
                $id,
                $u['id']
            ]);

            saveLocationFacilities(
                $pdo,
                $id,
                $selectedFacilities
            );

            $pdo->commit();

            $newPhotoForCleanup = $uploadedPhoto;
            $uploadedPhoto = null;

            if (
                $newPhotoForCleanup &&
                $oldPhoto &&
                $oldPhoto !== $newPhotoForCleanup
            ) {
                deleteUnusedLocationPhoto($pdo, $oldPhoto);
            }

            $_SESSION['flash'] = 'Perubahan informasi lokasi berhasil disimpan.';
            goDashboard();
        }

        // ======================================
        // HAPUS LOKASI PEMILIK
        // ======================================

        if ($action === 'delete_location' && !$isAdmin) {

            $id = (int)($_POST['id'] ?? 0);

            if ($id <= 0) {
                throw new RuntimeException('Lokasi tidak valid.');
            }

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT id, owner_id, name, status
                FROM locations
                WHERE id = ? AND owner_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$id, $u['id']]);
            $location = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$location) {
                throw new RuntimeException('Lokasi tidak ditemukan atau bukan milik Anda.');
            }

            if ($location['status'] === 'deleted') {
                throw new RuntimeException('Lokasi tersebut sudah pernah dihapus.');
            }

            // Soft delete: data lokasi tetap tersimpan.
            $update = $pdo->prepare("
                UPDATE locations
                SET status = 'deleted'
                WHERE id = ? AND owner_id = ?
            ");

            $update->execute([$id, $u['id']]);

            // Catat notifikasi untuk Admin.
            $notification = $pdo->prepare("
                INSERT INTO location_deletion_notifications
                    (owner_id, location_id)
                VALUES (?, ?)
            ");

            $notification->execute([
                (int)$u['id'],
                $id
            ]);

            $pdo->commit();

            $_SESSION['flash'] = 'Lokasi berhasil dihapus. Admin akan menerima notifikasi penghapusan.';
            goDashboard();
        }

        // ======================================
        // SETUJUI / TOLAK PENGAJUAN ADMIN
        // ======================================

        if ($action === 'update_status' && $isAdmin) {

            $id = (int)($_POST['id'] ?? 0);
            $status = $_POST['status'] ?? '';

            if (!in_array($status, ['approved', 'rejected'], true)) {
                throw new RuntimeException('Status pengajuan tidak valid.');
            }

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT owner_id
                FROM locations
                WHERE id = ? AND status = 'pending'
                FOR UPDATE
            ");

            $stmt->execute([$id]);
            $location = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$location) {
                $pdo->rollBack();

                $_SESSION['flash'] = 'Pengajuan tidak ditemukan atau sudah diproses.';
                goDashboard();
            }

            $update = $pdo->prepare("
                UPDATE locations
                SET status = ?
                WHERE id = ? AND status = 'pending'
            ");

            $update->execute([$status, $id]);

            if ($update->rowCount() > 0) {
                $notification = $pdo->prepare("
                    INSERT INTO location_notifications
                        (owner_id, location_id, status)
                    VALUES (?, ?, ?)
                ");

                $notification->execute([
                    (int)$location['owner_id'],
                    $id,
                    $status
                ]);
            }

            $pdo->commit();

            $_SESSION['flash'] = $status === 'approved'
                ? 'Pengajuan lokasi berhasil disetujui.'
                : 'Pengajuan lokasi telah ditolak.';

            goDashboard();
        }

        throw new RuntimeException('Aksi tidak dikenali.');

    } catch (Throwable $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if (
            $uploadedPhoto &&
            is_file(__DIR__ . '/uploads/' . $uploadedPhoto)
        ) {
            unlink(__DIR__ . '/uploads/' . $uploadedPhoto);
        }

        $_SESSION['dashboard_error'] = $ex instanceof PDOException
            ? 'Data gagal disimpan. Silakan periksa kembali.'
            : $ex->getMessage();

        goDashboard();
    }
}

// ======================================
// AMBIL DATA DASHBOARD
// ======================================

$editLocation = null;

if (!$isAdmin && isset($_GET['edit'])) {

    $editId = (int)$_GET['edit'];

    $stmt = $pdo->prepare("
        SELECT *
        FROM locations
        WHERE id = ? AND owner_id = ?
    ");

    $stmt->execute([$editId, $u['id']]);
    $editLocation = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$editLocation) {
        $_SESSION['dashboard_error'] = 'Lokasi tidak ditemukan atau bukan milik Anda.';
        goDashboard();
    }

    if ($editLocation['status'] === 'deleted') {
        $_SESSION['dashboard_error'] = 'Lokasi yang sudah dihapus tidak dapat diedit.';
        goDashboard();
    }
}

$facilityStmt = $pdo->query("
    SELECT id, name
    FROM facilities
    ORDER BY name
");

$availableFacilities = $facilityStmt->fetchAll(PDO::FETCH_ASSOC);

$selectedFacilityIds = [];

if (!$isAdmin && $editLocation) {

    $selectedStmt = $pdo->prepare("
        SELECT facility_id
        FROM location_facilities
        WHERE location_id = ?
    ");

    $selectedStmt->execute([(int)$editLocation['id']]);

    $selectedFacilityIds = array_map(
        'intval',
        $selectedStmt->fetchAll(PDO::FETCH_COLUMN)
    );
}

if ($isAdmin) {

    $stmt = $pdo->query("
        SELECT l.*, u.name AS owner_name
        FROM locations l
        JOIN users u ON u.id = l.owner_id
        ORDER BY
            CASE WHEN l.status = 'pending' THEN 0 ELSE 1 END,
            l.created_at DESC
    ");

    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $pendingCount = 0;
    $approvedCount = 0;
    $rejectedCount = 0;

    foreach ($locations as $location) {
        if ($location['status'] === 'pending') $pendingCount++;
        if ($location['status'] === 'approved') $approvedCount++;
        if ($location['status'] === 'rejected') $rejectedCount++;
    }

    $reviewCount = (int)$pdo->query("
        SELECT COUNT(*) FROM reviews
    ")->fetchColumn();

    $stmt = $pdo->query("
        SELECT r.*, u.name AS user_name,
               l.name AS location_name
        FROM reviews r
        JOIN users u ON u.id = r.user_id
        JOIN locations l ON l.id = r.location_id
        ORDER BY r.created_at DESC
        LIMIT 10
    ");

    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

} else {

    // Hanya tampilkan lokasi yang belum dihapus.
    $stmt = $pdo->prepare("
        SELECT *
        FROM locations
        WHERE owner_id = ?
          AND status <> 'deleted'
        ORDER BY created_at DESC
    ");

    $stmt->execute([$u['id']]);
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $pendingCount = 0;
    $approvedCount = 0;
    $rejectedCount = 0;

    foreach ($locations as $location) {
        if ($location['status'] === 'pending') $pendingCount++;
        if ($location['status'] === 'approved') $approvedCount++;
        if ($location['status'] === 'rejected') $rejectedCount++;
    }
}

require 'includes/header.php';
?>

<style>
.dashboard-page {
    color: #354b3b;
}

.dashboard-heading {
    margin-bottom: 25px;
}

.dashboard-heading h1 {
    font-size: 28px;
    font-weight: 800;
    color: #294b37;
    margin-bottom: 6px;
}

.dashboard-heading p {
    color: #849083;
    margin: 0;
}

.dashboard-card {
    background: #fffef9;
    border: 1px solid #e7eadf;
    border-radius: 18px;
    padding: 22px;
    box-shadow: 0 5px 20px rgba(36,65,44,.04);
    margin-bottom: 22px;
}

.dashboard-card h4 {
    color: #294b37;
    font-weight: 750;
    font-size: 18px;
    margin-bottom: 18px;
}

.stat-card {
    background: #fffef9;
    border: 1px solid #e7eadf;
    border-radius: 16px;
    padding: 19px;
    height: 100%;
}

.stat-label {
    font-size: 13px;
    color: #849083;
    margin-bottom: 7px;
}

.stat-number {
    font-size: 28px;
    font-weight: 800;
    color: #294b37;
}

.stat-icon {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #edf2e9;
    color: #587b59;
    font-size: 19px;
}

.form-label {
    color: #435746;
    font-size: 13px;
    font-weight: 650;
}

.form-control, .form-select {
    border-color: #e1e7dc;
    border-radius: 10px;
    padding: 10px 12px;
    font-size: 14px;
}

.form-control:focus, .form-select:focus {
    border-color: #8ca68a;
    box-shadow: 0 0 0 3px rgba(88,123,89,.10);
}

.form-control:disabled {
    background: #f0f2ec;
    color: #929b8e;
    cursor: not-allowed;
}

.location-item {
    border: 1px solid #e8ebdf;
    border-radius: 14px;
    padding: 16px;
    margin-bottom: 12px;
    background: #fff;
}

.location-item:last-child {
    margin-bottom: 0;
}

.location-name {
    color: #294b37;
    font-weight: 750;
    font-size: 15px;
}

.location-address {
    color: #879185;
    font-size: 12px;
    margin-top: 4px;
}

.status-pill {
    display: inline-block;
    border-radius: 30px;
    padding: 5px 11px;
    font-size: 11px;
    font-weight: 700;
}

.status-pending {
    background: #fff3d8;
    color: #9a6b19;
}

.status-approved {
    background: #e6f2e5;
    color: #477348;
}

.status-rejected {
    background: #fbe8e5;
    color: #a34d43;
}

.btn-green {
    background: #587b59;
    color: #fff;
    border: 1px solid #587b59;
}

.btn-green:hover {
    background: #294b37;
    color: #fff;
    border-color: #294b37;
}

.btn-outline-green {
    border: 1px solid #587b59;
    color: #587b59;
    background: transparent;
}

.btn-outline-green:hover {
    background: #587b59;
    color: white;
}

.btn-delete-location {
    border: 1px solid #d98b82;
    color: #b45349;
    background: #fff;
}

.btn-delete-location:hover {
    background: #b45349;
    border-color: #b45349;
    color: #fff;
}

.map-preview {
    width: 100%;
    height: 280px;
    border: 0;
    border-radius: 13px;
    background: #edf2e9;
}

.review-item {
    padding: 15px 0;
    border-bottom: 1px solid #edf0e8;
}

.review-item:last-child {
    border-bottom: 0;
}

.review-user {
    font-size: 14px;
    font-weight: 750;
    color: #294b37;
}

.review-meta {
    color: #929b8e;
    font-size: 12px;
}

.review-comment {
    color: #59675a;
    font-size: 13px;
    margin-top: 7px;
    white-space: pre-line;
}

.photo-preview {
    max-width: 180px;
    max-height: 120px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid #e5e9df;
}

.admin-location-photo {
    width: 100%;
    height: 180px;
    object-fit: cover;
    border-radius: 12px;
    border: 1px solid #e5e9df;
}

.empty-state {
    text-align: center;
    color: #929b8e;
    padding: 30px 12px;
    font-size: 14px;
}

.operating-hours-option {
    background: #f8faf5;
    border: 1px solid #e1e7dc !important;
    border-radius: 12px;
}

@media(max-width:576px) {
    .dashboard-heading h1 {
        font-size: 23px;
    }

    .dashboard-card {
        padding: 17px;
    }
}
</style>

<div class="dashboard-page">

    <div class="dashboard-heading">
        <h1>
            <?= $isAdmin ? 'Dashboard Admin' : 'Dashboard Pemilik' ?>
        </h1>

        <p>
            <?= $isAdmin
                ? 'Kelola pengajuan dan pantau aktivitas Smart Study Spot.'
                : 'Kelola informasi tempat belajar yang kamu daftarkan.' ?>
        </p>
    </div>

    <?php if (!empty($_SESSION['flash'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= e($_SESSION['flash']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['dashboard_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= e($_SESSION['dashboard_error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['dashboard_error']); ?>
    <?php endif; ?>

    <!-- RINGKASAN -->
    <div class="row g-3 mb-4">

        <?php if ($isAdmin): ?>

            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-label">Lokasi Menunggu</div>
                    <div class="stat-number"><?= $pendingCount ?></div>
                    <div class="stat-icon mt-2">◷</div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-label">Lokasi Disetujui</div>
                    <div class="stat-number"><?= $approvedCount ?></div>
                    <div class="stat-icon mt-2">✓</div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-label">Total Ulasan</div>
                    <div class="stat-number"><?= $reviewCount ?></div>
                    <div class="stat-icon mt-2">★</div>
                </div>
            </div>

        <?php else: ?>

            <div class="col-6 col-lg-4">
                <div class="stat-card">
                    <div class="stat-label">Menunggu Persetujuan</div>
                    <div class="stat-number"><?= $pendingCount ?></div>
                </div>
            </div>

            <div class="col-6 col-lg-4">
                <div class="stat-card">
                    <div class="stat-label">Disetujui</div>
                    <div class="stat-number"><?= $approvedCount ?></div>
                </div>
            </div>

            <div class="col-6 col-lg-4">
                <div class="stat-card">
                    <div class="stat-label">Ditolak</div>
                    <div class="stat-number"><?= $rejectedCount ?></div>
                </div>
            </div>

        <?php endif; ?>

    </div>

    <?php if (!$isAdmin): ?>

        <!-- FORM PEMILIK -->
        <div class="dashboard-card" id="form-lokasi">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h4>
                    <?= $editLocation ? 'Edit informasi lokasi' : 'Daftarkan lokasi baru' ?>
                </h4>

                <?php if ($editLocation): ?>
                    <a href="dashboard.php" class="btn btn-sm btn-outline-green">
                        Batal edit
                    </a>
                <?php endif; ?>
            </div>

            <form method="post" enctype="multipart/form-data" class="row g-3">

                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <input
                    type="hidden"
                    name="action"
                    value="<?= $editLocation ? 'edit_location' : 'add_location' ?>"
                >

                <?php if ($editLocation): ?>
                    <input type="hidden" name="id" value="<?= (int)$editLocation['id'] ?>">
                <?php endif; ?>

                <div class="col-md-6">
                    <label class="form-label">Nama tempat *</label>
                    <input
                        class="form-control"
                        name="name"
                        required
                        maxlength="150"
                        value="<?= e($editLocation['name'] ?? '') ?>"
                        placeholder="Contoh: Kafe atau perpustakaan"
                    >
                </div>

                <div class="col-md-6">
                    <label class="form-label">Alamat lengkap *</label>
                    <input
                        class="form-control"
                        name="address"
                        required
                        value="<?= e($editLocation['address'] ?? '') ?>"
                        placeholder="Masukkan alamat tempat"
                    >
                </div>

                <div class="col-12">
                    <label class="form-label">Deskripsi tempat</label>
                    <textarea
                        class="form-control"
                        name="description"
                        rows="3"
                        placeholder="Ceritakan fasilitas dan suasana tempat"
                    ><?= e($editLocation['description'] ?? '') ?></textarea>
                </div>

                <div class="col-12">
                    <label class="form-label d-block">Fasilitas tempat</label>

                    <?php if ($availableFacilities): ?>
                        <div class="row g-2">
                            <?php foreach ($availableFacilities as $facility): ?>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-check border rounded-3 p-2 ps-5 h-100">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            name="facilities[]"
                                            value="<?= (int)$facility['id'] ?>"
                                            <?= in_array(
                                                (int)$facility['id'],
                                                $selectedFacilityIds,
                                                true
                                            ) ? 'checked' : '' ?>
                                        >
                                        <span class="form-check-label">
                                            <?= e($facility['name']) ?>
                                        </span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning mb-0">
                            Belum ada data fasilitas di tabel facilities.
                            Tambahkan pilihan fasilitas melalui database terlebih dahulu.
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Jenis akses</label>
                    <select class="form-select" name="access_type">
                        <option
                            value="Publik"
                            <?= ($editLocation['access_type'] ?? 'Publik') === 'Publik' ? 'selected' : '' ?>
                        >
                            Publik
                        </option>
                        <option
                            value="Semi-publik"
                            <?= ($editLocation['access_type'] ?? '') === 'Semi-publik' ? 'selected' : '' ?>
                        >
                            Semi-publik
                        </option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Suasana</label>
                    <select class="form-select" name="noise_level">
                        <?php foreach (['Tenang', 'Sedang', 'Ramai'] as $noise): ?>
                            <option
                                value="<?= e($noise) ?>"
                                <?= ($editLocation['noise_level'] ?? 'Sedang') === $noise ? 'selected' : '' ?>
                            >
                                <?= e($noise) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php
                $is24HoursChecked = !empty($editLocation['is_24_hours']);

                $openingValue = isset($editLocation['opening_time'])
                    ? substr($editLocation['opening_time'], 0, 5)
                    : '08:00';

                $closingValue = isset($editLocation['closing_time'])
                    ? substr($editLocation['closing_time'], 0, 5)
                    : '22:00';
                ?>

                <div class="col-md-3">
                    <label class="form-label">Jam buka</label>
                    <input
                        class="form-control"
                        type="text"
                        name="opening_time"
                        id="opening_time"
                        value="<?= e($openingValue) ?>"
                        placeholder="08:00"
                        inputmode="numeric"
                        pattern="([01][0-9]|2[0-3]):[0-5][0-9]"
                        maxlength="5"
                        title="Gunakan format 24 jam, contoh 08:00"
                        required
                        <?= $is24HoursChecked ? 'disabled' : '' ?>
                    >
                </div>

                <div class="col-md-3">
                    <label class="form-label">Jam tutup</label>
                    <input
                        class="form-control"
                        type="text"
                        name="closing_time"
                        id="closing_time"
                        value="<?= e($closingValue) ?>"
                        placeholder="22:00"
                        inputmode="numeric"
                        pattern="([01][0-9]|2[0-3]):[0-5][0-9]"
                        maxlength="5"
                        title="Gunakan format 24 jam, contoh 22:00"
                        required
                        <?= $is24HoursChecked ? 'disabled' : '' ?>
                    >
                </div>

                <div class="col-12">
                    <div class="operating-hours-option p-3">
                        <div class="form-check">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="is_24_hours"
                                id="is_24_hours"
                                value="1"
                                <?= $is24HoursChecked ? 'checked' : '' ?>
                            >
                            <label class="form-check-label fw-semibold" for="is_24_hours">
                                Buka 24 Jam
                            </label>
                        </div>

                        <div class="small text-muted mt-1">
                            Centang jika tempat beroperasi sepanjang hari.
                            Kolom jam buka dan tutup akan dinonaktifkan.
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Minimum pembelian</label>
                    <input
                        class="form-control"
                        name="min_purchase"
                        value="<?= e($editLocation['min_purchase'] ?? '') ?>"
                        placeholder="Contoh: Rp15.000"
                    >
                </div>

                <div class="col-md-6">
                    <label class="form-label">Latitude</label>
                    <input
                        class="form-control"
                        type="number"
                        step="any"
                        name="latitude"
                        value="<?= e($editLocation['latitude'] ?? '') ?>"
                        placeholder="Contoh: 5.2049093"
                    >
                </div>

                <div class="col-md-6">
                    <label class="form-label">Longitude</label>
                    <input
                        class="form-control"
                        type="number"
                        step="any"
                        name="longitude"
                        value="<?= e($editLocation['longitude'] ?? '') ?>"
                        placeholder="Contoh: 97.0615446"
                    >
                </div>

                <div class="col-12">
                    <label class="form-label">Foto tempat</label>

                    <?php if (!empty($editLocation['photo'])): ?>
                        <div class="mb-2">
                            <img
                                src="uploads/<?= rawurlencode($editLocation['photo']) ?>"
                                class="photo-preview"
                                alt="Foto lokasi saat ini"
                            >

                            <div class="small text-muted mt-1">
                                Foto saat ini. Pilih foto baru jika ingin menggantinya.
                            </div>
                        </div>
                    <?php endif; ?>

                    <input
                        class="form-control"
                        type="file"
                        name="photo"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    >

                    <small class="text-muted">
                        Format JPG, PNG, atau WEBP. Maksimal 5 MB.
                    </small>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-green px-4">
                        <?= $editLocation ? 'Simpan Perubahan' : 'Kirim Lokasi' ?>
                    </button>
                </div>

            </form>
        </div>

        <!-- DAFTAR LOKASI PEMILIK -->
        <div class="dashboard-card">
            <h4>Lokasi Saya</h4>

            <?php if (!$locations): ?>
                <div class="empty-state">
                    Belum ada lokasi yang didaftarkan.
                </div>
            <?php else: ?>

                <?php foreach ($locations as $l): ?>
                    <div class="location-item">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">

                            <div class="flex-grow-1">
                                <div class="location-name">
                                    <?= e($l['name']) ?>
                                </div>

                                <div class="location-address">
                                    <?= e($l['address']) ?>
                                </div>

                                <?php
                                $statusClass = [
                                    'pending' => 'status-pending',
                                    'approved' => 'status-approved',
                                    'rejected' => 'status-rejected'
                                ][$l['status']] ?? 'status-pending';

                                $statusText = [
                                    'pending' => 'Menunggu verifikasi',
                                    'approved' => 'Disetujui',
                                    'rejected' => 'Ditolak'
                                ][$l['status']] ?? $l['status'];
                                ?>

                                <div class="mt-2">
                                    <span class="status-pill <?= e($statusClass) ?>">
                                        <?= e($statusText) ?>
                                    </span>
                                </div>

                                <div class="small text-muted mt-2">
                                    Jam:
                                    <?php if (!empty($l['is_24_hours'])): ?>
                                        Buka 24 Jam
                                    <?php else: ?>
                                        <?= e(substr($l['opening_time'], 0, 5)) ?>
                                        – <?= e(substr($l['closing_time'], 0, 5)) ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="d-flex gap-2 flex-wrap">

                                <a
                                    href="dashboard.php?edit=<?= (int)$l['id'] ?>#form-lokasi"
                                    class="btn btn-sm btn-outline-green"
                                >
                                    Edit
                                </a>

                                <form
                                    method="post"
                                    onsubmit="return confirm('Apakah kamu yakin ingin menghapus lokasi <?= e($l['name']) ?>? Lokasi tidak akan ditampilkan lagi kepada pengguna dan Admin akan menerima notifikasi.');"
                                >
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e($csrfToken) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="delete_location"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$l['id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-delete-location"
                                    >
                                        Hapus
                                    </button>
                                </form>

                            </div>

                        </div>
                    </div>
                <?php endforeach; ?>

            <?php endif; ?>
        </div>

    <?php else: ?>

        <!-- PENGAJUAN LOKASI ADMIN -->
        <div class="dashboard-card">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h4>Lokasi Menunggu Verifikasi</h4>

                <span class="status-pill status-pending">
                    <?= $pendingCount ?> pengajuan
                </span>
            </div>

            <?php
            $pendingLocations = array_filter(
                $locations,
                fn($location) => $location['status'] === 'pending'
            );
            ?>

            <?php if (!$pendingLocations): ?>

                <div class="empty-state">
                    Tidak ada pengajuan lokasi yang menunggu verifikasi.
                </div>

            <?php else: ?>

                <?php foreach ($pendingLocations as $l): ?>

                    <div class="location-item">
                        <div class="row align-items-center g-3">

                            <?php if (!empty($l['photo'])): ?>
                                <div class="col-md-4">
                                    <img
                                        src="uploads/<?= rawurlencode($l['photo']) ?>"
                                        class="admin-location-photo"
                                        alt="Foto <?= e($l['name']) ?>"
                                        onerror="this.style.display='none'"
                                    >
                                </div>
                            <?php endif; ?>

                            <div class="col-md-<?= !empty($l['photo']) ? '8' : '7' ?>">

                                <div class="location-name">
                                    <?= e($l['name']) ?>
                                </div>

                                <div class="location-address">
                                    <?= e($l['address']) ?>
                                </div>

                                <div class="small text-muted mt-1">
                                    Pemilik: <?= e($l['owner_name']) ?>
                                </div>

                                <div class="small mt-1">
                                    <?= e($l['access_type']) ?> ·
                                    <?= e($l['noise_level']) ?>
                                </div>

                                <div class="small mt-1">
                                    Jam:
                                    <?php if (!empty($l['is_24_hours'])): ?>
                                        Buka 24 Jam
                                    <?php else: ?>
                                        <?= e(substr($l['opening_time'], 0, 5)) ?>
                                        – <?= e(substr($l['closing_time'], 0, 5)) ?>
                                    <?php endif; ?>
                                </div>

                                <?php
                                $adminFacilityStmt = $pdo->prepare("
                                    SELECT f.name
                                    FROM facilities f
                                    JOIN location_facilities lf ON lf.facility_id = f.id
                                    WHERE lf.location_id = ?
                                    ORDER BY f.name
                                ");

                                $adminFacilityStmt->execute([(int)$l['id']]);

                                $adminFacilityNames = $adminFacilityStmt->fetchAll(
                                    PDO::FETCH_COLUMN
                                );
                                ?>

                                <?php if ($adminFacilityNames): ?>
                                    <div class="small mt-1">
                                        Fasilitas:
                                        <?= e(implode(', ', $adminFacilityNames)) ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($l['min_purchase'])): ?>
                                    <div class="small mt-1">
                                        Minimum pembelian:
                                        <?= e($l['min_purchase']) ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($l['description'])): ?>
                                    <div class="small mt-2">
                                        <?= nl2br(e($l['description'])) ?>
                                    </div>
                                <?php endif; ?>

                            </div>

                            <div class="col-12">
                                <div class="d-flex gap-2 flex-wrap align-items-center">

                                    <?php if (
                                        $l['latitude'] !== null &&
                                        $l['longitude'] !== null
                                    ): ?>

                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-green"
                                            onclick="showLocationMap(
                                                <?= (float)$l['latitude'] ?>,
                                                <?= (float)$l['longitude'] ?>,
                                                <?= e(json_encode($l['name'])) ?>
                                            )"
                                        >
                                            Lihat Peta
                                        </button>

                                    <?php else: ?>

                                        <span class="small text-muted">
                                            Koordinat belum tersedia
                                        </span>

                                    <?php endif; ?>

                                    <form method="post">
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($csrfToken) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="update_status"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$l['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="status"
                                            value="approved"
                                        >

                                        <button
                                            class="btn btn-sm btn-green"
                                            type="submit"
                                            onclick="return confirm('Setujui pengajuan lokasi ini?')"
                                        >
                                            Setujui
                                        </button>
                                    </form>

                                    <form method="post">
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($csrfToken) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="update_status"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$l['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="status"
                                            value="rejected"
                                        >

                                        <button
                                            class="btn btn-sm btn-outline-danger"
                                            type="submit"
                                            onclick="return confirm('Tolak pengajuan lokasi ini?')"
                                        >
                                            Tolak
                                        </button>
                                    </form>

                                </div>
                            </div>

                        </div>
                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

        <!-- PRATINJAU PETA -->
        <div class="dashboard-card">
            <h4>Pratinjau Peta Lokasi</h4>

            <p class="small text-muted">
                Pilih tombol Lihat Peta pada pengajuan untuk melihat posisi lokasi.
            </p>

            <div id="map-placeholder" class="empty-state">
                Pilih salah satu lokasi untuk menampilkan peta.
            </div>

            <iframe
                id="location-map"
                class="map-preview d-none"
                loading="lazy"
                title="Pratinjau peta lokasi"
            ></iframe>

            <div
                id="map-location-name"
                class="small fw-semibold mt-2"
                style="color:#294b37"
            ></div>
        </div>

        <!-- ULASAN -->
        <div class="dashboard-card">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h4>Ulasan Terbaru</h4>

                <span class="status-pill status-approved">
                    <?= $reviewCount ?> ulasan
                </span>
            </div>

            <?php if (!$reviews): ?>

                <div class="empty-state">
                    Belum ada ulasan dari pengguna.
                </div>

            <?php else: ?>

                <?php foreach ($reviews as $review): ?>
                    <div class="review-item">

                        <div class="d-flex justify-content-between flex-wrap gap-2">
                            <div class="review-user">
                                <?= e($review['user_name']) ?>
                            </div>

                            <div class="review-meta">
                                <?= e(date(
                                    'd-m-Y H:i',
                                    strtotime($review['created_at'])
                                )) ?>
                            </div>
                        </div>

                        <div class="small mt-1">
                            <strong><?= e($review['location_name']) ?></strong>

                            <span class="text-warning">
                                <?= str_repeat(
                                    '★',
                                    max(0, min(5, (int)$review['rating']))
                                ) ?>
                            </span>
                        </div>

                        <div class="review-comment">
                            <?= e($review['comment']) ?>
                        </div>

                    </div>
                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

<script>
function showLocationMap(latitude, longitude, locationName) {
    const map = document.getElementById('location-map');
    const placeholder = document.getElementById('map-placeholder');
    const name = document.getElementById('map-location-name');

    const padding = 0.003;

    const bbox = [
        longitude - padding,
        latitude - padding,
        longitude + padding,
        latitude + padding
    ].join(',');

    const marker = latitude + ',' + longitude;

    map.src =
        'https://www.openstreetmap.org/export/embed.html' +
        '?bbox=' + encodeURIComponent(bbox) +
        '&layer=mapnik' +
        '&marker=' + encodeURIComponent(marker);

    placeholder.classList.add('d-none');
    map.classList.remove('d-none');

    name.textContent = 'Pratinjau lokasi: ' + locationName;
}

document.addEventListener('DOMContentLoaded', function () {
    const checkbox = document.getElementById('is_24_hours');
    const opening = document.getElementById('opening_time');
    const closing = document.getElementById('closing_time');

    if (!checkbox || !opening || !closing) {
        return;
    }

    function toggleOperatingHours() {
        const is24Hours = checkbox.checked;

        opening.disabled = is24Hours;
        closing.disabled = is24Hours;

        opening.required = !is24Hours;
        closing.required = !is24Hours;
    }

    checkbox.addEventListener('change', toggleOperatingHours);

    toggleOperatingHours();

    function formatTimeInput(input) {
        input.addEventListener('input', function () {
            let value = this.value.replace(/[^0-9]/g, '');

            if (value.length > 4) {
                value = value.substring(0, 4);
            }

            if (value.length > 2) {
                value = value.substring(0, 2) + ':' + value.substring(2);
            }

            this.value = value;
        });
    }

    formatTimeInput(opening);
    formatTimeInput(closing);
});
</script>

<?php require 'includes/footer.php'; ?>
