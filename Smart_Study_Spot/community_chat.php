<?php
require_once __DIR__ . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['user'];
$userId = (int)($user['id'] ?? 0);
$role = $user['role'] ?? '';

if ($userId <= 0) {
    exit('Data akun tidak valid. Silakan keluar lalu masuk kembali.');
}

if (!in_array($role, ['student', 'owner', 'admin'], true)) {
    http_response_code(403);
    exit('Akses ditolak.');
}

if (empty($_SESSION['community_chat_csrf'])) {
    $_SESSION['community_chat_csrf'] = bin2hex(random_bytes(32));
}

function chat_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Terima kedua format URL: ?id=123 dan ?group_id=123.
$groupId = (int)(
    $_GET['group_id']
    ?? $_GET['id']
    ?? $_POST['group_id']
    ?? 0
);

if ($groupId <= 0) {
    http_response_code(404);
    exit('Komunitas tidak ditemukan.');
}

/*
 * Akses chat:
 * - Owner dapat membuka komunitas yang dibuatnya sendiri.
 * - Student dapat membuka komunitas jika sudah menjadi anggota.
 * - Admin dapat melihat seluruh komunitas.
 */
$access = $pdo->prepare(" 
    SELECT
        g.*,
        u.name AS owner_name,
        EXISTS(
            SELECT 1
            FROM study_group_members m
            WHERE m.group_id = g.id AND m.user_id = ?
        ) AS is_member
    FROM study_groups g
    JOIN users u ON u.id = g.user_id
    WHERE g.id = ?
");
$access->execute([$userId, $groupId]);
$group = $access->fetch();

if (!$group) {
    http_response_code(404);
    exit('Komunitas tidak ditemukan.');
}

$isOwner = (int)$group['user_id'] === $userId;
$isMember = (int)$group['is_member'] === 1;
$canAccess = $isOwner || $isMember || $role === 'admin';

if (!$canAccess) {
    http_response_code(403);
    exit('Akses tidak diizinkan. Kamu belum bergabung dengan komunitas ini.');
}

// Menyimpan pesan terakhir yang sudah dibaca oleh pengguna.
function chat_mark_read(PDO $pdo, int $groupId, int $userId, int $messageId): void
{
    $stmt = $pdo->prepare(" 
        INSERT INTO study_group_message_reads
            (group_id, user_id, last_read_message_id)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE
            last_read_message_id = GREATEST(last_read_message_id, VALUES(last_read_message_id))
    ");
    $stmt->execute([$groupId, $userId, $messageId]);
}

// Endpoint untuk mengambil pesan baru secara otomatis.
if (($_GET['action'] ?? '') === 'poll') {
    header('Content-Type: application/json; charset=utf-8');

    $afterId = max(0, (int)($_GET['after_id'] ?? 0));

    $stmt = $pdo->prepare(" 
        SELECT
            m.id,
            m.user_id,
            m.message,
            m.created_at,
            u.name AS sender_name,
            u.role AS sender_role
        FROM study_group_messages m
        JOIN users u ON u.id = m.user_id
        WHERE m.group_id = ? AND m.id > ?
        ORDER BY m.id ASC
        LIMIT 100
    ");
    $stmt->execute([$groupId, $afterId]);
    $messages = $stmt->fetchAll();

    $latestStmt = $pdo->prepare(
        'SELECT COALESCE(MAX(id), 0) FROM study_group_messages WHERE group_id = ?'
    );
    $latestStmt->execute([$groupId]);
    $latestId = (int)$latestStmt->fetchColumn();

    // Membuka chat berarti pesan terbaru pada grup ini sudah dilihat.
    chat_mark_read($pdo, $groupId, $userId, $latestId);

    echo json_encode(
        [
            'messages' => $messages,
            'latest_id' => $latestId
        ],
        JSON_UNESCAPED_UNICODE
        | JSON_HEX_TAG
        | JSON_HEX_APOS
        | JSON_HEX_AMP
        | JSON_HEX_QUOT
    );
    exit;
}

$error = '';

// Mengirim pesan baru.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['community_chat_csrf'], $csrf)) {
        $error = 'Permintaan tidak valid. Muat ulang halaman lalu coba kembali.';
    } else {
        $message = trim($_POST['message']);

        if ($message === '') {
            $error = 'Pesan tidak boleh kosong.';
        } elseif (mb_strlen($message) > 2000) {
            $error = 'Pesan maksimal 2.000 karakter.';
        } else {
            $insert = $pdo->prepare(" 
                INSERT INTO study_group_messages (group_id, user_id, message)
                VALUES (?, ?, ?)
            ");
            $insert->execute([$groupId, $userId, $message]);

            // Pola redirect mencegah pesan terkirim ulang saat halaman di-refresh.
            header('Location: community_chat.php?id=' . $groupId);
            exit;
        }
    }
}

// Ambil maksimal 100 pesan terakhir untuk tampilan awal.
$messagesStmt = $pdo->prepare(" 
    SELECT
        m.id,
        m.user_id,
        m.message,
        m.created_at,
        u.name AS sender_name,
        u.role AS sender_role
    FROM study_group_messages m
    JOIN users u ON u.id = m.user_id
    WHERE m.group_id = ?
    ORDER BY m.id DESC
    LIMIT 100
");
$messagesStmt->execute([$groupId]);
$messages = array_reverse($messagesStmt->fetchAll());

$lastMessageId = 0;
foreach ($messages as $messageRow) {
    $lastMessageId = max($lastMessageId, (int)$messageRow['id']);
}

$maxStmt = $pdo->prepare(
    'SELECT COALESCE(MAX(id), 0) FROM study_group_messages WHERE group_id = ?'
);
$maxStmt->execute([$groupId]);
chat_mark_read($pdo, $groupId, $userId, (int)$maxStmt->fetchColumn());

// Daftar anggota. Pembuat grup ditampilkan terpisah sebagai Owner.
$membersStmt = $pdo->prepare(" 
    SELECT u.id, u.name
    FROM study_group_members m
    JOIN users u ON u.id = m.user_id
    WHERE m.group_id = ?
    ORDER BY u.name ASC
");
$membersStmt->execute([$groupId]);
$members = $membersStmt->fetchAll();

$pageTitle = 'Chat Komunitas';
require __DIR__ . '/includes/header.php';
?>

<style>
.chat-wrap{max-width:1050px;margin:32px auto}
.chat-panel{background:#fffdf8;border:1px solid #e7e3d8;border-radius:18px;overflow:hidden}
.chat-head{background:#e9f0e5;padding:22px}
.chat-body{height:440px;overflow-y:auto;padding:22px;background:#fbfaf6}
.chat-message{max-width:78%;padding:11px 15px;border-radius:15px;margin:0 0 13px;background:#fff;border:1px solid #ece8df;overflow-wrap:anywhere}
.chat-message.mine{margin-left:auto;background:#e7f0e3;border-color:#d9e6d4}
.chat-meta{font-size:12px;color:#788071;margin-bottom:5px}
.chat-text{white-space:pre-wrap}
.chat-compose{padding:16px;background:#fff;border-top:1px solid #eee}
.member-panel{background:#fffdf8;border:1px solid #e7e3d8;border-radius:18px;padding:20px}
.chat-empty{color:#7b8176;text-align:center;padding:70px 10px}
.chat-role{font-size:11px;background:#eef3e9;color:#456747;padding:3px 8px;border-radius:20px}
@media(max-width:576px){.chat-message{max-width:92%}.chat-body{height:55vh;padding:14px}}
</style>

<div class="container chat-wrap">
    <div class="mb-3">
        <a href="community.php" class="text-decoration-none">&larr; Kembali ke komunitas</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="chat-panel">
                <div class="chat-head">
                    <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                        <div>
                            <h4 class="mb-1"><?= chat_h($group['title']) ?></h4>
                            <div class="text-muted small">
                                <?= chat_h($group['subject'] ?? 'Komunitas belajar') ?>
                                <?= !empty($group['location']) ? ' · ' . chat_h($group['location']) : '' ?>
                            </div>
                            <div class="small mt-2">
                                Dibuat oleh <strong><?= chat_h($group['owner_name']) ?></strong>
                            </div>
                        </div>
                        <?php if ($isOwner): ?>
                            <span class="chat-role">Owner komunitas</span>
                        <?php elseif ($role === 'admin'): ?>
                            <span class="chat-role">Admin</span>
                        <?php else: ?>
                            <span class="chat-role">Anggota</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="chat-body" id="chatMessages" aria-live="polite">
                    <?php if (!$messages): ?>
                        <div class="chat-empty" id="emptyMessage">
                            Belum ada pesan. Mulai percakapan di sini!
                        </div>
                    <?php endif; ?>

                    <?php foreach ($messages as $m): ?>
                        <?php $mine = (int)$m['user_id'] === $userId; ?>
                        <div class="chat-message <?= $mine ? 'mine' : '' ?>"
                             data-message-id="<?= (int)$m['id'] ?>">
                            <div class="chat-meta">
                                <strong><?= chat_h($m['sender_name']) ?></strong>
                                · <?= chat_h(date('d/m/Y H:i', strtotime($m['created_at']))) ?>
                            </div>
                            <div class="chat-text"><?= chat_h($m['message']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <form method="post" class="chat-compose">
                    <input type="hidden" name="group_id" value="<?= $groupId ?>">
                    <input type="hidden" name="csrf_token"
                           value="<?= chat_h($_SESSION['community_chat_csrf']) ?>">

                    <div class="input-group">
                        <textarea
                            class="form-control"
                            name="message"
                            rows="2"
                            maxlength="2000"
                            placeholder="Tulis pesan untuk komunitas..."
                            required
                        ></textarea>
                        <button class="btn btn-success px-4" type="submit">Kirim</button>
                    </div>

                    <?php if ($error): ?>
                        <div class="text-danger small mt-2"><?= chat_h($error) ?></div>
                    <?php endif; ?>
                </form>
            </section>
        </div>

        <div class="col-lg-4">
            <aside class="member-panel">
                <h5 class="mb-3">Anggota komunitas</h5>

                <div class="small mb-2">
                    <strong><?= chat_h($group['owner_name']) ?></strong>
                    <span class="text-muted">(Owner)</span>
                </div>

                <?php
                $otherMemberCount = 0;
                foreach ($members as $member):
                    if ((int)$member['id'] === (int)$group['user_id']) {
                        continue;
                    }
                    $otherMemberCount++;
                ?>
                    <div class="py-2 border-top small"><?= chat_h($member['name']) ?></div>
                <?php endforeach; ?>

                <?php if ($otherMemberCount === 0): ?>
                    <div class="text-muted small">Belum ada anggota lain.</div>
                <?php endif; ?>

                <div class="text-muted small mt-3">
                    Pesan diperbarui otomatis setiap 4 detik selama halaman chat terbuka.
                </div>
            </aside>
        </div>
    </div>
</div>

<script>
(() => {
    const box = document.getElementById('chatMessages');
    if (!box) return;

    let lastId = <?= (int)$lastMessageId ?>;
    const currentUserId = <?= $userId ?>;
    const endpoint = 'community_chat.php?group_id=<?= $groupId ?>&action=poll&after_id=';

    function addMessage(message) {
        const id = Number(message.id);
        if (!id || box.querySelector('[data-message-id="' + id + '"]')) return;

        const empty = document.getElementById('emptyMessage');
        if (empty) empty.remove();

        const item = document.createElement('div');
        item.className = 'chat-message' + (Number(message.user_id) === currentUserId ? ' mine' : '');
        item.dataset.messageId = String(id);

        const meta = document.createElement('div');
        meta.className = 'chat-meta';

        const name = document.createElement('strong');
        name.textContent = message.sender_name || 'Pengguna';
        meta.appendChild(name);

        const dateText = message.created_at
            ? new Date(String(message.created_at).replace(' ', 'T')).toLocaleString('id-ID')
            : '';
        meta.append(' · ' + dateText);

        const body = document.createElement('div');
        body.className = 'chat-text';
        body.textContent = message.message || '';

        item.append(meta, body);
        box.appendChild(item);
    }

    async function pollMessages() {
        try {
            const response = await fetch(endpoint + lastId, {
                method: 'GET',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                cache: 'no-store'
            });

            if (!response.ok) return;

            const data = await response.json();
            const newMessages = data.messages || [];

            newMessages.forEach(addMessage);
            lastId = Math.max(lastId, Number(data.latest_id || 0));

            if (newMessages.length > 0) {
                box.scrollTop = box.scrollHeight;
            }
        } catch (error) {
            // Jika koneksi sementara gagal, polling berikutnya akan mencoba lagi.
        }
    }

    box.scrollTop = box.scrollHeight;
    window.setInterval(pollMessages, 4000);
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
