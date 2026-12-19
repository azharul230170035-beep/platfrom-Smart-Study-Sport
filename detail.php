
<?php
require 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$id = (int)($_GET['id'] ?? 0);

$s = $pdo->prepare("
    SELECT l.*, u.name AS owner_name
    FROM locations l
    JOIN users u ON u.id = l.owner_id
    WHERE l.id = ? AND l.status = 'approved'
");
$s->execute([$id]);
$p = $s->fetch();

if (!$p) {
    http_response_code(404);
    exit('Lokasi tidak ditemukan.');
}

$pageTitle = $p['name'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];
$message = '';

// Proses favorit
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['favorite_action'])
) {
    if (
        !hash_equals($csrfToken, $_POST['csrf_token'] ?? '') ||
        empty($_SESSION['user']) ||
        $_SESSION['user']['role'] !== 'student'
    ) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    if ($_POST['favorite_action'] === 'add') {
        $fav = $pdo->prepare("
            INSERT IGNORE INTO favorites (user_id, location_id)
            VALUES (?, ?)
        ");
        $fav->execute([$_SESSION['user']['id'], $id]);

    } elseif ($_POST['favorite_action'] === 'remove') {
        $fav = $pdo->prepare("
            DELETE FROM favorites
            WHERE user_id = ? AND location_id = ?
        ");
        $fav->execute([$_SESSION['user']['id'], $id]);
    }

    header("Location: detail.php?id=$id");
    exit;
}

// Proses penghapusan ulasan
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['delete_review_action'])
) {
    if (
        !hash_equals($csrfToken, $_POST['csrf_token'] ?? '') ||
        empty($_SESSION['user']) ||
        $_SESSION['user']['role'] !== 'student'
    ) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $reviewId = (int)($_POST['review_id'] ?? 0);

    if ($reviewId > 0) {
        try {
            $pdo->beginTransaction();

            $deleteNotification = $pdo->prepare(
                "DELETE FROM review_notifications WHERE review_id = ?"
            );
            $deleteNotification->execute([$reviewId]);

            $deleteReview = $pdo->prepare("
                DELETE FROM reviews
                WHERE id = ? AND user_id = ? AND location_id = ?
            ");
            $deleteReview->execute([
                $reviewId,
                (int)$_SESSION['user']['id'],
                $id
            ]);

            if ($deleteReview->rowCount() > 0) {
                $pdo->commit();
                header("Location: detail.php?id=$id");
                exit;
            }

            $pdo->rollBack();
            $message = 'Ulasan tidak ditemukan atau bukan milik akun kamu.';

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = 'Ulasan gagal dihapus. Silakan coba kembali.';
        }
    }
}

// Proses ulasan dan notifikasi Owner
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['review_action'])
) {
    if (
        !hash_equals($csrfToken, $_POST['csrf_token'] ?? '') ||
        empty($_SESSION['user']) ||
        $_SESSION['user']['role'] !== 'student'
    ) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($rating >= 1 && $rating <= 5 && $comment !== '') {
        try {
            $pdo->beginTransaction();

            $x = $pdo->prepare("
                INSERT INTO reviews (location_id, user_id, rating, comment)
                VALUES (?, ?, ?, ?)
            ");

            $x->execute([
                $id,
                (int)$_SESSION['user']['id'],
                $rating,
                $comment
            ]);

            $reviewId = (int)$pdo->lastInsertId();

            $notification = $pdo->prepare("
                INSERT INTO review_notifications (review_id, owner_id)
                VALUES (?, ?)
            ");

            $notification->execute([
                $reviewId,
                (int)$p['owner_id']
            ]);

            $pdo->commit();

            header("Location: detail.php?id=$id");
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = 'Ulasan gagal dikirim. Silakan coba kembali.';
        }

    } elseif ($rating < 1 || $rating > 5) {
        $message = 'Silakan pilih rating bintang terlebih dahulu.';
    } else {
        $message = 'Ulasan tidak boleh kosong.';
    }
}

// Periksa apakah lokasi sudah difavoritkan
$isFavorite = false;

if (
    !empty($_SESSION['user']) &&
    $_SESSION['user']['role'] === 'student'
) {
    $checkFav = $pdo->prepare("
        SELECT 1 FROM favorites
        WHERE user_id = ? AND location_id = ?
    ");

    $checkFav->execute([$_SESSION['user']['id'], $id]);
    $isFavorite = (bool)$checkFav->fetchColumn();
}

// Mengambil fasilitas
$fs = $pdo->prepare("
    SELECT f.name
    FROM facilities f
    JOIN location_facilities lf ON lf.facility_id = f.id
    WHERE lf.location_id = ?
");

$fs->execute([$id]);
$facilities = $fs->fetchAll();

// Mengambil ulasan
$rs = $pdo->prepare("
    SELECT r.*, u.name
    FROM reviews r
    JOIN users u ON u.id = r.user_id
    WHERE r.location_id = ?
    ORDER BY r.created_at DESC
");

$rs->execute([$id]);
$reviews = $rs->fetchAll();

// Foto
$photoPath = !empty($p['photo'])
    ? 'uploads/' . basename($p['photo'])
    : '';

if (
    $photoPath === '' &&
    $p['name'] === 'Gedung Perpustakaan dan Pusat Kegiatan Mahasiswa UNIMAL'
) {
    $photoPath = 'uploads/perpustakaan_unimal_bi.jpg';
}

// Google Maps
$googleMapsUrl = '';

$latitude = $p['latitude'];
$longitude = $p['longitude'];

if (
    $latitude !== null &&
    $longitude !== null &&
    is_numeric($latitude) &&
    is_numeric($longitude) &&
    (float)$latitude >= -90 &&
    (float)$latitude <= 90 &&
    (float)$longitude >= -180 &&
    (float)$longitude <= 180
) {
    $destinationName = trim(
        $p['name'] . ', ' . $p['address']
    );

    $googleMapsUrl = 'https://www.google.com/maps/dir/?api=1'
        . '&destination=' . urlencode($destinationName)
        . '&travelmode=driving'
        . '&dir_action=navigate';
}

require 'includes/header.php';
?>

<style>
    .detail-page {
        max-width: 1180px;
        margin: 0 auto;
    }

    .detail-image {
        width: 100%;
        height: auto;
        max-height: 520px;
        aspect-ratio: 16 / 10;
        object-fit: contain;
        background: #f3f1e9;
        border: 1px solid #e8e5da;
        border-radius: 22px;
        display: block;
        padding: 8px;
    }

    .detail-photo-wrap {
        background: #f3f1e9;
        border: 1px solid #e8e5da;
        border-radius: 22px;
        overflow: hidden;
        padding: 8px;
        box-shadow: 0 10px 28px rgba(45, 66, 47, .07);
    }

    .detail-panel {
        background: #fff;
        border: 1px solid #e9e9df;
        border-radius: 22px;
        padding: 26px;
        box-shadow: 0 8px 24px rgba(45, 66, 47, .055);
    }

    .detail-main-panel {
        margin-top: 20px;
    }

    .detail-title {
        font-family: 'Nunito', sans-serif;
        color: #294b37;
        font-size: 1.8rem;
        font-weight: 700;
        letter-spacing: 0;
        line-height: 1.4;
    }

    .detail-address {
        color: #718071;
        display: flex;
        gap: 8px;
        align-items: flex-start;
        margin: 10px 0 20px;
    }

    .detail-description {
        color: #59665a;
        line-height: 1.85;
        font-size: .98rem;
    }

    .detail-section-title {
        color: #304b35;
        font-weight: 800;
        margin: 25px 0 14px;
    }

    .detail-facilities {
        display: flex;
        flex-wrap: wrap;
        gap: 9px;
    }

    .detail-facilities .pill {
        background: #eff4eb;
        color: #456747;
        border: 1px solid #dfe9d9;
        padding: 8px 13px;
        border-radius: 999px;
        font-size: .86rem;
    }

    .favorite-btn {
        border: 1px solid #e7c5cb;
        color: #a94d60;
        background: #fff8f8;
        border-radius: 12px;
        padding: 10px 16px;
        font-weight: 700;
        transition: .2s;
        text-decoration: none;
    }

    .favorite-btn:hover {
        background: #fcecef;
        color: #963d50;
    }

    .favorite-active {
        background: #b94c60;
        color: #fff;
        border-color: #b94c60;
    }

    .favorite-active:hover {
        background: #a52f48;
        color: #fff;
    }

    .google-maps-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        width: 100%;
        padding: 13px 16px;
        margin-top: 18px;
        border-radius: 13px;
        background: #456747;
        color: #fff;
        text-decoration: none;
        font-weight: 700;
        transition: .2s;
    }

    .google-maps-btn:hover {
        background: #294b37;
        color: #fff;
        transform: translateY(-2px);
    }

    .google-maps-btn i {
        font-size: 19px;
    }

    .info-panel {
        position: sticky;
        top: 22px;
    }

    .info-panel h4 {
        color: #2f4934;
        font-weight: 800;
        margin-bottom: 22px;
    }

    .info-item {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        padding: 13px 0;
        border-bottom: 1px solid #edf0e9;
        color: #536254;
    }

    .info-item i {
        color: #668568;
        font-size: 18px;
        width: 22px;
        text-align: center;
    }

    .review-item {
        padding: 16px 0;
        border-bottom: 1px solid #edf0e9;
    }

    .review-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #edf3e9;
        color: #456747;
        font-weight: 800;
        margin-right: 9px;
    }

    .review-stars {
        color: #d49b36;
        letter-spacing: 1px;
    }

    .review-form {
        background: #f8faf6;
        border: 1px solid #e8eee3;
        border-radius: 16px;
        padding: 18px;
        margin-top: 20px;
    }

    .rating-stars {
        display: flex;
        align-items: center;
        gap: 7px;
        margin: 5px 0 14px;
    }

    .rating-star {
        border: 0;
        background: transparent;
        color: #d8ddd3;
        font-size: 36px;
        line-height: 1;
        padding: 2px;
        cursor: pointer;
        transition: color .15s ease, transform .15s ease;
    }

    .rating-star.active,
    .rating-star.hovered {
        color: #f5b928;
    }

    .rating-star:hover {
        transform: scale(1.12);
    }

    .rating-hint {
        color: #718071;
        font-size: .88rem;
        margin-left: 8px;
    }

    .rating-star:focus-visible {
        outline: 2px solid #668568;
        outline-offset: 3px;
        border-radius: 6px;
    }

    .detail-placeholder {
        min-height: 300px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #668568;
        font-size: 42px;
        background: #f3f1e9;
        border-radius: 22px;
    }

    @media (max-width: 991px) {
        .info-panel {
            position: static;
        }
    }

    @media (max-width: 576px) {
        .detail-image {
            aspect-ratio: 4 / 3;
            max-height: 360px;
            border-radius: 16px;
        }

        .detail-photo-wrap {
            border-radius: 17px;
            padding: 5px;
        }

        .detail-panel {
            padding: 19px;
            border-radius: 18px;
        }

        .detail-title {
            font-family: 'Nunito', sans-serif;
            font-size: 1.55rem;
            font-weight: 700;
        }

        .favorite-btn {
            width: 100%;
            text-align: center;
        }
    }
</style>

<div class="detail-page">
<div class="row g-4">

    <div class="col-lg-8">

        <?php if ($photoPath !== ''): ?>

            <div class="detail-photo-wrap">
                <img
                    src="<?= htmlspecialchars($photoPath) ?>"
                    alt="<?= htmlspecialchars($p['name']) ?>"
                    class="detail-image"
                >
            </div>

        <?php else: ?>

            <div class="detail-placeholder">
                📍
            </div>

        <?php endif; ?>

        <div class="detail-panel detail-main-panel">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                <span class="pill">
                    <?= htmlspecialchars($p['access_type']) ?>
                </span>

                <?php if (
                    !empty($_SESSION['user']) &&
                    $_SESSION['user']['role'] === 'student'
                ): ?>

                    <form method="post">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($csrfToken) ?>"
                        >

                        <?php if ($isFavorite): ?>

                            <input type="hidden" name="favorite_action" value="remove">

                            <button type="submit" class="favorite-btn favorite-active">
                                ♥ Hapus dari Favorit
                            </button>

                        <?php else: ?>

                            <input type="hidden" name="favorite_action" value="add">

                            <button type="submit" class="favorite-btn">
                                ♡ Tambahkan ke Favorit
                            </button>

                        <?php endif; ?>

                    </form>

                <?php elseif (empty($_SESSION['user'])): ?>

                    <a href="login.php" class="favorite-btn text-decoration-none">
                        ♡ Masuk untuk menyimpan
                    </a>

                <?php endif; ?>

            </div>

            <h1 class="detail-title mt-4">
                <?= htmlspecialchars($p['name']) ?>
            </h1>

            <p class="detail-address">
                <i class="bi bi-geo-alt-fill"></i>
                <span><?= htmlspecialchars($p['address']) ?></span>
            </p>

            <p class="detail-description">
                <?= nl2br(htmlspecialchars($p['description'] ?? '')) ?>
            </p>

            <h5 class="detail-section-title">Fasilitas</h5>

            <?php if ($facilities): ?>

                <div class="detail-facilities">
                    <?php foreach ($facilities as $f): ?>
                        <span class="pill me-1 mb-2">
                            <?= htmlspecialchars($f['name']) ?>
                        </span>
                    <?php endforeach; ?>
                </div>

            <?php else: ?>

                <p class="muted small">
                    Belum ada fasilitas yang dicantumkan.
                </p>

            <?php endif; ?>

            <hr>

            <h5 class="detail-section-title">Ulasan</h5>

            <?php if ($reviews): ?>

                <?php foreach ($reviews as $r): ?>

                    <div class="review-item">

                        <div class="d-flex align-items-center flex-wrap gap-1 mb-2">
                            <span class="review-avatar">
                                <?= htmlspecialchars(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?>
                            </span>

                            <strong><?= htmlspecialchars($r['name']) ?></strong>

                            <span class="review-stars ms-1">
                                <?= str_repeat('★', (int)$r['rating']) ?>
                            </span>
                        </div>

                        <p class="mb-1">
                            <?= htmlspecialchars($r['comment']) ?>
                        </p>

                        <?php if (
                            !empty($_SESSION['user']) &&
                            $_SESSION['user']['role'] === 'student' &&
                            (int)$_SESSION['user']['id'] === (int)$r['user_id']
                        ): ?>

                            <form
                                method="post"
                                class="mt-2"
                                onsubmit="return confirm('Yakin ingin menghapus ulasan ini?');"
                            >
                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($csrfToken) ?>"
                                >

                                <input type="hidden" name="delete_review_action" value="1">

                                <input
                                    type="hidden"
                                    name="review_id"
                                    value="<?= (int)$r['id'] ?>"
                                >

                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash3 me-1"></i> Hapus ulasan
                                </button>
                            </form>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="muted small">
                    Belum ada ulasan untuk tempat ini.
                </p>

            <?php endif; ?>

            <?php if ($message !== ''): ?>

                <div class="alert alert-warning mt-3">
                    <?= htmlspecialchars($message) ?>
                </div>

            <?php endif; ?>

            <?php if (
                !empty($_SESSION['user']) &&
                $_SESSION['user']['role'] === 'student'
            ): ?>

                <form method="post" class="review-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken) ?>"
                    >

                    <input type="hidden" name="review_action" value="1">

                    <label class="form-label d-block">Beri rating</label>

                    <input type="hidden" name="rating" id="ratingValue" value="0">

                    <div
                        class="rating-stars"
                        id="ratingStars"
                        role="group"
                        aria-label="Pilih rating dari 1 sampai 5 bintang"
                    >
                        <?php for ($i = 1; $i <= 5; $i++): ?>

                            <button
                                type="button"
                                class="rating-star"
                                data-rating="<?= $i ?>"
                                aria-label="<?= $i ?> bintang"
                                aria-pressed="false"
                            >★</button>

                        <?php endfor; ?>

                        <span class="rating-hint" id="ratingHint">
                            Pilih bintang
                        </span>
                    </div>

                    <textarea
                        class="form-control mb-2"
                        name="comment"
                        placeholder="Bagikan pengalaman belajarmu..."
                        required
                    ></textarea>

                    <button class="btn btn-green">
                        Kirim ulasan
                    </button>

                </form>

            <?php elseif (empty($_SESSION['user'])): ?>

                <p class="small">
                    <a href="login.php">Masuk</a>
                    untuk memberikan ulasan.
                </p>

            <?php endif; ?>

        </div>
    </div>

    <div class="col-lg-4">

        <div class="detail-panel info-panel">

            <h4>Informasi tempat</h4>

            <div class="info-item">
                <i class="bi bi-clock"></i>
                <div>
                    <small class="text-muted d-block">Jam operasional</small>

                    <strong>
                        <?php if (!empty($p['is_24_hours'])): ?>

                            Buka 24 Jam

                        <?php else: ?>

                            <?= date('H:i', strtotime($p['opening_time'])) ?>
                            –
                            <?= date('H:i', strtotime($p['closing_time'])) ?>

                        <?php endif; ?>
                    </strong>
                </div>
            </div>

            <div class="info-item">
                <i class="bi bi-volume-up"></i>
                <div>
                    <small class="text-muted d-block">Suasana</small>
                    <strong><?= htmlspecialchars($p['noise_level']) ?></strong>
                </div>
            </div>

            <div class="info-item">
                <i class="bi bi-wallet2"></i>
                <div>
                    <small class="text-muted d-block">Minimum pembelian</small>
                    <strong>
                        <?= htmlspecialchars($p['min_purchase'] ?: 'Tidak dicantumkan') ?>
                    </strong>
                </div>
            </div>

            <?php if ($googleMapsUrl !== ''): ?>

                <a
                    class="google-maps-btn"
                    href="<?= htmlspecialchars($googleMapsUrl, ENT_QUOTES, 'UTF-8') ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <i class="bi bi-geo-alt-fill"></i>
                    Lihat Rute di Google Maps
                </a>

            <?php else: ?>

                <div class="alert alert-warning mt-3 mb-0 small">
                    Koordinat lokasi belum tersedia, sehingga rute Google Maps belum bisa ditampilkan.
                </div>

            <?php endif; ?>

        </div>

    </div>

</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const ratingContainer = document.getElementById('ratingStars');
    const ratingInput = document.getElementById('ratingValue');
    const ratingHint = document.getElementById('ratingHint');

    if (!ratingContainer || !ratingInput || !ratingHint) return;

    const stars = Array.from(
        ratingContainer.querySelectorAll('.rating-star')
    );

    const labels = ['', 'Kurang', 'Cukup', 'Baik', 'Bagus', 'Sangat bagus'];

    function paintStars(value, preview = false) {
        stars.forEach((star) => {
            const starValue = Number(star.dataset.rating);

            star.classList.toggle(
                preview ? 'hovered' : 'active',
                starValue <= value
            );

            star.setAttribute(
                'aria-pressed',
                String(!preview && starValue === Number(ratingInput.value))
            );
        });
    }

    stars.forEach((star) => {
        star.addEventListener('click', function () {
            const value = Number(this.dataset.rating);

            ratingInput.value = value;
            paintStars(value);

            ratingHint.textContent =
                value + ' dari 5 · ' + labels[value];
        });

        star.addEventListener('mouseenter', function () {
            paintStars(Number(this.dataset.rating), true);
        });

        star.addEventListener('focus', function () {
            paintStars(Number(this.dataset.rating), true);
        });
    });

    ratingContainer.addEventListener('mouseleave', function () {
        paintStars(Number(ratingInput.value));
    });

    ratingContainer.addEventListener('focusout', function () {
        window.setTimeout(() => {
            paintStars(Number(ratingInput.value));
        }, 0);
    });
});
</script>

<?php require 'includes/footer.php'; ?>
