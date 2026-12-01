<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION['id']) || !isset($_SESSION['role'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['id'];
$pesan = "";

//mengambil data dari database
$query = "SELECT nama, email, no_hp, alamat FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    die("Data pengguna tidak ditemukan.");
}

if (isset($_POST['update'])) {

    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $no_hp = trim($_POST['no_hp']);
    $alamat = trim($_POST['alamat']);

    if ($nama == "" || $email == "" || $no_hp == "" || $alamat == "") {
        $pesan = "Semua kolom wajib diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid!";
    } else {

        // Cek email agar tidak digunakan akun lain
        $cek = mysqli_prepare(
            $conn,
            "SELECT id FROM users WHERE email = ? AND id != ?"
        );

        mysqli_stmt_bind_param($cek, "si", $email, $user_id);
        mysqli_stmt_execute($cek);

        $hasil_cek = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil_cek) > 0) {
            $pesan = "Email sudah digunakan akun lain!";
        } else {

            $update = mysqli_prepare(
                $conn,
                "UPDATE users
                 SET nama = ?, email = ?, no_hp = ?, alamat = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $update,
                "ssssi",
                $nama,
                $email,
                $no_hp,
                $alamat,
                $user_id
            );

            if (mysqli_stmt_execute($update)) {

                $_SESSION['nama'] = $nama;
                $_SESSION['email'] = $email;

                header("Location: index.php");
                exit;

            } else {
                $pesan = "Gagal memperbarui profil!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil - TokoKita</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="profil-page">
    <div class="profil-heading">
        <h1>Edit Profil Saya</h1>
        <p>Perbarui informasi akun yang digunakan di TokoKita.</p>
    </div>
    <nav class="profil-nav" aria-label="Menu pengaturan profil">
    <a class="" href="index.php"><span class="menu-icon">👤</span>Profil</a>
    <a class="active" href="update_profil.php"><span class="menu-icon">✏️</span>Edit Profil</a>
    <a class="" href="upload_foto.php"><span class="menu-icon">🖼️</span>Ganti PP</a>
    <a class="" href="ganti_password.php"><span class="menu-icon">🔒</span>Ganti Password</a>
</nav>
    <p class="profil-message"><?php echo htmlspecialchars($pesan); ?></p>
    <form method="POST" class="profil-form">
        <label>Nama Lengkap</label>
        <input type="text" name="nama" value="<?php echo htmlspecialchars($user['nama']); ?>" required>

        <label>Email</label>
        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>

        <label>Nomor HP</label>
        <input type="text" name="no_hp" value="<?php echo htmlspecialchars($user['no_hp'] ?? ''); ?>" required>

        <label>Alamat</label>
        <textarea name="alamat" required><?php echo htmlspecialchars($user['alamat'] ?? ''); ?></textarea>

        <button type="submit" name="update">Simpan Perubahan</button>
        <div class="profil-actions"><a href="index.php">Kembali ke Profil</a></div>
    </form>
</body>
</html>


