<?php
require 'config/database.php';

$pageTitle = 'Beranda';
$q = trim($_GET['q'] ?? '');

// Ambil fasilitas yang tersedia di database
$facilityOptions = $pdo->query("
    SELECT DISTINCT name
    FROM facilities
    ORDER BY name ASC
")->fetchAll(PDO::FETCH_COLUMN);

// Pilihan suasana
$noiseOptions = ['Tenang', 'Sedang', 'Ramai'];

// Ambil pilihan fasilitas
$facility = $_GET['facility'] ?? [];
if (!is_array($facility)) {
    $facility = [$facility];
}
$facility = array_values(array_intersect(
    $facilityOptions,
    array_map('trim', $facility)
));

// Ambil pilihan suasana
$noise = $_GET['noise'] ?? [];
if (!is_array($noise)) {
    $noise = [$noise];
}
$noise = array_values(array_intersect(
    $noiseOptions,
    array_map('trim', $noise)
));

// Query tempat yang sudah disetujui
$sql = "SELECT l.*, u.name AS owner_name
        FROM locations l
        JOIN users u ON u.id = l.owner_id
        WHERE l.status = 'approved'";
$args = [];

// Pencarian nama dan alamat (mendukung sebagian kata)
if ($q !== '') {
    $sql .= " AND (l.name LIKE ? OR l.address LIKE ?)";
    $args[] = "%$q%";
    $args[] = "%$q%";
}

// Filter suasana
if (!empty($noise)) {
    $placeholders = implode(',', array_fill(0, count($noise), '?'));
    $sql .= " AND l.noise_level IN ($placeholders)";
    foreach ($noise as $n) {
        $args[] = $n;
    }
}

// Filter fasilitas
if (!empty($facility)) {
    $placeholders = implode(',', array_fill(0, count($facility), '?'));
    $sql .= " AND EXISTS (
        SELECT 1
        FROM location_facilities lf
        JOIN facilities f ON f.id = lf.facility_id
        WHERE lf.location_id = l.id
        AND f.name IN ($placeholders)
    )";
    foreach ($facility as $f) {
        $args[] = $f;
    }
}

$sql .= " ORDER BY l.name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($args);
$places = $stmt->fetchAll();

// Pastikan urutan nama tempat benar-benar A sampai Z,
// tanpa terpengaruh huruf besar/kecil atau spasi di awal nama.
usort($places, static function ($a, $b) {
    return strcasecmp(trim((string)($a['name'] ?? '')), trim((string)($b['name'] ?? '')));
});

// Data lokasi untuk peta
$mapPlaces = [];
foreach ($places as $place) {
    if (
        $place['latitude'] !== null &&
        $place['longitude'] !== null &&
        $place['latitude'] !== '' &&
        $place['longitude'] !== ''
    ) {
        $mapPlaces[] = [
            'id' => (int)$place['id'],
            'name' => $place['name'],
            'address' => $place['address'],
            'latitude' => (float)$place['latitude'],
            'longitude' => (float)$place['longitude']
        ];
    }
}

require 'includes/header.php';
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<style>
:root {
    --dark:#294b37; --green:#587b59; --green-soft:#e8f0e3;
    --cream:#faf9f2; --text:#354438; --muted:#879185; --border:#e5e9df;
}
body { background:var(--cream); color:var(--text); }
main.container { max-width:1500px; padding-top:18px !important; }
.explore-page { padding-bottom:35px; }

/* HERO */
.welcome-section {
    position:relative; display:flex; align-items:center; width:100%;
    min-height:370px; overflow:hidden; padding:40px; border-radius:22px;
    isolation:isolate; background:#edf2e7;
}
.hero-art {
    position:absolute; inset:0; width:100%; height:100%; z-index:-2;
    overflow:hidden; pointer-events:none;
}
.hero-art img {
    position:absolute; display:block; height:100%; width:auto; max-width:none;
    top:0; right:0; object-fit:contain; object-position:right center;
}
.welcome-section::before {
    content:""; position:absolute; inset:0; z-index:-1;
    background:linear-gradient(90deg,rgba(237,242,230,.98) 0%,
    rgba(237,242,230,.95) 28%,rgba(237,242,230,.75) 40%,
    rgba(237,242,230,.15) 57%,rgba(237,242,230,0) 70%);
}
.welcome-content { position:relative; z-index:2; width:53%; max-width:620px; padding:20px 0; }
.welcome-tag {
    display:inline-block; padding:7px 13px; margin-bottom:15px; border-radius:30px;
    background:#e6eddf; color:var(--green); font-size:11px; font-weight:800; letter-spacing:.8px;
}
.welcome-section h1 {
    color:var(--dark); font-size:clamp(30px,3.5vw,47px); font-weight:800;
    letter-spacing:-1.7px; line-height:1.15; margin-bottom:15px;
}
.welcome-section h1 span { color:var(--green); }
.welcome-section p { max-width:550px; color:#69756b; font-size:14px; line-height:1.8; margin:0; }

/* SEARCH */
.search-panel {
    position:relative; z-index:5; display:grid;
    grid-template-columns:minmax(180px,1.7fr) minmax(130px,.8fr) minmax(130px,.8fr) 150px;
    align-items:center; gap:0; min-height:70px; margin:25px 25px 28px;
    padding:9px 12px; background:white; border:1px solid var(--border);
    border-radius:50px; box-shadow:0 7px 22px rgba(35,67,43,.08);
}
.search-field {
    display:flex; align-items:center; gap:10px; min-width:0;
    padding:0 15px; border-right:1px solid var(--border);
}
.search-field svg {
    width:21px; height:21px; flex-shrink:0; stroke:#587b59;
    fill:none; stroke-width:2;
}
.search-field input {
    width:100%; min-width:0; height:44px; border:0; outline:0;
    background:transparent; color:var(--text); font-size:12px;
}
.search-field input::placeholder { color:#8b948b; }
.search-button {
    height:45px; border:0; border-radius:30px; background:var(--green);
    color:white; font-size:12px; font-weight:700; transition:.2s;
}
.search-button:hover { background:var(--dark); }

/* FILTER */
.filter-dropdown { position:relative; width:100%; min-width:0; }
.filter-dropdown summary {
    display:flex; justify-content:space-between; align-items:center; gap:8px;
    height:44px; cursor:pointer; list-style:none; color:var(--text); font-size:12px;
}
.filter-dropdown summary::-webkit-details-marker { display:none; }
.filter-summary-text { overflow:hidden; white-space:nowrap; text-overflow:ellipsis; }
.filter-arrow { color:var(--green); font-size:13px; }
.filter-selected-count {
    display:inline-flex; justify-content:center; align-items:center; min-width:19px;
    height:19px; padding:0 5px; border-radius:20px; background:var(--green-soft);
    color:var(--green); font-size:10px; font-weight:800;
}
.filter-options {
    position:absolute; top:calc(100% + 13px); left:-15px; z-index:1000;
    width:260px; max-height:330px; overflow-y:auto; padding:15px;
    background:white; border:1px solid var(--border); border-radius:14px;
    box-shadow:0 8px 25px rgba(35,67,43,.15);
}
.filter-options-title { margin-bottom:10px; color:var(--dark); font-size:12px; font-weight:800; }
.filter-option {
    display:flex; align-items:center; gap:9px; padding:8px 2px;
    color:var(--text); font-size:12px; cursor:pointer;
}
.filter-option input { width:16px; height:16px; accent-color:var(--green); cursor:pointer; }
.filter-option:hover { color:var(--green); }
.filter-actions {
    display:flex; justify-content:space-between; align-items:center; gap:8px;
    padding-top:12px; margin-top:8px; border-top:1px solid var(--border);
}
.filter-actions a { color:#788478; font-size:11px; text-decoration:none; }
.filter-actions button {
    padding:7px 15px; border:0; border-radius:20px; background:var(--green);
    color:white; font-size:11px; font-weight:700;
}
.filter-actions button:hover { background:var(--dark); }

/* LIST AND MAP */
.discovery-layout {
    display:grid; grid-template-columns:minmax(350px,.78fr) minmax(0,1.22fr);
    gap:20px; align-items:start;
}
.locations-panel,.map-panel {
    overflow:hidden; background:white; border:1px solid #dfe6d9; border-radius:18px;
}
.locations-header {
    display:flex; justify-content:space-between; align-items:center; gap:10px;
    padding:17px 19px; background:linear-gradient(110deg,#587b59,#6c8963); color:white;
}
.locations-heading { display:flex; align-items:center; gap:10px; }
.locations-heading svg { width:23px; height:23px; stroke:white; fill:none; stroke-width:2; }
.locations-header h2 { margin:0; font-size:17px; font-weight:800; }
.locations-header>span { font-size:11px; white-space:nowrap; }
.location-scroll {
    display:flex;
    flex-direction:column;
    gap:12px;
    padding:14px;
    background:#f7f8f3;
}
.location-item {
    display:grid;
    grid-template-columns:112px minmax(0,1fr);
    gap:14px;
    padding:13px;
    background:#fff;
    border:1px solid #e7ecdf;
    border-radius:15px;
    box-shadow:0 3px 10px rgba(48,72,48,.055);
    transition:transform .22s ease, box-shadow .22s ease, border-color .22s ease;
}
.location-item:hover {
    transform:translateY(-5px);
    border-color:#cbdcc3;
    box-shadow:0 12px 24px rgba(48,72,48,.14);
}
.location-photo,.location-photo-placeholder {
    width:112px; height:112px; border-radius:12px; object-fit:cover; background:#edf2e9;
}
.location-photo { transition:transform .25s ease; }
.location-item:hover .location-photo { transform:scale(1.035); }
.location-photo-placeholder {
    display:flex; justify-content:center; align-items:center; color:var(--green); font-size:32px;
}
.location-info { min-width:0; }
.location-type {
    display:inline-block; padding:5px 9px; margin-bottom:6px; border-radius:20px;
    background:#e8f0e3; color:#496d49; font-size:10px; font-weight:700;
}
.location-info h3 {
    font-family:'Nunito', 'Segoe UI', Arial, sans-serif;
    color:var(--dark);
    font-size:15px;
    font-weight:800;
    letter-spacing:-0.25px;
    line-height:1.4;
    margin:0 0 7px;
}
.location-address {
    display:flex; align-items:flex-start; gap:6px; color:#778277;
    font-size:10px; line-height:1.5; margin:0 0 7px;
}
.location-address svg {
    width:14px; height:14px; flex-shrink:0; stroke:var(--green); fill:none;
    stroke-width:2; margin-top:1px;
}
.location-extra { color:#879187; font-size:10px; line-height:1.6; }
.location-link {
    display:inline-block; margin-top:5px; color:var(--green);
    text-decoration:none; font-size:11px; font-weight:800;
}
.location-link:hover { color:var(--dark); }
.show-all {
    display:block; width:100%; padding:11px; margin-top:8px;
    border:1px solid #d3e0cc; border-radius:25px; background:#e7efdf;
    color:var(--dark); font-size:12px; font-weight:800;
}
.show-all:hover { background:#dce8d4; }
.location-hidden { display:none; }
.empty-places { padding:35px 15px; text-align:center; }
.empty-places h3 { color:var(--dark); font-size:15px; font-weight:800; }
.empty-places p { color:var(--muted); font-size:12px; }
.map-panel {
    display:flex; flex-direction:column; min-width:0;
    position:sticky; top:84px; align-self:start;
}
.map-topbar {
    display:flex; justify-content:space-between; align-items:center; gap:12px; padding:16px 19px;
}
.map-heading { display:flex; align-items:center; gap:11px; }
.map-heading svg { width:27px; height:27px; stroke:var(--green); fill:none; stroke-width:2; }
.map-topbar h2 { color:var(--dark); font-size:17px; font-weight:800; margin:0 0 3px; }
.map-topbar p { color:var(--muted); font-size:11px; margin:0; }
.map-live {
    padding:7px 11px; border-radius:25px; background:#e8f0e3; color:#4f754e;
    font-size:10px; font-weight:800; white-space:nowrap;
}
#studyMap { width:100%; height:570px; background:#edf1e9; z-index:1; }
.map-bottom {
    display:flex; justify-content:space-between; align-items:center; gap:10px;
    padding:12px 15px; color:#899287; font-size:10px;
}
.map-bottom a { color:var(--green); font-size:11px; font-weight:800; text-decoration:none; white-space:nowrap; }
.map-bottom a:hover { color:var(--dark); }
.study-marker { display:block; width:38px; height:46px; }
.search-status {
    display:none; padding:8px 15px; color:#718071; font-size:11px;
}
.search-status.active { display:block; }

@media (max-width:1000px) {
    .discovery-layout { grid-template-columns:minmax(300px,.85fr) minmax(0,1.15fr); }
    .location-item { grid-template-columns:90px minmax(0,1fr); gap:12px; padding:11px; }
    .location-photo,.location-photo-placeholder { width:90px; height:100px; }
    #studyMap { height:540px; }
}
@media (max-width:767px) {
    .welcome-section { min-height:490px; padding:25px 20px; align-items:flex-start; }
    .welcome-content { width:100%; max-width:100%; padding:10px 0; }
    .welcome-section h1 { font-size:31px; }
    .hero-art img {
        height:55%; width:auto; max-width:100%; top:auto; bottom:0; right:0;
        object-fit:contain; object-position:right bottom;
    }
    .welcome-section::before {
        background:linear-gradient(180deg,rgba(237,242,230,1) 0%,
        rgba(237,242,230,.97) 42%,rgba(237,242,230,.25) 72%,rgba(237,242,230,0) 100%);
    }
    .search-panel {
        grid-template-columns:1fr 1fr; gap:7px; margin:18px 0 20px;
        padding:12px; border-radius:17px;
    }
    .search-field { padding:0 8px; border:1px solid var(--border); border-radius:10px; }
    .search-field:first-child { grid-column:1/-1; }
    .search-button { grid-column:1/-1; }
    .filter-options { left:0; width:min(260px,85vw); }
    .discovery-layout { grid-template-columns:1fr; }
    .map-panel { grid-row:1; position:static; }
    #studyMap { height:370px; }
}
@media (max-width:430px) {
    .welcome-section h1 { font-size:27px; }
    .welcome-section p { font-size:12px; }
    .location-item { grid-template-columns:85px minmax(0,1fr); gap:10px; padding:10px; }
    .location-photo,.location-photo-placeholder { width:85px; height:95px; }
    .locations-header h2 { font-size:15px; }
    .map-topbar p { max-width:190px; }
    #studyMap { height:320px; }
}
</style>

<div class="explore-page">

    <!-- HERO -->
    <section class="welcome-section">
        <div class="hero-art">
            <img src="assets/hero-studyspot.png"
                 alt="Mahasiswa sedang belajar menggunakan laptop di lingkungan kampus">
        </div>
        <div class="welcome-content">
            <span class="welcome-tag">SMART STUDY SPOT</span>
            <h1>Temukan tempat terbaik<br>untuk mulai <span>fokus.</span></h1>
            <p>
                Cari ruang belajar yang nyaman, temukan fasilitas yang kamu
                butuhkan, dan jelajahi berbagai lokasi belajar di sekitar
                Lhokseumawe.
            </p>
        </div>
    </section>

    <!-- SEARCH AND FILTER -->
    <form method="get" class="search-panel" id="searchForm">

        <!-- PENCARIAN -->
        <div class="search-field">
            <svg viewBox="0 0 24 24">
                <circle cx="10.8" cy="10.8" r="7.2"/>
                <path d="m16 16 5 5"/>
            </svg>
            <input type="text" name="q" id="searchInput"
                   placeholder="Cari tempat belajar..."
                   value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>"
                   autocomplete="off">
        </div>

        <!-- FILTER FASILITAS -->
        <div class="search-field">
            <svg viewBox="0 0 24 24">
                <path d="M12 3 14.7 8.5 21 9.4 16.5 13.8 17.6 20 12 17 6.4 20 7.5 13.8 3 9.4 9.3 8.5Z"/>
            </svg>
            <details class="filter-dropdown">
                <summary>
                    <span class="filter-summary-text">
                        <?= !empty($facility) ? count($facility) . ' fasilitas dipilih' : 'Semua Fasilitas' ?>
                    </span>
                    <?php if (!empty($facility)): ?>
                        <span class="filter-selected-count"><?= count($facility) ?></span>
                    <?php endif; ?>
                    <span class="filter-arrow">⌄</span>
                </summary>
                <div class="filter-options">
                    <div class="filter-options-title">Fasilitas tempat</div>
                    <?php foreach ($facilityOptions as $f): ?>
                        <label class="filter-option">
                            <input type="checkbox" name="facility[]"
                                   value="<?= htmlspecialchars($f, ENT_QUOTES, 'UTF-8') ?>"
                                   <?= in_array($f, $facility, true) ? 'checked' : '' ?>>
                            <?= htmlspecialchars($f, ENT_QUOTES, 'UTF-8') ?>
                        </label>
                    <?php endforeach; ?>
                    <?php if (empty($facilityOptions)): ?>
                        <p class="text-muted small">Belum ada fasilitas tersedia.</p>
                    <?php endif; ?>
                    <div class="filter-actions">
                        <a href="index.php">Reset pilihan</a>
                        <button type="submit">Terapkan</button>
                    </div>
                </div>
            </details>
        </div>

        <!-- FILTER SUASANA -->
        <div class="search-field">
            <svg viewBox="0 0 24 24">
                <path d="M3 10v4h4l5 4V6l-5 4H3Z"/>
                <path d="M16 9a5 5 0 0 1 0 6"/>
                <path d="M18.5 5.5a9 9 0 0 1 0 13"/>
            </svg>
            <details class="filter-dropdown">
                <summary>
                    <span class="filter-summary-text">
                        <?= !empty($noise) ? count($noise) . ' suasana dipilih' : 'Semua Suasana' ?>
                    </span>
                    <?php if (!empty($noise)): ?>
                        <span class="filter-selected-count"><?= count($noise) ?></span>
                    <?php endif; ?>
                    <span class="filter-arrow">⌄</span>
                </summary>
                <div class="filter-options">
                    <div class="filter-options-title">Pilih suasana</div>
                    <?php foreach ($noiseOptions as $n): ?>
                        <label class="filter-option">
                            <input type="checkbox" name="noise[]"
                                   value="<?= htmlspecialchars($n, ENT_QUOTES, 'UTF-8') ?>"
                                   <?= in_array($n, $noise, true) ? 'checked' : '' ?>>
                            <?= htmlspecialchars($n, ENT_QUOTES, 'UTF-8') ?>
                        </label>
                    <?php endforeach; ?>
                    <div class="filter-actions">
                        <a href="index.php">Reset pilihan</a>
                        <button type="submit">Terapkan</button>
                    </div>
                </div>
            </details>
        </div>

        <button type="submit" class="search-button">⌕ &nbsp; Cari</button>
    </form>

    <!-- LOCATION LIST AND MAP -->
    <section class="discovery-layout">

        <!-- LOCATION LIST -->
        <div class="locations-panel" id="daftar-tempat">
            <div class="locations-header">
                <div class="locations-heading">
                    <svg viewBox="0 0 24 24">
                        <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/>
                        <circle cx="12" cy="10" r="2.5"/>
                    </svg>
                    <h2>Daftar Tempat</h2>
                </div>
                <span><?= count($places) ?> lokasi ditemukan</span>
            </div>

            <div class="search-status" id="searchStatus">Memperbarui hasil pencarian...</div>

            <div class="location-scroll">
                <?php if ($places): ?>
                    <?php foreach ($places as $i => $p): ?>
                        <?php
                        $photoPath = !empty($p['photo'])
                            ? 'uploads/' . basename($p['photo'])
                            : '';

                        if (
                            $photoPath === '' &&
                            $p['name'] === 'Gedung Perpustakaan dan Pusat Kegiatan Mahasiswa UNIMAL'
                        ) {
                            $photoPath = 'uploads/perpustakaan_unimal_bi.jpg';
                        }
                        ?>
                        <article class="location-item <?= $i >= 3 ? 'location-hidden' : '' ?>">
                            <div>
                                <?php if ($photoPath !== ''): ?>
                                    <img src="<?= htmlspecialchars($photoPath, ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8') ?>"
                                         class="location-photo" loading="lazy">
                                <?php else: ?>
                                    <div class="location-photo-placeholder">⌂</div>
                                <?php endif; ?>
                            </div>

                            <div class="location-info">
                                <span class="location-type">
                                    <?= htmlspecialchars($p['access_type'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <h3><?= htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p class="location-address">
                                    <svg viewBox="0 0 24 24">
                                        <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/>
                                        <circle cx="12" cy="10" r="2.5"/>
                                    </svg>
                                    <?= htmlspecialchars($p['address'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <div class="location-extra">
                                    <?= htmlspecialchars($p['noise_level'], ENT_QUOTES, 'UTF-8') ?>
                                    ·
                                    <?= htmlspecialchars($p['opening_time'], ENT_QUOTES, 'UTF-8') ?>
                                    – <?= htmlspecialchars($p['closing_time'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <a class="location-link" href="detail.php?id=<?= (int)$p['id'] ?>">
                                    Lihat Detail
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>

                    <?php if (count($places) > 3): ?>
                        <button type="button" class="show-all" id="showAllBtn"
                                onclick="showAllPlaces()">
                            Lihat Semua Tempat →
                        </button>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="empty-places">
                        <h3>Tempat belum ditemukan</h3>
                        <p>Coba ubah kata kunci atau filter pencarian.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- MAP -->
        <div class="map-panel">
            <div class="map-topbar">
                <div class="map-heading">
                    <svg viewBox="0 0 24 24">
                        <path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3Z"/>
                        <path d="M9 3v15 M15 6v15"/>
                    </svg>
                    <div>
                        <h2>Jelajahi Peta</h2>
                        <p>Lihat persebaran tempat belajar di sekitar Lhokseumawe</p>
                    </div>
                </div>
                <span class="map-live">● Peta interaktif</span>
            </div>
            <div id="studyMap"></div>
            <div class="map-bottom">
                <span>Geser dan perbesar peta untuk menjelajahi lokasi.</span>
                <a id="largeMapLink" href="https://www.openstreetmap.org/"
                   target="_blank" rel="noopener">
                    Lihat Peta Lebih Besar →
                </a>
            </div>
        </div>
    </section>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<!-- Data lokasi untuk peta; elemen ini juga dibaca saat Live Search -->
<script type="application/json" id="mapPlacesData"><?= json_encode(
    $mapPlaces,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?></script>

<script>
// ===============================
// PETA
// ===============================
let mapPlaces = JSON.parse(document.getElementById('mapPlacesData').textContent || '[]');

const map = L.map('studyMap').setView([5.1801, 97.1507], 13);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap'
}).addTo(map);

const greenIcon = L.divIcon({
    className: 'study-marker',
    html: `
        <svg width="38" height="46" viewBox="0 0 38 46"
             xmlns="http://www.w3.org/2000/svg">
            <path
                d="M19 44C15 37 3 25 3 17A16 16 0 1 1 35 17C35 25 23 37 19 44Z"
                fill="#36744c" stroke="white" stroke-width="2.5"/>
            <circle cx="19" cy="17" r="6" fill="white"/>
        </svg>
    `,
    iconSize: [38, 46],
    iconAnchor: [19, 44],
    popupAnchor: [0, -42]
});

let markers = [];

function renderMapMarkers(places) {
    markers.forEach(function(marker) {
        map.removeLayer(marker);
    });
    markers = [];

    places.forEach(function(place) {
        const marker = L.marker(
            [place.latitude, place.longitude],
            { icon: greenIcon }
        ).addTo(map);

        const popup = document.createElement('div');
        const title = document.createElement('strong');
        title.textContent = place.name;

        const address = document.createElement('p');
        address.textContent = place.address;
        address.style.margin = '6px 0';

        const link = document.createElement('a');
        link.textContent = 'Lihat detail →';
        link.href = 'detail.php?id=' + encodeURIComponent(place.id);

        popup.appendChild(title);
        popup.appendChild(address);
        popup.appendChild(link);
        marker.bindPopup(popup);
        markers.push(marker);
    });

    if (markers.length > 0) {
        const group = L.featureGroup(markers);
        map.fitBounds(group.getBounds().pad(0.15));
    }
}

renderMapMarkers(mapPlaces);

function showAllPlaces() {
    document.querySelectorAll('.location-hidden').forEach(function(item) {
        item.classList.remove('location-hidden');
    });

    const button = document.getElementById('showAllBtn');
    if (button) button.style.display = 'none';
}

function updateLargeMapLink() {
    const center = map.getCenter();
    document.getElementById('largeMapLink').href =
        'https://www.openstreetmap.org/?mlat=' + center.lat +
        '&mlon=' + center.lng +
        '#map=15/' + center.lat + '/' + center.lng;
}
updateLargeMapLink();
map.on('moveend', updateLargeMapLink);


// ===============================
// LIVE SEARCH TANPA RELOAD HALAMAN
// ===============================
const searchForm = document.getElementById('searchForm');
const searchInput = document.getElementById('searchInput');
let searchTimeout = null;
let activeSearchController = null;

function updateSearchResults() {
    if (!searchForm) return;

    if (activeSearchController) {
        activeSearchController.abort();
    }

    activeSearchController = new AbortController();

    const params = new URLSearchParams(new FormData(searchForm));
    const requestUrl = new URL(window.location.href);
    requestUrl.search = params.toString();

    const status = document.getElementById('searchStatus');
    if (status) {
        status.textContent = 'Memperbarui hasil pencarian...';
        status.classList.add('active');
    }

    fetch(requestUrl.toString(), {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        signal: activeSearchController.signal
    })
    .then(function(response) {
        if (!response.ok) {
            throw new Error('Pencarian tidak berhasil.');
        }
        return response.text();
    })
    .then(function(html) {
        const parser = new DOMParser();
        const resultDocument = parser.parseFromString(html, 'text/html');

        const newPanel = resultDocument.querySelector('#daftar-tempat');
        const currentPanel = document.querySelector('#daftar-tempat');

        if (newPanel && currentPanel) {
            currentPanel.replaceWith(newPanel);
        }

        const newMapData = resultDocument.getElementById('mapPlacesData');

        if (newMapData) {
            try {
                mapPlaces = JSON.parse(newMapData.textContent || '[]');
                renderMapMarkers(mapPlaces);
            } catch (error) {
                console.error('Data peta tidak dapat dibaca:', error);
            }
        }

        // Perbarui alamat halaman tanpa reload.
        window.history.replaceState({}, '', requestUrl.toString());
    })
    .catch(function(error) {
        if (error.name !== 'AbortError') {
            console.error('Live Search:', error);
        }
    });
}

if (searchInput) {
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);

        // Tunggu sebentar agar pencarian tidak dikirim pada setiap ketukan.
        searchTimeout = setTimeout(updateSearchResults, 350);
    });
}

// Form tetap dapat digunakan dengan tombol Cari atau Enter.
if (searchForm) {
    searchForm.addEventListener('submit', function(event) {
        event.preventDefault();
        clearTimeout(searchTimeout);
        updateSearchResults();
    });
}

// Terapkan filter secara langsung ketika checkbox berubah.
document.querySelectorAll(
    '.filter-dropdown input[type="checkbox"]'
).forEach(function(checkbox) {
    checkbox.addEventListener('change', function() {
        clearTimeout(searchTimeout);
        updateSearchResults();
    });
});
</script>

<?php require 'includes/footer.php'; ?>
