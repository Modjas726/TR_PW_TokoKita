
<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION['id'];
$pesan = '';
$error = '';

// Proses update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($nama === '' || $email === '') {
        $error = 'Nama dan email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        // Periksa email agar tidak digunakan user lain
        $stmt = $conn->prepare("
            SELECT id FROM users
            WHERE email = ? AND id != ?
        ");
        $stmt->bind_param("si", $email, $user_id);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Email sudah digunakan oleh akun lain.';
        } else {
            $stmt = $conn->prepare("
                UPDATE users
                SET nama = ?, email = ?, no_hp = ?, alamat = ?
                WHERE id = ?
            ");
            $stmt->bind_param(
                "ssssi",
                $nama,
                $email,
                $no_hp,
                $alamat,
                $user_id
            );

            if ($stmt->execute()) {
                $_SESSION['nama'] = $nama;
                $_SESSION['email'] = $email;
                $pesan = 'Profil berhasil diperbarui.';
            } else {
                $error = 'Gagal memperbarui profil.';
            }
        }
    }
}

// Ambil data profil
$stmt = $conn->prepare("
    SELECT id, nama, email, no_hp, alamat, foto, role, created_at
    FROM users
    WHERE id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

$foto = !empty($user['foto'])
    ? '../uploads/' . basename($user['foto'])
    : '../assets/default-user.png';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - TokoKita</title>
    <link rel="stylesheet" href="../assets/style.css?v=20261209">

    
</head>

<body>



<header class="tk-header">
    <a href="../user/dashboard.php" class="tk-brand">
        <div class="tk-brand-icon">🛍️</div>
        <div class="tk-brand-name">
            Toko<span>Kita</span>
            <small>Belanja mudah, pilihan lengkap</small>
        </div>
    </a>

    <nav class="tk-nav">
        <a href="../user/dashboard.php">Beranda</a>
        <a href="../user/dashboard.php">Produk</a>
        <a href="../user/keranjang.php">Keranjang</a>
        <a href="../user/pesanan_saya.php">Pesanan Saya</a>
        <a href="index.php" class="active">Profil</a>
        <a href="../auth/logout.php" class="tk-logout">Logout</a>
    </nav>
</header>



<div class="container profile-container">

    <div class="heading">
        <h1>Profil Saya</h1>
        <p>Kelola informasi akun TokoKita Anda.</p>
    </div>

    <div class="profile-card">

        <div class="profile-header">
            <img
                src="<?= htmlspecialchars($foto); ?>"
                alt="Foto Profil"
                class="profile-photo"
                onerror="this.src='../assets/default-user.png'"
            >

            <div>
                <h2><?= htmlspecialchars($user['nama']); ?></h2>
                <span class="role">
                    <?= htmlspecialchars(ucfirst($user['role'])); ?>
                </span>
            </div>
        </div>

        <?php if ($pesan): ?>
            <div class="alert">
                <?= htmlspecialchars($pesan); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert error">
                <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Nama Lengkap</label>
                <input
                    type="text"
                    name="nama"
                    value="<?= htmlspecialchars($user['nama']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Email</label>
                <input
                    type="email"
                    name="email"
                    value="<?= htmlspecialchars($user['email']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Nomor HP</label>
                <input
                    type="text"
                    name="no_hp"
                    value="<?= htmlspecialchars($user['no_hp'] ?? ''); ?>"
                    placeholder="Masukkan nomor HP"
                >
            </div>

            <div class="form-group">
                <label>Alamat</label>
                <textarea
                    name="alamat"
                    placeholder="Masukkan alamat lengkap"
                ><?= htmlspecialchars($user['alamat'] ?? ''); ?></textarea>
            </div>

            <button type="submit" class="btn-save">
                Simpan Perubahan
            </button>

        </form>

        <div class="account-info">
            <p>ID Pengguna: <?= (int) $user['id']; ?></p>
            <p>Tanggal Bergabung: <?= htmlspecialchars($user['created_at']); ?></p>
        </div>

    </div>
</div>

</body>
</html>
