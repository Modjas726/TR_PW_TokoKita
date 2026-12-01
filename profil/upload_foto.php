






Lampiran pengguna

TR_PW_TokoKita(2).zip
File
menu Profil
menu Edit Profil
menu Ganti PP
menu Ganti Password
bikinin css buat menu menu diatas sesuaikan dengan tema css yang tersedia yah, sama satulagi di dashboard user di ikon Profil buat agar hanya menampilkan gambar profile picture saja.










Sudah kuubah langsung project TokoKita dari ZIP yang kamu kirim, dengan tetap mempertahankan tema CSS biru yang sudah tersedia.

File project sudah dikemas ulang dan bisa langsung kamu unduh.

Download TokoKita – CSS Menu Profil

Perubahan yang sudah dilakukan
Profile Generic Flat icon | Magnific (formerly Freepik)
1. Ikon Profil di Dashboard User

Hanya menampilkan foto profil.

Nama dan tanda panah dihilangkan.

Foto berbentuk lingkaran dengan border biru.

Dropdown tetap muncul saat ikon diarahkan atau difokuskan.

2. Menu Dropdown Profil

Menu sekarang berisi:

Profil

Edit Profil

Ganti PP

Ganti Password

Logout

Setiap menu memiliki ikon dan efek hover sesuai tema TokoKita.

3. Halaman Pengaturan Profil

Halaman Profil, Edit Profil, Ganti Foto Profil, dan Ganti Password sudah diberi styling yang konsisten:

Panel putih dengan shadow.

Border dan radius yang seragam.

Navigasi menu profil.

Form input responsif.

Tombol biru sesuai tema.

Tampilan menyesuaikan layar HP.

Cara memasangnya
Extract ZIP yang sudah kuubah.

Backup folder project TokoKita lama.

Ganti folder project lama dengan folder dari ZIP baru.

Jalankan kembali melalui XAMPP.

Buka dashboard user dan coba klik foto profil.

Aku juga sudah menjalankan pengecekan sintaks PHP pada file dashboard dan keempat halaman profil. Semuanya lolos tanpa syntax error.

kirim copas codingannya tiap file nya





Siap, ini coding lengkap per file dari project TokoKita yang tadi kuubah. Semua kode diambil dari ZIP hasil perubahan, jadi bukan contoh baru yang berbeda.

Karena total kodenya cukup panjang, aku pisahkan menjadi file teks supaya kamu bisa buka, salin, lalu paste ke VSCode.

1. CSS — assets/style.css
📄 Buka coding style.css

CSS ini berisi:

Tema biru yang sudah ada.

Dropdown menu profil.

Foto profil berbentuk lingkaran.

Styling menu Profil, Edit Profil, Ganti PP, Ganti Password.

Styling form dan tampilan responsif.

Catatan: File ini sudah berisi CSS lama sekaligus CSS tambahan, jadi bisa menggantikan assets/style.css yang lama.

2. Dashboard User — user/dashboard.php
📄 Buka coding dashboard.php

Sudah mencakup:

Foto profil saja pada ikon menu.

Dropdown menu profil.

Link ke empat menu pengaturan profil.

Menu Logout.

Katalog produk dan pencarian produk yang sudah ada.

3. Halaman Profil — profil/index.php
📄 Buka coding index.php

Menampilkan informasi akun, foto profil, nama, email, nomor HP, alamat, dan role pengguna.

4. Edit Profil — profil/update_profil.php
📄 Buka coding update_profil.php

Berisi form untuk mengubah nama, email, nomor HP, dan alamat. Proses update database tetap disertakan.

5. Ganti PP — profil/upload_foto.php
📄 Buka coding upload_foto.php

Berisi proses upload foto profil, validasi format JPG/PNG/WEBP, batas ukuran 2 MB, dan penyimpanan foto ke database.

6. Ganti Password — profil/ganti_password.php
📄 Buka coding ganti_password.php

Berisi form password lama, password baru, konfirmasi password, serta proses validasi dan update password.

Semua coding dalam satu file
Kalau mau langsung buka seluruh coding sekaligus:

Buka Coding TokoKita – Semua File Menu Profil (.txt)

Di dalamnya sudah ada penanda nama file masing-masing, jadi tinggal cari nama file yang ingin kamu salin.

Urutan pemasangan: style.css → dashboard.php → empat file di folder profil. Pastikan setiap kode ditempel ke file yang sesuai, jangan digabung menjadi satu file PHP.


style.css.txt
Dokumen

dashboard.php.txt
Dokumen

index.php.txt
Dokumen
4 lainnya
ini tinggal hapus tempel doang?
Iya, tinggal hapus coding lama lalu tempel coding yang baru, tapi jangan semuanya sekaligus ya.

Urutannya:

Buka project TokoKita di VSCode.

Backup project lama dulu.

Buka file sesuai path yang kuberikan.

Tekan Ctrl + A untuk memilih semua coding lama.

Hapus, lalu paste coding baru dari file teks.

Tekan Ctrl + S untuk menyimpan.

File yang diganti
File

Tindakan

assets/style.css

Ganti seluruh isi

user/dashboard.php

Ganti seluruh isi

profil/index.php

Ganti seluruh isi

profil/update_profil.php

Ganti seluruh isi

profil/upload_foto.php

Ganti seluruh isi

profil/ganti_password.php

Ganti seluruh isi

Penting: Jangan hapus folder uploads, database, atau file lain yang tidak disebutkan. Coding PHP yang kuberikan sudah mencakup proses backend dari project sebelumnya, jadi tidak perlu membuat proses baru lagi.

Setelah semua diganti, jalankan XAMPP dan coba buka dashboard user. Kalau foto profil dan menu dropdown muncul, berarti perubahan sudah terpasang.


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




