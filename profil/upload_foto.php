<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION['id']) || !isset($_SESSION['role'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['id'];
$pesan = "";

if (isset($_POST['upload'])) {

    if (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        $pesan = "Pilih foto terlebih dahulu!";
    } else {

        $file = $_FILES['foto'];
        $ukuran = $file['size'];
        $tmp = $file['tmp_name'];

        //memvalidasi ukuran dan tipe file
        if ($ukuran > 2 * 1024 * 1024) {
            $pesan = "Ukuran foto maksimal 2 MB!";
        } else {

            //menmbaca info gambar untuk validasi tipe
            $info = getimagesize($tmp);

            if ($info === false) {
                $pesan = "File yang dipilih bukan gambar!";
            } else {

                $tipe = $info['mime'];

                $ekstensi = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($ekstensi[$tipe])) {
                    $pesan = "Format foto harus JPG, PNG, atau WEBP!";
                } else {

                    $nama_file = bin2hex(random_bytes(16))
                               . "." . $ekstensi[$tipe];

                    $folder = "../uploads/profil/";

                    if (!is_dir($folder)) {
                        mkdir($folder, 0755, true);
                    }

                    $lokasi = $folder . $nama_file;

                    //mengambil data lama untuk dihapus
                    $cek = mysqli_prepare(
                        $conn,
                        "SELECT foto FROM users WHERE id = ?"
                    );

                    mysqli_stmt_bind_param($cek, "i", $user_id);
                    mysqli_stmt_execute($cek);

                    $hasil = mysqli_stmt_get_result($cek);
                    $data_lama = mysqli_fetch_assoc($hasil);

                    if (move_uploaded_file($tmp, $lokasi)) {

                        $update = mysqli_prepare(
                            $conn,
                            "UPDATE users SET foto = ? WHERE id = ?"
                        );

                        mysqli_stmt_bind_param(
                            $update,
                            "si",
                            $nama_file,
                            $user_id
                        );

                        if (mysqli_stmt_execute($update)) {

                            //Menghapus foto lama kalo ada
                            if (!empty($data_lama['foto'])) {
                                $foto_lama = basename($data_lama['foto']);
                                $path_lama = $folder . $foto_lama;

                                if (is_file($path_lama)) {
                                    unlink($path_lama);
                                }
                            }

                            header("Location: index.php");
                            exit;

                        } else {
                            unlink($lokasi);
                            $pesan = "Gagal menyimpan foto ke database!";
                        }

                    } else {
                        $pesan = "Foto gagal diunggah!";
                    }
                }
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
    <title>Ganti Foto Profil - TokoKita</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="profil-page">
    <div class="profil-heading">
        <h1>Ganti Foto Profil</h1>
        <p>Gunakan foto JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.</p>
    </div>
    <nav class="profil-nav" aria-label="Menu pengaturan profil">
    <a class="" href="index.php"><span class="menu-icon">👤</span>Profil</a>
    <a class="" href="update_profil.php"><span class="menu-icon">✏️</span>Edit Profil</a>
    <a class="active" href="upload_foto.php"><span class="menu-icon">🖼️</span>Ganti PP</a>
    <a class="" href="ganti_password.php"><span class="menu-icon">🔒</span>Ganti Password</a>
</nav>
    <p class="profil-message"><?php echo htmlspecialchars($pesan); ?></p>
    <form method="POST" enctype="multipart/form-data" class="profil-form">
        <label for="foto">Pilih Foto Profil</label>
        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" required>
        <button type="submit" name="upload">Upload Foto</button>
        <div class="profil-actions"><a href="index.php">Kembali ke Profil</a></div>
    </form>
</body>
</html>




