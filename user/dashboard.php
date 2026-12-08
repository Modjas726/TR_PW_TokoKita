
<?php
session_start();
require_once "../config/database.php";

// Cek login
if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$nama = $_SESSION['nama'] ?? 'Pengguna';

// Pencarian produk
$keyword = trim($_GET['cari'] ?? '');

if ($keyword !== '') {
    $sql = "SELECT * FROM products
            WHERE nama_produk LIKE ?
            OR deskripsi LIKE ?
            ORDER BY created_at DESC";

    $stmt = mysqli_prepare($conn, $sql);
    $search = "%" . $keyword . "%";

    mysqli_stmt_bind_param($stmt, "ss", $search, $search);
    mysqli_stmt_execute($stmt);
    $products = mysqli_stmt_get_result($stmt);

} else {
    $sql = "SELECT * FROM products ORDER BY created_at DESC";
    $products = mysqli_query($conn, $sql);
}

// Format rupiah
function rupiah($angka) {
    return "Rp" . number_format((float)$angka, 0, ',', '.');
}

// Menentukan lokasi gambar
function gambarProduk($gambar) {
    $gambar = trim($gambar ?? '');

    if ($gambar === '') {
        return "../assets/no-image.png";
    }

    // Mendukung URL gambar
    if (filter_var($gambar, FILTER_VALIDATE_URL)) {
        return $gambar;
    }

    // Mendukung beberapa lokasi penyimpanan gambar
    $lokasi = [
        "../uploads/" . $gambar,
        "../uploads/products/" . $gambar,
        "../assets/images/" . $gambar
    ];

    foreach ($lokasi as $path) {
        if (file_exists(__DIR__ . "/" . $path)) {
            return $path;
        }
    }

    return "../assets/no-image.png";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>TokoKita - Belanja Online</title>

    <link rel="stylesheet" href="../assets/style.css?v=2">
</head>

<body class="shop-page">

<header class="shop-header">
    <div class="shop-navbar">

        <a href="dashboard.php" class="shop-brand">
            <span class="brand-icon">T</span>
            <div>
                <strong>TokoKita</strong>
                <small>Belanja mudah, pilihan lengkap</small>
            </div>
        </a>

        <nav class="shop-nav">
            <a href="dashboard.php" class="active">Beranda</a>
            <a href="keranjang.php">Keranjang</a>
            <a href="pesanan.php">Pesanan Saya</a>
            <a href="profil.php">Profil</a>
            <a href="../auth/logout.php" class="logout-link">Logout</a>
        </nav>

    </div>
</header>

<main class="shop-main">

    <section class="shop-welcome">
        <div>
            <span class="welcome-label">TOKOKITA ONLINE STORE</span>

            <h1>Halo, <?= htmlspecialchars($nama) ?>!</h1>

            <p>
                Temukan produk favoritmu dengan mudah.
                Pilihan lengkap untuk kebutuhan sehari-hari.
            </p>
        </div>

        <div class="welcome-decoration">🛍️</div>
    </section>

    <section class="catalog-section">

        <div class="catalog-heading">
            <div>
                <span class="section-label">KOLEKSI PRODUK</span>
                <h2>Jelajahi Produk</h2>
                <p>Temukan produk yang kamu butuhkan.</p>
            </div>
        </div>

        <form method="GET" class="catalog-search">

            <input
                type="search"
                name="cari"
                placeholder="Cari nama produk..."
                value="<?= htmlspecialchars($keyword) ?>"
            >

            <button type="submit">Cari</button>

            <?php if ($keyword !== ''): ?>
                <a href="dashboard.php" class="reset-search">Reset</a>
            <?php endif; ?>

        </form>

        <div class="product-grid">

            <?php if ($products && mysqli_num_rows($products) > 0): ?>

                <?php while ($produk = mysqli_fetch_assoc($products)): ?>

                    <article class="product-card">

                        <a
                            href="detail_produk.php?id=<?= (int)$produk['id'] ?>"
                            class="product-image-link"
                        >

                            <div class="product-image">

                                <img
                                    src="<?= htmlspecialchars(gambarProduk($produk['gambar'])) ?>"
                                    alt="<?= htmlspecialchars($produk['nama_produk']) ?>"
                                    onerror="this.onerror=null;this.src='../assets/no-image.png';"
                                >

                            </div>

                        </a>

                        <div class="product-content">

                            <h3>
                                <?= htmlspecialchars($produk['nama_produk']) ?>
                            </h3>

                            <p class="product-description">
                                <?= htmlspecialchars(
                                    mb_strimwidth(
                                        $produk['deskripsi'] ?? '',
                                        0,
                                        85,
                                        '...'
                                    )
                                ) ?>
                            </p>

                            <div class="product-bottom">

                                <div>
                                    <span class="price-label">Harga</span>

                                    <strong class="product-price">
                                        <?= rupiah($produk['harga']) ?>
                                    </strong>
                                </div>

                                <span class="stock-label">
                                    Stok: <?= (int)$produk['stok'] ?>
                                </span>

                            </div>

                            <a
                                href="detail_produk.php?id=<?= (int)$produk['id'] ?>"
                                class="btn-detail"
                            >
                                Lihat Detail
                            </a>

                        </div>

                    </article>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="empty-products">
                    <div>📦</div>
                    <h3>Produk belum ditemukan</h3>
                    <p>Coba gunakan kata kunci pencarian lainnya.</p>
                </div>

            <?php endif; ?>

        </div>

    </section>

</main>

<footer class="shop-footer">
    <p>&copy; <?= date('Y') ?> TokoKita. Belanja mudah, pilihan lengkap.</p>
</footer>

</body>
</html>
