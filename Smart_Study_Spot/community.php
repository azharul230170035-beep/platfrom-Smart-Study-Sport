<?php
require 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['user'];
$userId = (int)($user['id'] ?? 0);

if ($userId <= 0) {
    exit('Data akun tidak valid. Silakan keluar lalu masuk kembali.');
}

if (empty($_SESSION['community_csrf'])) {
    $_SESSION['community_csrf'] = bin2hex(random_bytes(32));
}

function community_h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function community_redirect(): void {
    header('Location: community.php');
    exit;
}

function community_flash(string $message): void {
    $_SESSION['community_flash'] = $message;
}

$role = $user['role'] ?? '';
$canCreate = $role === 'owner';
$canJoin = $role === 'student';
$error = '';

/* =========================
   PROSES FORM
========================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['community_csrf'], $token)) {
        $error = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    } else {
        $action = $_POST['action'] ?? '';

        /* BUAT KOMUNITAS */
        if ($action === 'create' && !$canCreate) {
            $error = 'Hanya akun Owner yang dapat membuat komunitas.';
        } elseif ($action === 'join' && !$canJoin) {
            $error = 'Hanya akun mahasiswa yang dapat bergabung.';
        } elseif ($action === 'leave' && !$canJoin) {
            $error = 'Hanya akun mahasiswa yang dapat keluar dari komunitas.';
        } elseif ($action === 'create') {
            $title = trim($_POST['title'] ?? '');
            $subject = trim($_POST['subject'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $location = trim($_POST['location'] ?? '');
            $studyDate = $_POST['study_date'] ?? '';
            $studyTime = $_POST['study_time'] ?? '';
            $maxMembers = (int)($_POST['max_members'] ?? 10);

            $dateValid = DateTime::createFromFormat('!Y-m-d', $studyDate);
            $timeValid = DateTime::createFromFormat('!H:i', $studyTime);

            if (
                $title === '' ||
                $subject === '' ||
                $location === '' ||
                !$dateValid ||
                !$timeValid
            ) {
                $error = 'Lengkapi judul, mata pelajaran, lokasi, tanggal, dan jam belajar.';
            } elseif ($studyDate < date('Y-m-d')) {
                $error = 'Tanggal belajar tidak boleh sudah lewat.';
            } elseif (
                mb_strlen($title) > 150 ||
                mb_strlen($subject) > 150 ||
                mb_strlen($location) > 200
            ) {
                $error = 'Ada isian yang melebihi batas karakter.';
            } else {
                $maxMembers = max(2, min(50, $maxMembers));

                try {
                    $pdo->beginTransaction();

                    $stmt = $pdo->prepare("
                        INSERT INTO study_groups
                        (
                            user_id,
                            title,
                            subject,
                            description,
                            location,
                            study_date,
                            study_time,
                            max_members
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $userId,
                        $title,
                        $subject,
                        $description,
                        $location,
                        $studyDate,
                        $studyTime . ':00',
                        $maxMembers
                    ]);

                    $groupId = (int)$pdo->lastInsertId();

                    // Owner juga dicatat sebagai anggota pembuat.
                    $join = $pdo->prepare("
                        INSERT INTO study_group_members (group_id, user_id)
                        VALUES (?, ?)
                    ");
                    $join->execute([$groupId, $userId]);

                    $pdo->commit();

                    community_flash('Ajakan belajar berhasil dibuat!');
                    community_redirect();

                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    $error = 'Ajakan belajar gagal dibuat. Silakan coba kembali.';
                }
            }

        /* BERGABUNG */
        } elseif ($action === 'join') {
            $groupId = (int)($_POST['group_id'] ?? 0);

            $stmt = $pdo->prepare("
                SELECT
                    g.id,
                    g.user_id,
                    g.max_members,
                    g.study_date,
                    (
                        SELECT COUNT(*)
                        FROM study_group_members m
                        WHERE m.group_id = g.id
                    ) AS member_count
                FROM study_groups g
                WHERE g.id = ?
            ");

            $stmt->execute([$groupId]);
            $group = $stmt->fetch();

            if (!$group) {
                $error = 'Ajakan belajar tidak ditemukan.';
            } elseif ((int)$group['user_id'] === $userId) {
                $error = 'Kamu adalah pembuat ajakan belajar ini.';
            } elseif ($group['study_date'] < date('Y-m-d')) {
                $error = 'Ajakan belajar ini sudah lewat.';
            } elseif ((int)$group['member_count'] >= (int)$group['max_members']) {
                $error = 'Kelompok belajar sudah penuh.';
            } else {
                $stmt = $pdo->prepare("
                    INSERT IGNORE INTO study_group_members (group_id, user_id)
                    VALUES (?, ?)
                ");

                $stmt->execute([$groupId, $userId]);

                community_flash(
                    $stmt->rowCount()
                        ? 'Berhasil bergabung dengan kelompok belajar!'
                        : 'Kamu sudah bergabung dengan kelompok ini.'
                );

                community_redirect();
            }

        /* KELUAR DARI KELOMPOK */
        } elseif ($action === 'leave') {
            $groupId = (int)($_POST['group_id'] ?? 0);

            $stmt = $pdo->prepare("
                SELECT user_id
                FROM study_groups
                WHERE id = ?
            ");

            $stmt->execute([$groupId]);
            $groupOwner = $stmt->fetchColumn();

            if ($groupOwner === false) {
                $error = 'Ajakan belajar tidak ditemukan.';
            } elseif ((int)$groupOwner === $userId) {
                $error = 'Pembuat kelompok tidak dapat keluar dari kelompoknya sendiri.';
            } else {
                $stmt = $pdo->prepare("
                    DELETE FROM study_group_members
                    WHERE group_id = ? AND user_id = ?
                ");

                $stmt->execute([$groupId, $userId]);

                community_flash('Kamu sudah keluar dari kelompok belajar.');
                community_redirect();
            }

        /* HAPUS KOMUNITAS */
        } elseif ($action === 'delete') {
            if (!$canCreate) {
                $error = 'Hanya Owner yang dapat menghapus ajakan belajar.';
            } else {
                $groupId = (int)($_POST['group_id'] ?? 0);

                $stmt = $pdo->prepare("
                    DELETE FROM study_groups
                    WHERE id = ? AND user_id = ?
                ");

                $stmt->execute([$groupId, $userId]);

                community_flash(
                    $stmt->rowCount()
                        ? 'Ajakan belajar berhasil dihapus.'
                        : 'Ajakan tidak ditemukan atau bukan milikmu.'
                );

                community_redirect();
            }
        }
    }
}

/* =========================
   AMBIL DATA KOMUNITAS
========================= */

$pageTitle = 'Komunitas Belajar';
require 'includes/header.php';

$flash = $_SESSION['community_flash'] ?? '';
unset($_SESSION['community_flash']);

$sql = "
    SELECT
        g.*,
        u.name AS owner_name,

        (
            SELECT COUNT(*)
            FROM study_group_members m
            WHERE m.group_id = g.id
        ) AS member_count,

        EXISTS(
            SELECT 1
            FROM study_group_members mine
            WHERE mine.group_id = g.id
              AND mine.user_id = ?
        ) AS is_joined

    FROM study_groups g
    JOIN users u ON u.id = g.user_id

    ORDER BY
        CASE WHEN g.study_date >= CURDATE() THEN 0 ELSE 1 END,
        g.study_date ASC,
        g.study_time ASC,
        g.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$groups = $stmt->fetchAll();
?>

<style>
.community-hero {
    background: linear-gradient(120deg, #456747 0%, #668767 52%, #91a982 100%);
    color: #fff;
    border: 1px solid #6f8d70;
    border-radius: 22px;
    padding: 34px;
    box-shadow: 0 10px 26px rgba(41, 75, 55, .16);
    position: relative;
    overflow: hidden;
}

.community-hero h2 {
    color: #fff;
    line-height: 1.3;
    text-shadow: 0 1px 2px rgba(25, 49, 34, .16);
}

.community-hero p {
    color: #f3f6ed;
    opacity: 1 !important;
    line-height: 1.7;
    max-width: 720px;
}

.community-hero .community-tag {
    background: #f8f7ef;
    color: #456747;
    border: 1px solid rgba(255, 255, 255, .65);
    box-shadow: 0 3px 10px rgba(25, 49, 34, .12);
}

.community-card {
    border: 1px solid #e5e9df;
    border-radius: 18px;
    background: #fff;
    height: 100%;
    box-shadow: 0 5px 18px rgba(24, 62, 44, .045);
    transition: .2s ease;
}

.community-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 9px 24px rgba(24, 62, 44, .09);
}

.community-muted {
    color: #778477;
}

.community-tag {
    display: inline-block;
    background: #eef3e9;
    color: #456747;
    border-radius: 20px;
    padding: 5px 11px;
    font-size: 12px;
    font-weight: 600;
}

.community-form {
    background: #faf9f2;
    border: 1px solid #e5e9df;
    border-radius: 18px;
}

.btn-green {
    background: #456747;
    border-color: #456747;
    color: white;
}

.btn-green:hover {
    background: #294b37;
    border-color: #294b37;
    color: white;
}

.btn-outline-green {
    border: 1px solid #456747;
    color: #456747;
}

.btn-outline-green:hover {
    background: #456747;
    color: white;
}
</style>

<!-- HERO -->
<section class="community-hero mb-4">
    <span class="community-tag mb-3">StudySpot Community</span>

    <h2 class="fw-bold mt-2">
        Belajar bareng, berkembang bersama.
    </h2>

    <p class="mb-0 opacity-75">
        Temukan teman belajar, buat kelompok, dan saling berbagi
        semangat untuk memahami hal baru.
    </p>
</section>

<!-- NOTIFIKASI -->
<?php if ($flash): ?>
    <div class="alert alert-success">
        <?= community_h($flash) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= community_h($error) ?>
    </div>
<?php endif; ?>

<!-- FORM OWNER -->
<?php if ($canCreate): ?>

<section class="community-form p-4 mb-4">

    <div class="mb-3">
        <h4 class="fw-bold mb-1" style="color:#294b37;">
            Buat ajakan belajar
        </h4>

        <p class="community-muted mb-0 small">
            Ajak mahasiswa lain belajar bersama.
        </p>
    </div>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?= community_h($_SESSION['community_csrf']) ?>">

        <input type="hidden" name="action" value="create">

        <div class="row g-3">

            <div class="col-md-6">
                <label class="form-label">Judul ajakan</label>

                <input
                    type="text"
                    name="title"
                    class="form-control"
                    maxlength="150"
                    placeholder="Contoh: Belajar bareng pemrograman web"
                    required
                >
            </div>

            <div class="col-md-6">
                <label class="form-label">Mata pelajaran / topik</label>

                <input
                    type="text"
                    name="subject"
                    class="form-control"
                    maxlength="150"
                    placeholder="Contoh: Pemrograman PHP"
                    required
                >
            </div>

            <div class="col-12">
                <label class="form-label">Deskripsi</label>

                <textarea
                    name="description"
                    class="form-control"
                    rows="3"
                    placeholder="Ceritakan materi yang ingin dipelajari bersama..."
                ></textarea>
            </div>

            <div class="col-md-6">
                <label class="form-label">Lokasi belajar</label>

                <input
                    type="text"
                    name="location"
                    class="form-control"
                    maxlength="200"
                    placeholder="Contoh: Perpustakaan kampus"
                    required
                >
            </div>

            <div class="col-md-3">
                <label class="form-label">Tanggal</label>

                <input
                    type="date"
                    name="study_date"
                    class="form-control"
                    min="<?= date('Y-m-d') ?>"
                    required
                >
            </div>

            <div class="col-md-3">
                <label class="form-label">Jam</label>

                <input
                    type="time"
                    name="study_time"
                    class="form-control"
                    required
                >
            </div>

            <div class="col-md-3">
                <label class="form-label">Maksimal anggota</label>

                <input
                    type="number"
                    name="max_members"
                    class="form-control"
                    min="2"
                    max="50"
                    value="10"
                    required
                >
            </div>

        </div>

        <button type="submit" class="btn btn-green mt-3 px-4">
            + Buat ajakan
        </button>

    </form>
</section>

<?php elseif ($canJoin): ?>

<div class="alert alert-info">
    Pilih komunitas belajar yang tersedia, lalu klik
    <strong>Gabung kelompok</strong> untuk mendaftar.
</div>

<?php endif; ?>

<!-- DAFTAR KOMUNITAS -->
<div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">

    <div>
        <h4 class="fw-bold mb-1" style="color:#294b37;">
            Ajakan belajar
        </h4>

        <p class="community-muted mb-0 small">
            Lihat kelompok yang sedang mencari teman belajar.
        </p>
    </div>

    <span class="community-tag">
        <?= count($groups) ?> ajakan
    </span>

</div>

<?php if (!$groups): ?>

    <div class="community-form text-center p-5">

        <h5 class="fw-bold" style="color:#294b37;">
            Belum ada ajakan belajar
        </h5>

        <p class="community-muted mb-0">
            Jadilah yang pertama membuat kelompok belajar!
        </p>

    </div>

<?php else: ?>

    <div class="row g-3">

        <?php foreach ($groups as $group): ?>

            <?php
                $isOwner = (int)$group['user_id'] === $userId;
                $isJoined = (bool)$group['is_joined'];

                $isFull =
                    (int)$group['member_count'] >=
                    (int)$group['max_members'];

                $isPast = $group['study_date'] < date('Y-m-d');

                // Owner dapat membuka chat milik komunitasnya.
                // Student hanya dapat membuka chat setelah bergabung.
                $canOpenChat = $isOwner || ($canJoin && $isJoined);
            ?>

            <div class="col-lg-6">

                <article class="community-card p-4">

                    <div class="d-flex justify-content-between gap-2 align-items-start">

                        <span class="community-tag">
                            <?= community_h($group['subject']) ?>
                        </span>

                        <?php if ($isPast): ?>

                            <span class="badge text-bg-secondary">
                                Selesai
                            </span>

                        <?php elseif ($isFull): ?>

                            <span class="badge text-bg-warning">
                                Penuh
                            </span>

                        <?php else: ?>

                            <span class="badge text-bg-success">
                                Mencari anggota
                            </span>

                        <?php endif; ?>

                    </div>

                    <h5 class="fw-bold mt-3 mb-2" style="color:#294b37;">
                        <?= community_h($group['title']) ?>
                    </h5>

                    <p class="community-muted small mb-3">
                        <?= nl2br(
                            community_h(
                                $group['description'] ?: 'Belum ada deskripsi.'
                            )
                        ) ?>
                    </p>

                    <div class="small mb-2">
                        📍 <?= community_h($group['location']) ?>
                    </div>

                    <div class="small mb-2">

                        📅 <?= date('d-m-Y', strtotime($group['study_date'])) ?>

                        &nbsp; · &nbsp;

                        🕒 <?= date('H:i', strtotime($group['study_time'])) ?> WIB

                    </div>

                    <div class="small mb-3">
                        👥 <?= (int)$group['member_count'] ?>
                        / <?= (int)$group['max_members'] ?> anggota
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-3 border-top">

                        <small class="community-muted">
                            Dibuat oleh
                            <strong>
                                <?= community_h($group['owner_name']) ?>
                            </strong>
                        </small>

                        <div class="d-flex flex-wrap gap-2">

                            <?php if ($canOpenChat): ?>

                                <a
                                    class="btn btn-sm btn-green"
                                    href="community_chat.php?id=<?= (int)$group['id'] ?>"
                                >
                                    Chat Kelompok
                                </a>

                            <?php endif; ?>

                            <?php if ($isOwner): ?>

                                <span class="badge text-bg-light align-content-center">
                                    Komunitas milikmu
                                </span>

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Hapus ajakan belajar ini?')"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= community_h($_SESSION['community_csrf']) ?>"
                                    >

                                    <input type="hidden" name="action" value="delete">

                                    <input
                                        type="hidden"
                                        name="group_id"
                                        value="<?= (int)$group['id'] ?>"
                                    >

                                    <button
                                        class="btn btn-sm btn-outline-danger"
                                        type="submit"
                                    >
                                        Hapus ajakan
                                    </button>

                                </form>

                            <?php elseif ($canJoin && !$isPast): ?>

                                <?php if ($isJoined): ?>

                                    <form method="POST">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= community_h($_SESSION['community_csrf']) ?>"
                                        >

                                        <input type="hidden" name="action" value="leave">

                                        <input
                                            type="hidden"
                                            name="group_id"
                                            value="<?= (int)$group['id'] ?>"
                                        >

                                        <button
                                            class="btn btn-sm btn-outline-green"
                                            type="submit"
                                        >
                                            Keluar kelompok
                                        </button>

                                    </form>

                                <?php elseif (!$isFull): ?>

                                    <form method="POST">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= community_h($_SESSION['community_csrf']) ?>"
                                        >

                                        <input type="hidden" name="action" value="join">

                                        <input
                                            type="hidden"
                                            name="group_id"
                                            value="<?= (int)$group['id'] ?>"
                                        >

                                        <button
                                            class="btn btn-sm btn-green"
                                            type="submit"
                                        >
                                            Gabung kelompok
                                        </button>

                                    </form>

                                <?php endif; ?>

                            <?php endif; ?>

                        </div>
                    </div>

                </article>

            </div>

        <?php endforeach; ?>

    </div>

<?php endif; ?>

<?php require 'includes/footer.php'; ?>
