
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

    <style>
        .orders-container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 20px;
        }

        .orders-heading {
            margin-bottom: 25px;
        }

        .orders-heading h2 {
            color: #333446;
            margin-bottom: 8px;
        }

        .orders-heading p {
            color: #7F8CAA;
        }

        .order-card {
            background: #fff;
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 22px;
            box-shadow: 0 4px 18px rgba(0,0,0,.06);
        }

        .order-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            padding-bottom: 16px;
            border-bottom: 1px solid #eee;
        }

        .order-number {
            color: #333446;
            font-weight: 700;
        }

        .order-date {
            color: #888;
            font-size: 13px;
            margin-top: 5px;
        }

        .order-status {
            padding: 7px 13px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .status-menunggu {
            background: #fff3cd;
            color: #856404;
        }

        .status-diproses {
            background: #dce8ff;
            color: #2855a3;
        }

        .status-dikirim {
            background: #d8f0ff;
            color: #17658c;
        }

        .status-selesai {
            background: #d8f3df;
            color: #23743a;
        }

        .status-dibatalkan {
            background: #ffe0e0;
            color: #a83232;
        }

        .order-products {
            padding: 16px 0;
        }

        .order-product {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 10px 0;
        }

        .order-product-name {
            color: #333446;
            font-weight: 600;
        }

        .order-product-info {
            color: #777;
            font-size: 14px;
            margin-top: 5px;
        }

        .order-product-price {
            color: #333446;
            font-weight: 600;
            white-space: nowrap;
        }

        .order-information {
            background: #f5f7f8;
            border-radius: 10px;
            padding: 15px;
            margin-top: 10px;
            font-size: 14px;
            color: #555;
        }

        .order-information p {
            margin: 7px 0;
        }

        .order-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            border-top: 1px solid #eee;
            padding-top: 18px;
            margin-top: 15px;
        }

        .order-total-label {
            color: #777;
            font-size: 14px;
        }

        .order-total {
            color: #333446;
            font-size: 20px;
            font-weight: 700;
        }

        .empty-orders {
            background: white;
            padding: 50px 20px;
            text-align: center;
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(0,0,0,.05);
        }

        .empty-orders h3 {
            color: #333446;
        }

        .empty-orders p {
            color: #777;
        }

        .btn-shop {
            display: inline-block;
            background: #333446;
            color: white;
            padding: 11px 20px;
            border-radius: 8px;
            text-decoration: none;
            margin-top: 12px;
        }

        .btn-shop:hover {
            background: #7F8CAA;
        }

        @media(max-width: 600px) {
            .order-product {
                flex-direction: column;
            }

            .order-bottom {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<header class="shop-header">
    <nav class="shop-navbar">
        <a href="dashboard.php" class="shop-brand">TokoKita</a>

        <div class="shop-nav">
            <a href="dashboard.php">Beranda</a>
            <a href="keranjang.php">Keranjang</a>
            <a href="pesanan_saya.php">Pesanan Saya</a>
            <a href="../profil/index.php">Profil</a>
        </div>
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
