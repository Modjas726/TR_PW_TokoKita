<?php
session_start();

include "../config/database.php";

//memastikan sudah login belom
if (!isset($_SESSION['id']) || !isset($_SESSION['role'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['id'];

//mengambil data dari database
$query = "SELECT id, nama, email, no_hp, alamat, foto, role
          FROM users
          WHERE id = ?";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    die("Data pengguna tidak ditemukan.");
}

$foto = !empty($user['foto'])
    ? "../uploads/profil/" . $user['foto']
    : "";

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - TokoKita</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="profil-page">
    <div class="profil-heading">
        <h1>Profil Saya</h1>
        <p>Kelola informasi dan keamanan akun TokoKita.</p>
    </div>
    <nav class="profil-nav" aria-label="Menu pengaturan profil">
    <a class="active" href="index.php"><span class="menu-icon">👤</span>Profil</a>
    <a class="" href="update_profil.php"><span class="menu-icon">✏️</span>Edit Profil</a>
    <a class="" href="upload_foto.php"><span class="menu-icon">🖼️</span>Ganti PP</a>
    <a class="" href="ganti_password.php"><span class="menu-icon">🔒</span>Ganti Password</a>
</nav>
    <section class="profil-panel">
        <h2>Informasi Akun</h2>
        <div style="text-align:center; margin: 18px 0;">
            <?php if (!empty($foto) && is_file(__DIR__ . "/../uploads/profil/" . basename($user['foto']))) { ?>
                <img class="profil-avatar-large" src="<?php echo htmlspecialchars($foto); ?>" alt="Foto Profil">
            <?php } else { ?>
                <div class="profil-avatar-large" style="display:inline-flex;align-items:center;justify-content:center;font-size:42px;">👤</div>
                <p>Belum ada foto profil.</p>
            <?php } ?>
        </div>
        <table class="profil-data">
            <tr><th>Nama Lengkap</th><td><?php echo htmlspecialchars($user['nama']); ?></td></tr>
            <tr><th>Email</th><td><?php echo htmlspecialchars($user['email']); ?></td></tr>
            <tr><th>Nomor HP</th><td><?php echo htmlspecialchars($user['no_hp'] ?? '-'); ?></td></tr>
            <tr><th>Alamat</th><td><?php echo htmlspecialchars($user['alamat'] ?? '-'); ?></td></tr>
            <tr><th>Role</th><td><?php echo htmlspecialchars($user['role']); ?></td></tr>
        </table>
        <div class="profil-actions">
            <a href="update_profil.php">Edit Profil</a>
            <a href="upload_foto.php">Ganti Foto Profil</a>
            <a href="ganti_password.php">Ganti Password</a>
            <?php if ($user['role'] == 'admin') { ?>
                <a href="../admin/index.php">Dashboard Admin</a>
            <?php } else { ?>
                <a href="../user/dashboard.php">Dashboard User</a>
            <?php } ?>
        </div>
    </section>
</body>
</html>




