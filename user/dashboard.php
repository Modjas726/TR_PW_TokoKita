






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

update_profil.php.txt
Dokumen

upload_foto.php.txt
Dokumen

ganti_password.php.txt
Dokumen

Coding_TokoKita_MenuProfil_per_file.txt
Dokumen
Tampilkan lebih sedikit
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

// Cek apakah yang login adalah User
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'user') {
    header("Location: ../auth/login.php");
    exit;
}

//mengambil data pengguna dari session
$user_id = $_SESSION['id'];

$query_profil = "SELECT nama, email, foto
                 FROM users
                 WHERE id = ?";

$stmt_profil = mysqli_prepare($conn, $query_profil);
mysqli_stmt_bind_param($stmt_profil, "i", $user_id);
mysqli_stmt_execute($stmt_profil);

$result_profil = mysqli_stmt_get_result($stmt_profil);
$profil = mysqli_fetch_assoc($result_profil);

$foto_profil = "";

if (!empty($profil['foto'])) {
    $nama_foto = basename($profil['foto']);
    $path_foto = __DIR__ . "/../uploads/profil/" . $nama_foto;

    if (is_file($path_foto)) {
        $foto_profil = "../uploads/profil/" . $nama_foto;
    }
}

//mengambil data produk dari database
$keyword = trim($_GET['keyword'] ?? '');

$sql = "SELECT * FROM products";
$params = [];
if ($keyword !== "") {
    $sql .= " WHERE nama_produk LIKE ?";
    $params[] = "%" . $keyword . "%";
}
$sql .= " ORDER BY created_at DESC";
$stmt_produk = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt_produk, "s", $params[0]);
}
mysqli_stmt_execute($stmt_produk);
$query = mysqli_stmt_get_result($stmt_produk);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Produk - TokoKita</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>
    <div class="profil-menu">

    <button type="button" class="profil-tombol" aria-label="Buka menu profil" title="Menu Profil">
        <?php if ($foto_profil != "") { ?>
            <img src="<?php echo htmlspecialchars($foto_profil); ?>"
                 class="profil-foto"
                 alt="Foto Profil">
        <?php } else { ?>
            <span class="profil-foto" aria-label="Foto profil belum tersedia"
                  style="display:flex; align-items:center; justify-content:center; font-size:22px;">👤</span>
        <?php } ?>
    </button>

    <div class="profil-dropdown">
        <p class="profil-identitas">
            <strong><?php echo htmlspecialchars($profil['nama']); ?></strong>
            <small><?php echo htmlspecialchars($profil['email']); ?></small>
        </p>

        <a href="../profil/index.php"><span class="menu-icon">👤</span>Profil</a>
        <a href="../profil/update_profil.php"><span class="menu-icon">✏️</span>Edit Profil</a>
        <a href="../profil/upload_foto.php"><span class="menu-icon">🖼️</span>Ganti PP</a>
        <a href="../profil/ganti_password.php"><span class="menu-icon">🔒</span>Ganti Password</a>
        <a class="menu-logout" href="../auth/logout.php"><span class="menu-icon">🚪</span>Logout</a>
    </div>

</div>

<div style="clear: both;"></div>

<h1>Selamat Datang di TokoKita!</h1>

<h3>Halo, <?php echo htmlspecialchars($_SESSION['nama']); ?>!</h3>

<p>Selamat berbelanja di TokoKita.</p>

<ul>
    <li><a href="dashboard.php">Beranda</a></li>
    <li><a href="keranjang.php">Keranjang Belanja</a></li>
    <li><a href="pesanan_saya.php">Pesanan Saya</a></li>
</ul>

<hr>

<h2>Katalog Produk</h2>
<form method="GET" action="dashboard.php">
    <input
        type="text"
        name="keyword"
        placeholder="Cari nama produk..."
        value="<?php echo htmlspecialchars($_GET['keyword'] ?? ''); ?>"
    >

    <button type="submit">Cari</button>

    <a href="dashboard.php">Reset</a>
</form><br>

<?php
if (mysqli_num_rows($query) > 0) {

    while ($produk = mysqli_fetch_assoc($query)) {
?>

    <div>
        <?php if (!empty($produk['gambar'])) { ?>
            <img
                src="../uploads/<?php echo htmlspecialchars($produk['gambar']); ?>"
                alt="Gambar produk"
                width="150"
            >
        <?php } ?>

        <h3><?php echo htmlspecialchars($produk['nama_produk']); ?></h3>

        <p>Harga: Rp<?php echo number_format($produk['harga'], 0, ',', '.'); ?></p>

        <p>Stok: <?php echo $produk['stok']; ?></p>

        <a href="detail_produk.php?id=<?php echo $produk['id']; ?>">
            Lihat Detail
        </a>

        <form action="tambah_keranjang.php" method="POST">
            <input type="hidden" name="product_id"
                value="<?php echo $produk['id']; ?>">

            <label>Jumlah:</label>
            <input type="number" name="jumlah" value="1"
                min="1" max="<?php echo $produk['stok']; ?>" required>

            <button type="submit">Tambah ke Keranjang</button>
        </form>

    </div>

    <hr>

<?php
    }

} else {
    if ($keyword !== "") {
        echo "<p>Produk dengan nama \"" .
             htmlspecialchars($keyword) .
             "\" tidak ditemukan.</p>";
    } else {
        echo "<p>Belum ada produk tersedia.</p>";
    }
}
?>

</body>
</html>




