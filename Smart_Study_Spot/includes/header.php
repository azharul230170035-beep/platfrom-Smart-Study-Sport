
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $pageTitle ?? 'StudySpot';
$user = $_SESSION['user'] ?? null;

$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | StudySpot</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <!-- Google Font Nunito -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@700;800;900&display=swap"
          rel="stylesheet">

    <!-- CSS Utama -->
    <link rel="stylesheet" href="assets/style.css">

    <style>
        .navbar-studyspot {
            background: #fffdf7;
            border-bottom: 1px solid #e8eadf;
            padding: 13px 0;
        }

        /* LOGO STUDYSPOT */
        .studyspot-brand {
            display: flex;
            align-items: center;
            gap: 9px;
            text-decoration: none;
            color: #292D29;
            font-family: 'Nunito', sans-serif;
            font-size: 23px;
            font-weight: 900;
            letter-spacing: -0.8px;
            transition: .2s;
        }

        .studyspot-brand:hover {
            opacity: .85;
        }

        .studyspot-brand .brand-study {
            color: #292D29;
        }

        .studyspot-brand .brand-spot {
            color: #668B68;
            margin-left: -9px;
        }

        .studyspot-logo {
            width: 38px;
            height: 38px;
            flex-shrink: 0;
        }

        .navbar-studyspot .nav-link {
            color: #526454;
            font-weight: 500;
            padding: 9px 12px;
            border-radius: 9px;
            transition: .2s;
        }

        .navbar-studyspot .nav-link:hover,
        .navbar-studyspot .nav-link.active {
            color: #294b37;
            background: #eef3e9;
        }

        .navbar-studyspot .navbar-toggler {
            border-color: #dce5d8;
        }

        .navbar-studyspot .navbar-toggler:focus {
            box-shadow: 0 0 0 .2rem rgba(69, 103, 71, .15);
        }

        .studyspot-user {
            color: #456747;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 12px;
            background: #eef3e9;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .studyspot-auth {
            border-radius: 10px;
            padding: 8px 17px;
            font-weight: 600;
        }

        .studyspot-login {
            color: #456747;
            border: 1px solid #456747;
            background: transparent;
        }

        .studyspot-login:hover {
            background: #eef3e9;
            color: #294b37;
        }

        .studyspot-register {
            color: #fff;
            background: #456747;
            border: 1px solid #456747;
        }

        .studyspot-register:hover {
            background: #294b37;
            color: #fff;
        }

        /* NOTIFIKASI */
        .notification-link {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            padding: 0 !important;
            border-radius: 50% !important;
        }

        .notification-link i {
            font-size: 20px;
        }

        #communityNotificationBadge {
            position: absolute;
            top: 0;
            right: 0;
            font-size: 10px;
            min-width: 18px;
            padding: 3px 5px;
            transform: translate(20%, -15%);
        }

        @media (max-width: 991px) {
            .navbar-studyspot .navbar-nav {
                padding-top: 12px;
            }

            .navbar-studyspot .nav-link {
                margin-bottom: 3px;
            }

            .studyspot-user {
                display: inline-flex;
                margin-top: 8px;
            }

            .notification-link {
                margin-top: 3px;
                margin-bottom: 3px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-studyspot sticky-top">
    <div class="container">

        <!-- LOGO STUDYSPOT -->
        <a class="studyspot-brand" href="index.php">

            <svg class="studyspot-logo"
                 viewBox="0 0 48 48"
                 fill="none"
                 xmlns="http://www.w3.org/2000/svg">

                <rect x="2" y="2" width="44" height="44"
                      rx="15" fill="#EAF1E5"/>

                <path d="M24 39C24 39 11 27.5 11 18.5
                         C11 11.32 16.82 6 24 6
                         C31.18 6 37 11.32 37 18.5
                         C37 27.5 24 39 24 39Z"
                      fill="#456747"/>

                <circle cx="24" cy="18.5" r="8"
                        fill="#FFFDF7"/>

                <path d="M19.5 16.5C21 15.5 22.5 15.5 24 16.5
                         C25.5 15.5 27 15.5 28.5 16.5
                         V21.5C27 20.5 25.5 20.5 24 21.5
                         C22.5 20.5 21 20.5 19.5 21.5V16.5Z"
                      stroke="#456747"
                      stroke-width="1.6"
                      stroke-linecap="round"
                      stroke-linejoin="round"/>

            </svg>

            <span class="brand-study">Study</span>
            <span class="brand-spot">Spot</span>

        </a>

        <!-- TOGGLE MOBILE -->
        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#studyspotNavbar"
                aria-controls="studyspotNavbar"
                aria-expanded="false"
                aria-label="Buka navigasi">

            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="studyspotNavbar">

            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">

                <!-- BERANDA -->
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>"
                       href="index.php">
                        Beranda
                    </a>
                </li>

                <!-- JELAJAHI -->
                <li class="nav-item">
                    <a class="nav-link"
                       href="index.php#daftar-tempat">
                        Jelajahi
                    </a>
                </li>

                <?php if ($user): ?>

                    <!-- FAVORIT KHUSUS STUDENT -->
                    <?php if (($user['role'] ?? '') === 'student'): ?>

                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'favorites.php' ? 'active' : '' ?>"
                               href="favorites.php">
                                Favorit
                            </a>
                        </li>

                    <?php endif; ?>

                    <!-- KOMUNITAS -->
                    <li class="nav-item">
                        <a class="nav-link <?= in_array($currentPage, ['community.php', 'community_chat.php'], true) ? 'active' : '' ?>"
                           href="community.php">
                            Komunitas
                        </a>
                    </li>

                    <!-- NOTIFIKASI -->
                    <li class="nav-item">
                        <a href="notifications.php"
                           class="nav-link notification-link <?= $currentPage === 'notifications.php' ? 'active' : '' ?>"
                           title="Notifikasi"
                           aria-label="Notifikasi">

                            <i class="bi bi-bell-fill"></i>

                            <span
                                id="communityNotificationBadge"
                                class="badge bg-danger rounded-pill"
                                style="display:none;"
                            >0</span>

                        </a>
                    </li>

                    <!-- DASHBOARD OWNER DAN ADMIN -->
                    <?php if (in_array($user['role'] ?? '', ['owner', 'admin'], true)): ?>

                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>"
                               href="dashboard.php">
                                Dashboard
                            </a>
                        </li>

                    <?php endif; ?>

                    <!-- PROFIL BERDASARKAN ROLE -->
                    <li class="nav-item ms-lg-2">
                        <span class="studyspot-user">

                            <i class="bi bi-person-circle"></i>

                            <?php
                            if (($user['role'] ?? '') === 'owner') {
                                echo 'Owner';
                            } elseif (($user['role'] ?? '') === 'admin') {
                                echo 'Admin';
                            } else {
                                echo htmlspecialchars(
                                    $user['name'] ?? 'Pengguna',
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                            }
                            ?>

                        </span>
                    </li>

                    <!-- KELUAR -->
                    <li class="nav-item ms-lg-2">
                        <a href="logout.php"
                           class="btn studyspot-auth studyspot-login">
                            Keluar
                        </a>
                    </li>

                <?php else: ?>

                    <!-- LOGIN -->
                    <li class="nav-item ms-lg-2">
                        <a href="login.php"
                           class="btn studyspot-auth studyspot-login">
                            Masuk
                        </a>
                    </li>

                    <!-- REGISTER -->
                    <li class="nav-item ms-lg-2">
                        <a href="register.php"
                           class="btn studyspot-auth studyspot-register">
                            Daftar
                        </a>
                    </li>

                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>

<main class="container py-4">

<?php if (!empty($_SESSION['flash'])): ?>

    <div class="alert alert-success alert-dismissible fade show"
         role="alert">

        <?= htmlspecialchars(
            $_SESSION['flash'],
            ENT_QUOTES,
            'UTF-8'
        ) ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Tutup">
        </button>

    </div>

    <?php unset($_SESSION['flash']); ?>

<?php endif; ?>
