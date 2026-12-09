
<?php
include "../config/database.php";

$pesan = "";

if (isset($_POST['register'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $no_hp = $_POST['no_hp'];
    $alamat = $_POST['alamat'];
    $password = $_POST['password'];

    if (strlen($password) < 6) {
        $pesan = "Password minimal 6 karakter!";
    } else {
        $cek = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");

        if (mysqli_num_rows($cek) > 0) {
            $pesan = "Email sudah terdaftar!";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $query = "INSERT INTO users (nama, email, password, no_hp, alamat, role)
                    VALUES ('$nama', '$email', '$hash', '$no_hp', '$alamat', 'user')";

            if (mysqli_query($conn, $query)) {
                $pesan = "Registrasi berhasil! Silakan login.";
            } else {
                $pesan = "Registrasi gagal!";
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
    <title>Registrasi TokoKita</title>
    <link rel="stylesheet" href="../assets/style.css?v=20261209">
</head>
<body class="register-page">

    <div class="register-container">

        <div class="register-header">
            <div class="register-logo">🛍️</div>
            <h2>Buat Akun Baru</h2>
            <p>Daftar untuk mulai berbelanja di TokoKita.</p>
        </div>

        <?php if ($pesan != "") { ?>
            <div class="register-alert">
                <?php echo htmlspecialchars($pesan); ?>
            </div>
        <?php } ?>

        <form method="POST" class="register-form">

            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama"
                       placeholder="Masukkan nama lengkap"
                       required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email"
                       placeholder="Masukkan email"
                       required>
            </div>

            <div class="form-group">
                <label>Nomor HP</label>
                <input type="text" name="no_hp"
                       placeholder="Masukkan nomor HP"
                       required>
            </div>

            <div class="form-group">
                <label>Alamat</label>
                <textarea name="alamat"
                          placeholder="Masukkan alamat lengkap"
                          required></textarea>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password"
                       placeholder="Minimal 6 karakter"
                       required>
            </div>

            <button type="submit" name="register"
                    class="register-button">
                Daftar Sekarang
            </button>

        </form>

        <div class="register-footer">
            Sudah punya akun?
            <a href="login.php">Login sekarang</a>
        </div>

    </div>

</body>
</html>
