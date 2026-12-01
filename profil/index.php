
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
    <title>Profil Saya - TokoKita</title>
</head>
<body>

    <h1>Profil Saya</h1>

    <p>Selamat datang, <?php echo htmlspecialchars($user['nama']); ?>!</p>

    <hr>

    <h3>Foto Profil</h3>

    <?php if (!empty($foto) && is_file(__DIR__ . "/../uploads/profil/" . basename($user['foto']))) { ?>
        <img src="<?php echo htmlspecialchars($foto); ?>"
            alt="Foto Profil"
            width="150"
            height="150"
            style="object-fit: cover; border-radius: 50%;">
    <?php } else { ?>

        <p>Belum ada foto profil.</p>

    <?php } ?>

    <hr>

    <h3>Informasi Akun</h3>

    <table cellpadding="8">
        <tr>
            <td>Nama Lengkap</td>
            <td>:</td>
            <td><?php echo htmlspecialchars($user['nama']); ?></td>
        </tr>

        <tr>
            <td>Email</td>
            <td>:</td>
            <td><?php echo htmlspecialchars($user['email']); ?></td>
        </tr>

        <tr>
            <td>Nomor HP</td>
            <td>:</td>
            <td><?php echo htmlspecialchars($user['no_hp'] ?? '-'); ?></td>
        </tr>

        <tr>
            <td>Alamat</td>
            <td>:</td>
            <td><?php echo htmlspecialchars($user['alamat'] ?? '-'); ?></td>
        </tr>

        <tr>
            <td>Role</td>
            <td>:</td>
            <td><?php echo htmlspecialchars($user['role']); ?></td>
        </tr>
    </table>

    <hr>

    <a href="update_profil.php">Edit Profil</a>
    |
    <a href="upload_foto.php">Ganti Foto Profil</a>
    |
    <a href="ganti_password.php">Ganti Password</a>
    |
    <a href="../auth/logout.php">Logout</a>

    <br><br>

    <?php if ($user['role'] == 'admin') { ?>

        <a href="../admin/index.php">Kembali ke Dashboard Admin</a>

    <?php } else { ?>

        <a href="../user/dashboard.php">Kembali ke Dashboard User</a>

    <?php } ?>
</body>
</html>
