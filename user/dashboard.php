
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$nama = $_SESSION['nama'] ?? 'Pengguna';
$keyword = trim($_GET['cari'] ?? '');

// Pencarian produk
if ($keyword !== '') {
    $sql = "SELECT * FROM products
            WHERE nama_produk LIKE ?
            OR deskripsi LIKE ?
            ORDER BY created_at DESC";

    $stmt = $conn->prepare($sql);
    $search = "%" . $keyword . "%";
    $stmt->bind_param("ss", $search, $search);
    $stmt->execute();
    $products = $stmt->get_result();
} else {
    $products = $conn->query(
        "SELECT * FROM products ORDER BY created_at DESC"
    );
}

// Format rupiah
function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ',', '.');
}

// Lokasi gambar produk sesuai struktur folder proyek
function gambarProduk($gambar) {
    $gambar = trim($gambar ?? '');

    if ($gambar === '') {
        return null;
    }

    if (filter_var($gambar, FILTER_VALIDATE_URL)) {
        return $gambar;
    }

    $lokasi = [
        "../uploads/produk/" . $gambar,
        "../uploads/" . $gambar,
        "../uploads/products/" . $gambar,
        "../assets/images/" . $gambar
    ];

    foreach ($lokasi as $path) {
        if (file_exists(__DIR__ . "/" . $path)) {
            return $path;
        }
    }

    return null;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>TokoKita - Belanja Online</title>

    <link rel="stylesheet" href="../assets/style.css?v=20261209">
</head>



<body>

<!-- NAVBAR -->
<header class="tk-header">

    <a href="dashboard.php" class="tk-brand">
        <div class="tk-brand-icon">🛍️</div>

        <div class="tk-brand-name">
            Toko<span>Kita</span>
            <small>Belanja mudah, pilihan lengkap</small>
        </div>
    </a>

    <nav class="tk-nav">
        <a href="dashboard.php" class="active">Beranda</a>
        <a href="keranjang.php">Keranjang</a>
        <a href="pesanan_saya.php">Pesanan Saya</a>
        <a href="../profil/index.php">Profil</a>
        <a href="../auth/logout.php" class="tk-logout">Logout</a>
    </nav>

</header>

<main class="container user-dashboard">

    <!-- WELCOME -->
    <section class="welcome">

        <span class="section-label">TOKOKITA ONLINE STORE</span>

        <h1>Halo, <?= htmlspecialchars($nama); ?>!</h1>

        <p>
            Selamat datang di TokoKita.
            Temukan berbagai produk favoritmu dengan mudah.
        </p>

    </section>

    <!-- KATALOG PRODUK -->
    <section>

        <h2>Jelajahi Produk</h2>

        <p>
            Temukan produk yang kamu butuhkan dengan harga terbaik.
        </p>

        <!-- PENCARIAN -->
        <form method="GET" class="search-form" id="searchForm">
    <input
        type="text"
        name="search"
        id="searchInput"
        placeholder="Cari nama produk..."
        value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
    >

    <button type="submit" class="btn-search">Cari</button>

    <button type="button" class="btn-reset" onclick="resetSearch()">
        Reset
    </button>
</form>

        <!-- DAFTAR PRODUK -->
        <div class="produk-grid">

            <?php if ($products && $products->num_rows > 0): ?>

                <?php while ($produk = $products->fetch_assoc()): ?>

                    <article class="produk-card">

                        <?php
                        $gambar = gambarProduk($produk['gambar']);
                        ?>

                        <?php if ($gambar): ?>

                            <img
                                src="<?= htmlspecialchars($gambar); ?>"
                                alt="<?= htmlspecialchars($produk['nama_produk']); ?>"
                                class="produk-gambar"
                            >

                        <?php else: ?>

                            <div class="produk-gambar-kosong">
                                Gambar tidak tersedia
                            </div>

                        <?php endif; ?>

                        <h3>
                            <?= htmlspecialchars($produk['nama_produk']); ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars(
                                mb_strimwidth(
                                    $produk['deskripsi'] ?? '',
                                    0,
                                    85,
                                    '...'
                                )
                            ); ?>
                        </p>

                        <div class="produk-harga">
                            <?= rupiah($produk['harga']); ?>
                        </div>

                        <div class="produk-stok">
                            Stok: <?= (int)$produk['stok']; ?>
                        </div>

                        <a
                            href="detail_produk.php?id=<?= (int)$produk['id']; ?>"
                            class="produk-detail"
                        >
                            Lihat Detail
                        </a>

                    </article>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="card">
                    <h3>Produk belum ditemukan</h3>
                    <p>
                        Coba gunakan kata kunci pencarian lainnya.
                    </p>
                </div>

            <?php endif; ?>

        </div>

    </section>

</main>

<footer style="text-align:center; padding:25px 10px;">
    <p>
        &copy; <?= date('Y'); ?> TokoKita.
        Belanja mudah, pilihan lengkap.
    </p>
</footer>

<script>
function resetSearch() {
    const input = document.getElementById('searchInput');
    input.value = '';

    document.getElementById('searchForm').submit();
}

</script>
</body>
</html>
