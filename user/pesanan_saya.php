
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION['id'];

// Ambil seluruh pesanan milik pengguna
$stmt = $conn->prepare(
    "SELECT id, total_harga, alamat_pengiriman, no_hp,
            metode_pembayaran, status, created_at
     FROM orders
     WHERE user_id = ?
     ORDER BY created_at DESC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$pesanan = [];

while ($row = $result->fetch_assoc()) {
    $pesanan[] = $row;
}

// Ambil detail produk setiap pesanan
$detailPesanan = [];

$stmtDetail = $conn->prepare(
    "SELECT nama_produk, harga, jumlah, subtotal
     FROM order_items
     WHERE order_id = ?"
);

foreach ($pesanan as $order) {
    $order_id = (int) $order['id'];

    $stmtDetail->bind_param("i", $order_id);
    $stmtDetail->execute();

    $detailPesanan[$order_id] =
        $stmtDetail->get_result()->fetch_all(MYSQLI_ASSOC);
}

function rupiah($angka) {
    return "Rp " . number_format((float) $angka, 0, ',', '.');
}

function statusClass($status) {
    switch ($status) {
        case 'Selesai':
            return 'status-selesai';
        case 'Dikirim':
            return 'status-dikirim';
        case 'Diproses':
            return 'status-diproses';
        case 'Dibatalkan':
            return 'status-dibatalkan';
        default:
            return 'status-menunggu';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pesanan Saya - TokoKita</title>

    <link rel="stylesheet" href="../assets/style.css?v=20261209">

    
</head>

<body>


<header class="tk-header">
    <a href="dashboard.php" class="tk-brand">
        <div class="tk-brand-icon">🛍️</div>
        <div class="tk-brand-name">
            Toko<span>Kita</span>
            <small>Belanja mudah, pilihan lengkap</small>
        </div>
    </a>

    <nav class="tk-nav">
        <a href="dashboard.php">Beranda</a>
        <a href="dashboard.php">Produk</a>
        <a href="keranjang.php">Keranjang</a>
        <a href="pesanan_saya.php">Pesanan Saya</a>
        <a href="../profil/index.php">Profil</a>
        <a href="../auth/logout.php" class="tk-logout">Logout</a>
    </nav>
</header>


<main class="orders-container">

    <div class="orders-heading">
        <h2>Pesanan Saya</h2>
        <p>Lihat riwayat dan status pesanan kamu di TokoKita.</p>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div style="background:#d8f3df;color:#23743a;padding:14px;border-radius:8px;margin-bottom:20px;">
            Pesanan berhasil dibuat!
        </div>
    <?php endif; ?>

    <?php if (empty($pesanan)): ?>

        <div class="empty-orders">
            <h3>Belum Ada Pesanan</h3>
            <p>Kamu belum memiliki riwayat pembelian.</p>
            <a href="dashboard.php" class="btn-shop">
                Mulai Belanja
            </a>
        </div>

    <?php else: ?>

        <?php foreach ($pesanan as $order): ?>

            <section class="order-card">

                <div class="order-top">
                    <div>
                        <div class="order-number">
                            Pesanan #<?= (int) $order['id'] ?>
                        </div>

                        <div class="order-date">
                            <?= date(
                                'd M Y, H:i',
                                strtotime($order['created_at'])
                            ) ?>
                        </div>
                    </div>

                    <span class="order-status <?= statusClass($order['status']) ?>">
                        <?= htmlspecialchars($order['status']) ?>
                    </span>
                </div>

                <div class="order-products">

                    <?php foreach ($detailPesanan[$order['id']] as $item): ?>

                        <div class="order-product">
                            <div>
                                <div class="order-product-name">
                                    <?= htmlspecialchars($item['nama_produk']) ?>
                                </div>

                                <div class="order-product-info">
                                    <?= rupiah($item['harga']) ?>
                                    × <?= (int) $item['jumlah'] ?>
                                </div>
                            </div>

                            <div class="order-product-price">
                                <?= rupiah($item['subtotal']) ?>
                            </div>
                        </div>

                    <?php endforeach; ?>

                </div>

                <div class="order-information">
                    <p>
                        <strong>Alamat:</strong>
                        <?= nl2br(htmlspecialchars($order['alamat_pengiriman'])) ?>
                    </p>

                    <p>
                        <strong>Nomor HP:</strong>
                        <?= htmlspecialchars($order['no_hp']) ?>
                    </p>

                    <p>
                        <strong>Pembayaran:</strong>
                        <?= htmlspecialchars($order['metode_pembayaran'] ?? '-') ?>
                    </p>
                </div>

                <div class="order-bottom">
                    <div class="order-total-label">
                        Total Pembayaran
                    </div>

                    <div class="order-total">
                        <?= rupiah($order['total_harga']) ?>
                    </div>
                </div>

            </section>

        <?php endforeach; ?>

    <?php endif; ?>

</main>

</body>
</html>
