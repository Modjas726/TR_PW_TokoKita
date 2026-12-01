<?php
session_start();
include "../config/database.php";

//cek login
if (!isset($_SESSION['id']) || !isset($_SESSION['role'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['id'];
$pesan = "";

if (isset($_POST['ganti_password'])) {

    $password_lama = $_POST['password_lama'];
    $password_baru = $_POST['password_baru'];
    $konfirmasi = $_POST['konfirmasi_password'];

//mengambil password lama dari database
    $query = "SELECT password FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if (!$user || !password_verify($password_lama, $user['password'])) {
        $pesan = "Password lama tidak sesuai!";
    } elseif (strlen($password_baru) < 6) {
        $pesan = "Password baru minimal 6 karakter!";
    } elseif ($password_baru !== $konfirmasi) {
        $pesan = "Konfirmasi password tidak cocok!";
    } else {

        //has untuk password baru
        $hash_baru = password_hash($password_baru, PASSWORD_DEFAULT);

        $update = mysqli_prepare(
            $conn,
            "UPDATE users SET password = ? WHERE id = ?"
        );

        mysqli_stmt_bind_param($update, "si", $hash_baru, $user_id);

        if (mysqli_stmt_execute($update)) {

            $pesan = "Password berhasil diperbarui!";

        } else {

            $pesan = "Gagal memperbarui password!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Password - TokoKita</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="profil-page">
    <div class="profil-heading">
        <h1>Ganti Password</h1>
        <p>Perbarui password untuk menjaga keamanan akun.</p>
    </div>
    <nav class="profil-nav" aria-label="Menu pengaturan profil">
    <a class="" href="index.php"><span class="menu-icon">👤</span>Profil</a>
    <a class="" href="update_profil.php"><span class="menu-icon">✏️</span>Edit Profil</a>
    <a class="" href="upload_foto.php"><span class="menu-icon">🖼️</span>Ganti PP</a>
    <a class="active" href="ganti_password.php"><span class="menu-icon">🔒</span>Ganti Password</a>
</nav>
    <p class="profil-message"><?php echo htmlspecialchars($pesan); ?></p>
    <form method="POST" class="profil-form">
        <label>Password Lama</label>
        <input type="password" name="password_lama" autocomplete="current-password" required>

        <label>Password Baru</label>
        <input type="password" name="password_baru" autocomplete="new-password" required>

        <label>Konfirmasi Password Baru</label>
        <input type="password" name="konfirmasi_password" autocomplete="new-password" required>

        <button type="submit" name="ganti_password">Simpan Password</button>
        <div class="profil-actions"><a href="index.php">Kembali ke Profil</a></div>
    </form>
</body>
</html>




