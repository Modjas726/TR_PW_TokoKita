
<?php
session_start();
include "../config/database.php";

// Cek login user
if (!isset($_SESSION['id'], $_SESSION['role']) ||
    $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['id'];

// Ambil data profil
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

// Pencarian produk
$keyword = trim($_GET['keyword'] ?? '');

$sql = "SELECT * FROM products WHERE status_produk = 'Aktif'";
$params = [];

if ($keyword !== "") {
    $sql .= " WHERE nama_produk LIKE ?";
    $params[] = "%" . $keyword . "%";
}

$sql .= " ORDER BY created_at DESC";

$stmt_produk = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    mysqli_stmt_bind_param(
        $stmt_produk,
        "s",
        $params[0]
    );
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

<body class="user-dashboard">


<header class="tk-header">

    <!-- LOGO TOKOKITA -->
    <a href="dashboard.php" class="tk-brand">

        <span class="tk-brand-icon">🛍️</span>

        <span class="tk-brand-name">
            Toko<span>Kita</span>
            <small>Belanja mudah, pilihan lengkap</small>
        </span>

    </a>

    <!-- MENU NAVIGASI -->
    <nav class="tk-nav">

        <a href="dashboard.php" class="active">
            🏠 Beranda
        </a>

        <a href="keranjang.php">
            🛒 Keranjang
        </a>

        <a href="pesanan_saya.php">
            📋 Pesanan Saya
        </a>

        <a href="../auth/logout.php" class="tk-logout">
            🚪 Logout
        </a>

    </nav>

</header>


<h1>Selamat Datang di TokoKita!</h1>

<h3>
    Halo,
    <?php echo htmlspecialchars($_SESSION['nama']); ?>!
</h3>

<p>Selamat berbelanja di TokoKita.</p>
<hr>
<h2>Katalog Produk</h2>

<form method="GET" action="dashboard.php" class="search-form">

    <input
        type="text"
        name="keyword"
        placeholder="Cari nama produk..."
        value="<?php echo htmlspecialchars($_GET['keyword'] ?? ''); ?>"
    >

    <button type="submit">Cari</button>

    <a href="dashboard.php">Reset</a>

</form>

<br>


<?php
if (mysqli_num_rows($query) > 0) {
?>

    <div class="produk-grid">

        <?php while ($produk = mysqli_fetch_assoc($query)) { ?>

            <div class="produk-card">

                <?php if (!empty($produk['gambar'])) { ?>

                    <img
                        src="../uploads/produk/<?php echo htmlspecialchars(basename($produk['gambar'])); ?>"
                        alt="<?php echo htmlspecialchars($produk['nama_produk']); ?>"
                        class="produk-gambar"
                    >

                <?php } else { ?>

                    <div class="produk-gambar-kosong">
                        Gambar tidak tersedia
                    </div>

                <?php } ?>

                <h3>
                    <?php echo htmlspecialchars($produk['nama_produk']); ?>
                </h3>

                <p class="produk-harga">
                    Rp<?php echo number_format($produk['harga'], 0, ',', '.'); ?>
                </p>

                <p class="produk-stok">
                    Stok: <?php echo (int)$produk['stok']; ?>
                </p>

                <a
                    href="detail_produk.php?id=<?php echo (int)$produk['id']; ?>"
                    class="produk-detail"
                >
                    Lihat Detail
                </a>

                <form
                    action="tambah_keranjang.php"
                    method="POST"
                    class="form-keranjang"
                >

                    <input
                        type="hidden"
                        name="product_id"
                        value="<?php echo (int)$produk['id']; ?>"
                    >

                    <label>Jumlah:</label>

                    <input
                        type="number"
                        name="jumlah"
                        value="1"
                        min="1"
                        max="<?php echo (int)$produk['stok']; ?>"
                        required
                        <?php echo ((int)$produk['stok'] < 1) ? 'disabled' : ''; ?>
                    >

                    <button
                        type="submit"
                        <?php echo ((int)$produk['stok'] < 1) ? 'disabled' : ''; ?>
                    >
                        <?php echo ((int)$produk['stok'] < 1) ? 'Stok Habis' : 'Tambah ke Keranjang'; ?>
                    </button>

                </form>

            </div>

        <?php } ?>

    </div>

<?php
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
