
<?php
session_start();
require_once "../config/database.php";

// Cek autentikasi
if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Validasi ID produk
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$id_produk = (int) $_GET['id'];

// Ambil data produk
$query = mysqli_prepare(
    $conn,
    "SELECT * FROM products WHERE id = ?"
);

mysqli_stmt_bind_param($query, "i", $id_produk);
mysqli_stmt_execute($query);

$result = mysqli_stmt_get_result($query);
$produk = mysqli_fetch_assoc($result);

if (!$produk) {
    header("Location: dashboard.php");
    exit;
}

// Informasi produk
$nama = $produk['nama_produk'];
$harga = $produk['harga'];
$stok = (int) $produk['stok'];
$deskripsi = $produk['deskripsi'] ?? 'Belum ada deskripsi produk.';

// Lokasi gambar
$nama_gambar = trim($produk['gambar'] ?? '');

$lokasi_gambar = [
    "../uploads/" . $nama_gambar,
    "../uploads/produk/" . $nama_gambar,
    "../uploads/products/" . $nama_gambar
];

$gambar = "";

if ($nama_gambar !== '') {
    foreach ($lokasi_gambar as $path) {
        if (is_file(__DIR__ . "/" . $path)) {
            $gambar = $path;
            break;
        }
    }
}

function rupiah($angka) {
    return "Rp" . number_format($angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($nama) ?> - TokoKita</title>

    <link rel="stylesheet" href="../assets/style.css?v=3">
</head>

<body class="detail-produk-page">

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

            <a href="dashboard.php">Beranda</a>

            <a href="keranjang.php">Keranjang</a>

            <a href="pesanan_saya.php">Pesanan Saya</a>

            <a href="../profil/index.php">Profil</a>

            <a href="../auth/logout.php" class="logout-link">
                Logout
            </a>

        </nav>

    </div>

</header>


<main class="detail-container">

    <!-- Tombol kembali -->
    <a href="dashboard.php" class="back-catalog">
        ← Kembali ke katalog
    </a>


    <section class="detail-product-card">

        <!-- Gambar produk -->
        <div class="detail-image-wrapper">

            <?php if ($gambar !== ''): ?>

                <img
                    src="<?= htmlspecialchars($gambar) ?>"
                    alt="<?= htmlspecialchars($nama) ?>"
                    class="detail-product-image"
                >

            <?php else: ?>

                <div class="detail-no-image">
                    <span>▧</span>
                    <p>Gambar produk tidak tersedia</p>
                </div>

            <?php endif; ?>

        </div>


        <!-- Informasi produk -->
        <div class="detail-product-info">

            <span class="detail-category">
                PRODUK TOKOKITA
            </span>

            <h1>
                <?= htmlspecialchars($nama) ?>
            </h1>

            <div class="detail-product-price">
                <?= rupiah($harga) ?>
            </div>

            <div class="detail-stock">

                <?php if ($stok > 0): ?>

                    <span class="stock-available">
                        ● Stok tersedia: <?= $stok ?>
                    </span>

                <?php else: ?>

                    <span class="stock-empty">
                        ● Stok habis
                    </span>

                <?php endif; ?>

            </div>


            <div class="detail-description">

                <h3>Deskripsi Produk</h3>

                <p>
                    <?= nl2br(htmlspecialchars($deskripsi)) ?>
                </p>

            </div>


            <?php if ($stok > 0): ?>

                <form
                    action="tambah_keranjang.php"
                    method="POST"
                    class="detail-order-form"
                    id="cart-form"
                >

                    <input
                        type="hidden"
                        name="product_id"
                        value="<?= $id_produk ?>"
                    >

                    <label for="jumlah">
                        Jumlah Produk
                    </label>

                    <div class="detail-quantity">

                        <button
                            type="button"
                            onclick="ubahJumlah(-1)"
                        >
                            −
                        </button>

                        <input
                            type="number"
                            name="jumlah"
                            id="jumlah"
                            value="1"
                            min="1"
                            max="<?= $stok ?>"
                            required
                        >

                        <button
                            type="button"
                            onclick="ubahJumlah(1)"
                        >
                            +
                        </button>

                    </div>


                    <div class="detail-action-buttons">

                        <button
                            type="submit"
                            class="btn-cart-detail"
                        >
                            🛒 Tambah ke Keranjang
                        </button>

                        <button
                            type="button"
                            class="btn-buy-detail"
                            onclick="beliSekarang()"
                        >
                            Beli Sekarang
                        </button>

                    </div>

                </form>

            <?php else: ?>

                <button class="btn-stock-empty" disabled>
                    Stok Sedang Habis
                </button>

            <?php endif; ?>

        </div>

    </section>

</main>


<footer class="shop-footer">

    <p>
        &copy; <?= date('Y') ?> TokoKita.
        Belanja mudah, pilihan lengkap.
    </p>

</footer>


<script>

// Mengatur jumlah produk
function ubahJumlah(perubahan) {

    const input = document.getElementById("jumlah");

    const minimum = parseInt(input.min);
    const maksimum = parseInt(input.max);

    let jumlah = parseInt(input.value) || 1;

    jumlah += perubahan;

    if (jumlah < minimum) {
        jumlah = minimum;
    }

    if (jumlah > maksimum) {
        jumlah = maksimum;
    }

    input.value = jumlah;
}


// Checkout langsung
function beliSekarang() {

    const jumlah = document.getElementById("jumlah").value;
    const stok = parseInt(document.getElementById("jumlah").max);

    if (jumlah < 1 || jumlah > stok) {
        alert("Jumlah produk tidak valid.");
        return;
    }

    const params = new URLSearchParams();

    params.append("product_id", "<?= $id_produk ?>");
    params.append("jumlah", jumlah);

    window.location.href = "checkout.php?" + params.toString();

}

</script>

</body>
</html>
