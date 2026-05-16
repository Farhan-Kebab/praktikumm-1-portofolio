<?php
session_start();

$bootswatchCss = 'https://cdn.jsdelivr.net/npm/bootswatch@5.3.2/dist/lux/bootstrap.min.css';
$bootstrapIcons = 'https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css';

function h($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$auth = $_SESSION['user'] ?? null;

$action = $_GET['action'] ?? null;
$page = $_GET['page'] ?? 'home';
require 'config.php'; // Hubungkan ke database

$defaultUsers = [
    ['admin', '54321', 'admin'],
    ['user', '12345', 'mahasiswa'],
];

try {
    $checkUser = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
    $insertUser = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    foreach ($defaultUsers as $userData) {
        [$username, $password, $role] = $userData;
        $checkUser->execute([$username]);
        if ($checkUser->fetchColumn() == 0) {
            $insertUser->execute([$username, $password, $role]);
        }
    }
} catch (PDOException $e) {
    // Jika tabel users belum tersedia, lewati pembuatan default user.
}

function isAdmin() {
    global $auth;
    return $auth && isset($auth['role']) && $auth['role'] === 'admin';
}

function isMahasiswa() {
    global $auth;
    return $auth && isset($auth['role']) && $auth['role'] === 'mahasiswa';
}

// LOGIN
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND password = ?");
    $stmt->execute([$username, $password]);
    $user = $stmt->fetch();

    if ($user) {
        $_SESSION['user'] = ['username' => $user['username'], 'role' => $user['role']];
        $_SESSION['flash'] = 'Login berhasil!';
        header('Location: ?page=home'); exit;
    }
    $_SESSION['flash'] = 'Username atau password salah.';
    header('Location: ?page=login'); exit;
}

// SIMPAN LEVEL
if ($action === 'saveLevel' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isAdmin()) {
        $_SESSION['flash'] = 'Hanya admin yang boleh mengelola level.';
        header('Location: ?page=level'); exit;
    }
    $id = (int)$_POST['id'];
    $name = trim($_POST['name']);
    if ($id > 0) {
        $pdo->prepare("UPDATE levels SET name = ? WHERE id = ?")->execute([$name, $id]);
        $_SESSION['flash'] = 'Level berhasil diperbarui!';
    } else {
        $pdo->prepare("INSERT INTO levels (name) VALUES (?)")->execute([$name]);
        $_SESSION['flash'] = 'Level baru berhasil ditambahkan!';
    }
    header('Location: ?page=level'); exit;
}

// HAPUS LEVEL
if ($action === 'deleteLevel') {
    if (!isAdmin()) {
        $_SESSION['flash'] = 'Hanya admin yang boleh mengelola level.';
        header('Location: ?page=level'); exit;
    }
    $pdo->prepare("DELETE FROM levels WHERE id = ?")->execute([(int)$_GET['id']]);
    $_SESSION['flash'] = 'Level berhasil dihapus!';
    header('Location: ?page=level'); exit;
}

// SIMPAN STUDY
if ($action === 'saveStudy' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth) {
        $_SESSION['flash'] = 'Silakan login terlebih dahulu untuk mengelola studies.';
        header('Location: ?page=login'); exit;
    }
    $id = (int)$_POST['id'];
    $data = [$_POST['nama'], (int)$_POST['idlevel'], $_POST['keterangan'], $_POST['tahun_lulus'], $_POST['foto_sekolah']];
    if ($id > 0) {
        $pdo->prepare("UPDATE studies SET nama=?, idlevel=?, keterangan=?, tahun_lulus=?, foto_sekolah=? WHERE id=?")
            ->execute(array_merge($data, [$id]));
        $_SESSION['flash'] = 'Data studies berhasil diperbarui!';
    } else {
        $pdo->prepare("INSERT INTO studies (nama, idlevel, keterangan, tahun_lulus, foto_sekolah) VALUES (?,?,?,?,?)")
            ->execute($data);
        $_SESSION['flash'] = 'Data studies baru berhasil ditambahkan!';
    }
    header('Location: ?page=studies'); exit;
}

// HAPUS STUDY
if ($action === 'deleteStudy') {
    if (!$auth) {
        $_SESSION['flash'] = 'Silakan login terlebih dahulu untuk mengelola studies.';
        header('Location: ?page=login'); exit;
    }
    $pdo->prepare("DELETE FROM studies WHERE id = ?")->execute([(int)$_GET['id']]);
    $_SESSION['flash'] = 'Data studies berhasil dihapus!';
    header('Location: ?page=studies'); exit;
}

// AMBIL DATA UNTUK DITAMPILKAN
$levels = [];
foreach ($pdo->query("SELECT * FROM levels")->fetchAll(PDO::FETCH_ASSOC) as $level) {
    $levels[$level['id']] = $level;
}
$studies = $pdo->query("SELECT * FROM studies")->fetchAll(PDO::FETCH_ASSOC);

// EDITING LOGIC
$editingLevel = null;
if ($page === 'level' && isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM levels WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editingLevel = $stmt->fetch();
}

$editingStudy = null;
if ($page === 'studies' && isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM studies WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editingStudy = $stmt->fetch();
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($action === 'logout') {
    unset($_SESSION['user']);
    $_SESSION['flash'] = 'Anda berhasil logout.';
    header('Location: ?page=home');
    exit;
}

$editingLevel = null;
if ($page === 'level' && isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM levels WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editingLevel = $stmt->fetch();
}

$editingStudy = null;
if ($page === 'studies' && isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM studies WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editingStudy = $stmt->fetch();
}

function pageTitle($page) {
    return match ($page) {
        'about' => 'About Me',
        'contact' => 'Contact Me',
        'level' => 'Level CRUD',
        'studies' => 'Studies CRUD',
        'login' => 'Login',
        default => 'Home',
    };
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Tugas 1 - Personal Home Page</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= $bootstrapIcons ?>">
    <style>
        :root {
            --p5-black: #0c0c12;
            --p5-card: #14141f;
            --p5-red: #c30020;
            --p5-red-dark: #930117;
            --p5-white: #f4f4f7;
            --p5-gold: #ffcd33;
        }

        body {
            background: radial-gradient(circle at top, #1e1e29 0%, #0a0a11 50%, #030305 100%);
            color: var(--p5-white);
        }

        a {
            color: var(--p5-red);
        }

        a:hover {
            color: var(--p5-gold);
        }

        .navbar {
            background-color: #0a0a10 !important;
            border-bottom: 4px solid var(--p5-red);
        }

        .navbar-brand,
        .navbar-nav .nav-link {
            color: var(--p5-white) !important;
        }

        .navbar-nav .nav-link.active,
        .navbar-nav .nav-link:hover {
            color: var(--p5-red) !important;
        }

        .text-primary { color: var(--p5-red) !important; }
        .text-success { color: var(--p5-red) !important; }
        .text-info { color: var(--p5-gold) !important; }
        .text-warning { color: var(--p5-gold) !important; }
        .text-danger { color: var(--p5-red) !important; }

        .card,
        .accordion-button,
        .table,
        .list-group-item,
        .alert,
        footer {
            background-color: var(--p5-card) !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
            color: var(--p5-white) !important;
        }

        .card-header {
            background-color: #12121c !important;
            color: var(--p5-white) !important;
        }

        .card-body,
        .accordion-body {
            background-color: transparent !important;
        }

        .list-group-item {
            background-color: #0e0e18 !important;
            border-color: rgba(255, 255, 255, 0.05) !important;
            color: var(--p5-white) !important;
        }

        .list-group-item.active {
            background-color: var(--p5-red) !important;
            border-color: var(--p5-red) !important;
            color: #fff !important;
        }

        .btn-primary,
        .btn-success,
        .btn-info,
        .btn-secondary,
        .btn-danger {
            background-color: var(--p5-red) !important;
            border-color: var(--p5-red) !important;
            color: #fff !important;
        }

        .btn-primary:hover,
        .btn-success:hover,
        .btn-info:hover,
        .btn-secondary:hover,
        .btn-danger:hover {
            background-color: var(--p5-red-dark) !important;
            border-color: var(--p5-red-dark) !important;
            color: #fff !important;
        }

        .btn-outline-primary,
        .btn-outline-success,
        .btn-outline-info,
        .btn-outline-secondary,
        .btn-outline-danger {
            color: var(--p5-white) !important;
            border-color: var(--p5-white) !important;
        }

        .btn-outline-primary:hover,
        .btn-outline-success:hover,
        .btn-outline-info:hover,
        .btn-outline-secondary:hover,
        .btn-outline-danger:hover {
            background-color: rgba(195, 0, 32, 0.14) !important;
            color: var(--p5-red) !important;
            border-color: var(--p5-red) !important;
        }

        .alert-info {
            background-color: rgba(195, 0, 32, 0.16) !important;
            border-color: rgba(195, 0, 32, 0.32) !important;
            color: var(--p5-white) !important;
        }

        .alert-warning {
            background-color: rgba(255, 205, 51, 0.12) !important;
            border-color: rgba(255, 205, 51, 0.28) !important;
            color: var(--p5-white) !important;
        }

        .alert-secondary {
            background-color: rgba(255, 255, 255, 0.06) !important;
            border-color: rgba(255, 255, 255, 0.12) !important;
            color: var(--p5-white) !important;
        }

        .table-primary {
            background-color: var(--p5-red) !important;
            color: #fff !important;
        }

        .table-striped > tbody > tr:nth-of-type(odd) {
            --bs-table-accent-bg: rgba(255, 255, 255, 0.02) !important;
        }

        .table-hover > tbody > tr:hover {
            background-color: rgba(195, 0, 32, 0.16) !important;
        }

        /* Styling tombol Edit dan Hapus di table */
        table .btn-outline-primary,
        table .btn-outline-danger {
            background-color: #000000 !important;
            color: var(--p5-white) !important;
            border-color: #333333 !important;
        }

        table .btn-outline-primary:hover,
        table .btn-outline-danger:hover {
            background-color: var(--p5-red) !important;
            color: #fff !important;
            border-color: var(--p5-red) !important;
        }

        .accordion-button {
            background-color: #12121c !important;
            color: var(--p5-white) !important;
        }

        .accordion-button:not(.collapsed) {
            background-color: var(--p5-red) !important;
            color: #fff !important;
        }

        .carousel-item img {
            max-height: 360px;
            object-fit: cover;
            width: 100%;
            filter: saturate(1.2) brightness(0.72);
        }

        .carousel-caption {
            background: rgba(10, 10, 14, 0.78);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }

        footer {
            background-color: #12121c !important;
            border-top: 1px solid rgba(255, 255, 255, 0.12) !important;
            color: var(--p5-white) !important;
        }

        footer .alert {
            background-color: rgba(255, 255, 255, 0.08) !important;
            border-color: rgba(255, 255, 255, 0.16) !important;
            color: var(--p5-white) !important;
        }

        .profile-img {
            max-width: 220px;
            border: 1px solid rgba(255, 255, 255, 0.10);
        }

        .sidebar-card {
            min-height: 420px;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand" href="?page=home">Personal Home</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarContent">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link <?= $page === 'home' ? 'active' : '' ?>" href="?page=home">Home</a></li>
                <li class="nav-item"><a class="nav-link <?= $page === 'about' ? 'active' : '' ?>" href="?page=about">About Me</a></li>
                <li class="nav-item"><a class="nav-link <?= $page === 'contact' ? 'active' : '' ?>" href="?page=contact">Contact Me</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= in_array($page, ['level', 'studies']) ? 'active' : '' ?>" href="#" role="button" data-bs-toggle="dropdown">My Studies</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="?page=level">Level</a></li>
                        <li><a class="dropdown-item" href="?page=studies">Studies</a></li>
                    </ul>
                </li>
            </ul>
            <ul class="navbar-nav mb-2 mb-lg-0">
                <?php if (!$auth): ?>
                    <li class="nav-item"><a class="nav-link <?= $page === 'login' ? 'active' : '' ?>" href="?page=login">Login</a></li>
                <?php else: ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userMenu" data-bs-toggle="dropdown"><?= h($auth['username']) ?> <span class="badge bg-warning text-dark"><?= h($auth['role']) ?></span></a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                            <li><a class="dropdown-item" href="?page=home">Home</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="?action=logout">Logout</a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<div class="container mt-4">
    <?php if ($flash): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <?= h($flash) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php include 'header.php'; ?>
    <div class="row">
        <div class="col-lg-3 mb-4"><?php include 'sidebar.php'; ?></div>
        <div class="col-lg-9"><?php include 'main.php'; ?></div>
    </div>
</div>
<?php include 'footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
