<?php
require_once __DIR__ . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Harus login terlebih dahulu
if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

// Favorit hanya boleh diakses oleh User/Mahasiswa
if (($_SESSION['user']['role'] ?? '') !== 'student') {
    header('Location: index.php');
    exit;
}

$userId = (int) $_SESSION['user']['id'];

// Tambahkan lokasi ke favorit
if (isset($_GET['add'])) {

    $locationId = (int) $_GET['add'];

    if ($locationId > 0) {
        // Hanya lokasi yang sudah disetujui yang bisa difavoritkan
        $check = $pdo->prepare("
            SELECT id
            FROM locations
            WHERE id = ? AND status = 'approved'
        ");
        $check->execute([$locationId]);

        if ($check->fetchColumn()) {
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO favorites (user_id, location_id)
                VALUES (?, ?)
            ");

            $stmt->execute([$userId, $locationId]);
        }
    }

    header('Location: favorites.php');
    exit;
}

// Hapus lokasi dari favorit
if (isset($_GET['remove'])) {

    $locationId = (int) $_GET['remove'];

    if ($locationId > 0) {
        $stmt = $pdo->prepare("
            DELETE FROM favorites
            WHERE user_id = ? AND location_id = ?
        ");

        $stmt->execute([$userId, $locationId]);
    }

    header('Location: favorites.php');
    exit;
}

// Ambil daftar lokasi favorit milik user
$stmt = $pdo->prepare("
    SELECT l.*
    FROM favorites f
    JOIN locations l ON l.id = f.location_id
    WHERE f.user_id = ?
      AND l.status = 'approved'
    ORDER BY l.id DESC
");

$stmt->execute([$userId]);
$places = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Favorit';

require __DIR__ . '/includes/header.php';
?>

<style>
    .favorites-page {
        padding-top: 12px;
        padding-bottom: 35px;
    }

    .favorites-hero {
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        padding: 28px 30px;
        margin-bottom: 28px;
        background: linear-gradient(120deg, #e8efe5 0%, #f6f3e9 100%);
        border: 1px solid #dce6d8;
        border-radius: 22px;
    }

    .favorites-hero::after {
        content: "♡";
        position: absolute;
        right: 30px;
        top: -38px;
        color: rgba(82, 116, 90, .09);
        font-size: 175px;
        line-height: 1;
        pointer-events: none;
    }

    .favorites-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 12px;
        margin-bottom: 12px;
        color: #52745a;
        background: rgba(255, 255, 255, .7);
        border: 1px solid #dce6d8;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 800;
        letter-spacing: .4px;
        text-transform: uppercase;
    }

    .favorites-title {
        margin: 0 0 7px;
        color: #34483b;
        font-size: clamp(24px, 3vw, 32px);
        font-weight: 800;
        letter-spacing: -.7px;
    }

    .favorites-subtitle {
        margin: 0;
        color: #718273;
        font-size: 14px;
    }

    .favorites-count {
        position: relative;
        z-index: 1;
        flex-shrink: 0;
        min-width: 94px;
        padding: 14px 18px;
        text-align: center;
        color: #456747;
        background: rgba(255, 255, 255, .8);
        border: 1px solid #dce6d8;
        border-radius: 18px;
    }

    .favorites-count strong {
        display: block;
        font-size: 27px;
        line-height: 1.1;
        font-weight: 800;
    }

    .favorites-count span {
        display: block;
        margin-top: 4px;
        color: #829084;
        font-size: 11px;
        font-weight: 700;
    }

    .favorite-card {
        height: 100%;
        overflow: hidden;
        background: #fff;
        border: 1px solid #e5eade;
        border-radius: 19px;
        box-shadow: 0 5px 18px rgba(52, 72, 59, .055);
        transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease;
    }

    .favorite-card:hover {
        transform: translateY(-5px);
        border-color: #c4d4c0;
        box-shadow: 0 12px 26px rgba(52, 72, 59, .11);
    }

    .favorite-image-wrap {
        position: relative;
        height: 190px;
        overflow: hidden;
        background: linear-gradient(135deg, #e8efe5, #f5f1e7);
    }

    .favorite-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform .35s ease;
    }

    .favorite-card:hover .favorite-image {
        transform: scale(1.045);
    }

    .favorite-image-placeholder {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100%;
        color: #789078;
        font-size: 45px;
    }

    .favorite-heart {
        position: absolute;
        top: 13px;
        right: 13px;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 37px;
        height: 37px;
        color: #b85f6d;
        background: rgba(255, 255, 255, .94);
        border-radius: 50%;
        box-shadow: 0 3px 10px rgba(0, 0, 0, .1);
        font-size: 17px;
    }

    .favorite-card-body {
        display: flex;
        flex-direction: column;
        padding: 18px;
        min-height: 190px;
    }

    .favorite-type {
        display: inline-flex;
        align-self: flex-start;
        max-width: 100%;
        padding: 5px 10px;
        margin-bottom: 10px;
        overflow: hidden;
        color: #52745a;
        background: #edf3e9;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 800;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .favorite-name {
        margin: 0 0 8px;
        color: #34483b;
        font-size: 17px;
        font-weight: 800;
        line-height: 1.4;
    }

    .favorite-address {
        display: -webkit-box;
        min-height: 40px;
        margin: 0;
        overflow: hidden;
        color: #829084;
        font-size: 13px;
        line-height: 1.55;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }

    .favorite-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding-top: 15px;
        margin-top: auto;
    }

    .favorite-detail {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 13px;
        color: #fff;
        background: #52745a;
        border-radius: 10px;
        text-decoration: none;
        font-size: 12px;
        font-weight: 800;
        transition: background .2s ease, transform .2s ease;
    }

    .favorite-detail:hover {
        color: #fff;
        background: #344f3b;
        transform: translateY(-1px);
    }

    .favorite-remove {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 8px 5px;
        color: #b96b72;
        text-decoration: none;
        font-size: 12px;
        font-weight: 700;
        transition: color .2s ease;
    }

    .favorite-remove:hover {
        color: #963f4b;
    }

    .favorite-empty {
        padding: 55px 22px;
        text-align: center;
        background: #fff;
        border: 1px dashed #cbd8c7;
        border-radius: 22px;
    }

    .favorite-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 82px;
        height: 82px;
        margin: 0 auto 18px;
        color: #66836a;
        background: #edf3e9;
        border-radius: 26px;
        font-size: 34px;
    }

    .favorite-empty h3 {
        margin-bottom: 8px;
        color: #34483b;
        font-size: 21px;
        font-weight: 800;
    }

    .favorite-empty p {
        max-width: 390px;
        margin: 0 auto 20px;
        color: #829084;
        font-size: 14px;
    }

    @media (max-width: 576px) {
        .favorites-hero {
            padding: 22px 19px;
            border-radius: 18px;
        }

        .favorites-count {
            min-width: 72px;
            padding: 11px 12px;
        }

        .favorites-count strong {
            font-size: 23px;
        }

        .favorite-image-wrap {
            height: 180px;
        }

        .favorite-card-body {
            min-height: 0;
        }
    }
</style>

<div class="container favorites-page">

    <section class="favorites-hero">
        <div>
            <span class="favorites-eyebrow">
                <i class="bi bi-bookmark-heart-fill"></i>
                Koleksi pribadi
            </span>

            <h2 class="favorites-title">Tempat Favorit Saya</h2>

            <p class="favorites-subtitle">
                Simpan tempat belajar pilihanmu dan temukan kembali kapan saja.
            </p>
        </div>

        <div class="favorites-count">
            <strong><?= count($places) ?></strong>
            <span>Tempat tersimpan</span>
        </div>
    </section>

    <?php if (!empty($places)): ?>

        <div class="row g-4">

            <?php foreach ($places as $p): ?>

                <?php
                $photoPath = !empty($p['photo'])
                    ? 'uploads/' . basename($p['photo'])
                    : '';
                ?>

                <div class="col-md-6 col-lg-4">

                    <article class="favorite-card">

                        <div class="favorite-image-wrap">

                            <?php if ($photoPath !== ''): ?>

                                <img
                                    src="<?= htmlspecialchars($photoPath) ?>"
                                    alt="<?= htmlspecialchars($p['name']) ?>"
                                    class="favorite-image"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <div class="favorite-image-placeholder">
                                    <i class="bi bi-building"></i>
                                </div>

                            <?php endif; ?>

                            <span class="favorite-heart" title="Tempat favorit">
                                <i class="bi bi-heart-fill"></i>
                            </span>

                        </div>

                        <div class="favorite-card-body">

                            <?php if (!empty($p['access_type'])): ?>
                                <span class="favorite-type">
                                    <?= htmlspecialchars($p['access_type']) ?>
                                </span>
                            <?php endif; ?>

                            <h5 class="favorite-name">
                                <?= htmlspecialchars($p['name']) ?>
                            </h5>

                            <p class="favorite-address">
                                <i class="bi bi-geo-alt-fill me-1"></i>
                                <?= htmlspecialchars($p['address']) ?>
                            </p>

                            <div class="favorite-card-footer">

                                <a
                                    href="detail.php?id=<?= (int)$p['id'] ?>"
                                    class="favorite-detail"
                                >
                                    Lihat Detail
                                    <i class="bi bi-arrow-right"></i>
                                </a>

                                <a
                                    href="favorites.php?remove=<?= (int)$p['id'] ?>"
                                    class="favorite-remove"
                                    onclick="return confirm('Hapus tempat ini dari favorit?')"
                                >
                                    <i class="bi bi-trash3"></i>
                                    Hapus
                                </a>

                            </div>

                        </div>

                    </article>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="favorite-empty">

            <div class="favorite-empty-icon">
                <i class="bi bi-heart"></i>
            </div>

            <h3>Belum Ada Tempat Favorit</h3>

            <p>
                Tempat yang kamu simpan akan muncul di sini.
                Yuk, jelajahi dan temukan tempat belajar yang cocok!
            </p>

            <a href="index.php" class="btn btn-green">
                <i class="bi bi-search me-1"></i>
                Jelajahi Tempat
            </a>

        </div>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
