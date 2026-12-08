
<?php
session_start();
include "../config/database.php";

// Cek login user
if (!isset($_SESSION['id'], $_SESSION['role']) ||
    $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION['id'];

// Ambil ID pesanan dari URL
$order_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($order_id <= 0) {
    header("Location: pesanan_saya.php");
    exit;
}

// Ambil detail pesanan milik user yang sedang login
$query_pesanan = mysqli_prepare($conn, "
    SELECT *
    FROM orders
    WHERE id = ? AND user_id = ?
");

mysqli_stmt_bind_param($query_pesanan, "ii", $order_id, $user_id);
mysqli_stmt_execute($query_pesanan);

$result_pesanan = mysqli_stmt_get_result($query_pesanan);
$pesanan = mysqli_fetch_assoc($result_pesanan);

// Jika pesanan tidak ditemukan atau bukan milik user
if (!$pesanan) {
    http_response_code(404);
    exit("Pesanan tidak ditemukan atau kamu tidak memiliki akses.");
}

// Ambil produk dalam pesanan
$query_item = mysqli_prepare($conn, "
    SELECT *
    FROM order_items
    WHERE order_id = ?
");

mysqli_stmt_bind_param($query_item, "i", $order_id);
mysqli_stmt_execute($query_item);

$result_item = mysqli_stmt_get_result($query_item);

// Status pesanan
$status = $pesanan['status'];

$tahapan = [
    'Menunggu',
    'Diproses',
    'Dikirim',
    'Selesai'
];

$index_status = array_search($status, $tahapan);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Pesanan - TokoKita</title>

    <link rel="stylesheet" href="../assets/style.css">
</head>

<body class="detail-pesanan-page">

<header class="tk-header">

    <a href="dashboard.php" class="tk-brand">
        <span class="tk-brand-icon">🛍️</span>

        <span class="tk-brand-name">
            Toko<span>Kita</span>
            <small>Belanja mudah, pilihan lengkap</small>
        </span>
    </a>

    <nav class="tk-nav">
        <a href="dashboard.php">🏠 Beranda</a>
        <a href="keranjang.php">🛒 Keranjang</a>
        <a href="pesanan_saya.php" class="active">📋 Pesanan Saya</a>
        <a href="../auth/logout.php" class="tk-logout">🚪 Logout</a>
    </nav>

</header>

<div class="detail-pesanan-container">

    <!-- JUDUL -->
    <div class="detail-heading">
        <div>
            <h1>Detail Pesanan #<?php echo (int)$pesanan['id']; ?></h1>

            <p>
                Tanggal pesanan:
                <?php
                echo date(
                    'd F Y, H:i',
                    strtotime($pesanan['created_at'])
                );
                ?>
            </p>
        </div>

        <a href="pesanan_saya.php" class="btn-kembali-pesanan">
            ← Kembali
        </a>
    </div>

    <!-- STATUS PESANAN -->
    <section class="detail-section">

        <div class="section-heading">
            <h2>Status Pesanan</h2>

            <span class="status-pesanan
                <?php
                echo $status === 'Selesai' ? 'status-selesai' :
                    ($status === 'Dikirim' ? 'status-dikirim' :
                    ($status === 'Diproses' ? 'status-diproses' :
                    ($status === 'Dibatalkan' ? 'status-dibatalkan' : 'status-menunggu')));
                ?>">
                <?php echo htmlspecialchars($status); ?>
            </span>
        </div>

        <?php if ($status === 'Dibatalkan') { ?>

            <div class="status-batal-info">
                <span>✖</span>
                <div>
                    <strong>Pesanan Dibatalkan</strong>
                    <p>Pesanan ini telah dibatalkan dan tidak dilanjutkan.</p>
                </div>
            </div>

        <?php } else { ?>

            <div class="timeline-pesanan">

                <?php foreach ($tahapan as $i => $tahap) {

                    $aktif = ($index_status !== false && $i <= $index_status);
                    $sekarang = ($index_status !== false && $i === $index_status);
                ?>

                    <div class="timeline-item
                        <?php echo $aktif ? 'selesai' : ''; ?>
                        <?php echo $sekarang ? 'sekarang' : ''; ?>">

                        <div class="timeline-icon">
                            <?php echo $aktif ? '✓' : ''; ?>
                        </div>

                        <div class="timeline-label">
                            <strong><?php echo $tahap; ?></strong>

                            <?php if ($sekarang) { ?>
                                <small>Status saat ini</small>
                            <?php } ?>

                        </div>

                    </div>

                <?php } ?>

            </div>

        <?php } ?>

    </section>

    <!-- INFORMASI PENGIRIMAN DAN PEMBAYARAN -->
    <section class="detail-section">

        <h2>Informasi Pesanan</h2>

        <div class="detail-info-grid">

            <div class="detail-info-box">
                <span>Nama Penerima</span>
                <strong>
                    <?php echo htmlspecialchars($_SESSION['nama']); ?>
                </strong>
            </div>

            <div class="detail-info-box">
                <span>Nomor HP</span>
                <strong>
                    <?php echo htmlspecialchars($pesanan['no_hp']); ?>
                </strong>
            </div>

            <div class="detail-info-box detail-alamat">
                <span>Alamat Pengiriman</span>
                <strong>
                    <?php echo nl2br(htmlspecialchars($pesanan['alamat_pengiriman'])); ?>
                </strong>
            </div>

            <div class="detail-info-box">
                <span>Metode Pembayaran</span>
                <strong>
                    <?php echo htmlspecialchars($pesanan['metode_pembayaran']); ?>
                </strong>
            </div>

        </div>

    </section>

    <!-- PRODUK YANG DIBELI -->
    <section class="detail-section">

        <h2>Produk yang Dibeli</h2>

        <div class="tabel-scroll">

            <table class="tabel-detail-produk">

                <thead>
                    <tr>
                        <th>Nama Produk</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($result_item) > 0) { ?>

                        <?php while ($item = mysqli_fetch_assoc($result_item)) { ?>

                            <tr>
                                <td>
                                    <?php echo htmlspecialchars($item['nama_produk']); ?>
                                </td>

                                <td>
                                    Rp<?php echo number_format($item['harga'], 0, ',', '.'); ?>
                                </td>

                                <td>
                                    <?php echo (int)$item['jumlah']; ?>
                                </td>

                                <td>
                                    Rp<?php echo number_format($item['subtotal'], 0, ',', '.'); ?>
                                </td>
                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="4" class="pesanan-kosong">
                                Tidak ada produk dalam pesanan ini.
                            </td>
                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

        <div class="detail-total">

            <span>Total Pembayaran</span>

            <strong>
                Rp<?php echo number_format(
                    $pesanan['total_harga'],
                    0,
                    ',',
                    '.'
                ); ?>
            </strong>

        </div>

    </section>

</div>

</body>
</html>
