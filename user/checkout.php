
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION['id'];
$pesan = "";
$produkCheckout = [];
$total = 0;

// Ambil data pengguna
$stmtUser = $conn->prepare(
    "SELECT nama, email, no_hp, alamat FROM users WHERE id = ?"
);
$stmtUser->bind_param("i", $user_id);
$stmtUser->execute();
$user = $stmtUser->get_result()->fetch_assoc();

if (!$user) {
    die("Data pengguna tidak ditemukan.");
}

// Tentukan sumber checkout: beli langsung atau keranjang
$product_id = isset($_GET['product_id'])
    ? (int) $_GET['product_id']
    : (int) ($_POST['product_id'] ?? 0);

$jumlahLangsung = isset($_GET['jumlah'])
    ? (int) $_GET['jumlah']
    : (int) ($_POST['jumlah'] ?? 1);

if ($product_id > 0) {
    $stmt = $conn->prepare(
        "SELECT id, nama_produk, harga, stok, gambar
         FROM products WHERE id = ?"
    );
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $produk = $stmt->get_result()->fetch_assoc();

    if ($produk && $jumlahLangsung > 0) {
        $produkCheckout[] = [
            "id" => (int) $produk['id'],
            "nama_produk" => $produk['nama_produk'],
            "harga" => (float) $produk['harga'],
            "stok" => (int) $produk['stok'],
            "jumlah" => $jumlahLangsung,
            "gambar" => $produk['gambar']
        ];
    }
} else {
    $stmt = $conn->prepare(
        "SELECT p.id, p.nama_produk, p.harga, p.stok,
                p.gambar, ci.jumlah
         FROM cart c
         JOIN cart_items ci ON c.id = ci.cart_id
         JOIN products p ON ci.product_id = p.id
         WHERE c.user_id = ?"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $produkCheckout[] = [
            "id" => (int) $row['id'],
            "nama_produk" => $row['nama_produk'],
            "harga" => (float) $row['harga'],
            "stok" => (int) $row['stok'],
            "jumlah" => (int) $row['jumlah'],
            "gambar" => $row['gambar']
        ];
    }
}

// Hitung total
foreach ($produkCheckout as $item) {
    $total += $item['harga'] * $item['jumlah'];
}

if (empty($produkCheckout)) {
    $pesan = "Produk tidak ditemukan atau keranjang masih kosong.";
}

// Proses pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buat_pesanan'])) {
    $alamat = trim($_POST['alamat_pengiriman'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $metode = $_POST['metode_pembayaran'] ?? '';

    $metodeValid = ['COD', 'Transfer Bank'];

    if ($alamat === '' || $no_hp === '') {
        $pesan = "Alamat dan nomor HP wajib diisi.";
    } elseif (!in_array($metode, $metodeValid, true)) {
        $pesan = "Metode pembayaran tidak valid.";
    } elseif (empty($produkCheckout)) {
        $pesan = "Tidak ada produk untuk dipesan.";
    } else {
        try {
            $conn->begin_transaction();

            $totalPesanan = 0;

            // Validasi stok terbaru dari database
            foreach ($produkCheckout as $item) {
                $stmtStok = $conn->prepare(
                    "SELECT nama_produk, harga, stok
                     FROM products WHERE id = ? FOR UPDATE"
                );
                $stmtStok->bind_param("i", $item['id']);
                $stmtStok->execute();
                $dataProduk = $stmtStok->get_result()->fetch_assoc();

                if (!$dataProduk || $item['jumlah'] < 1 ||
                    $item['jumlah'] > (int) $dataProduk['stok']) {
                    throw new Exception(
                        "Stok produk " . $item['nama_produk'] .
                        " tidak mencukupi."
                    );
                }

                $totalPesanan +=
                    (float) $dataProduk['harga'] * $item['jumlah'];
            }

            // Simpan pesanan
            $stmtOrder = $conn->prepare(
                "INSERT INTO orders
                 (user_id, total_harga, alamat_pengiriman,
                  no_hp, metode_pembayaran)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $stmtOrder->bind_param(
                "idsss",
                $user_id,
                $totalPesanan,
                $alamat,
                $no_hp,
                $metode
            );
            $stmtOrder->execute();

            $order_id = $conn->insert_id;

            // Simpan detail pesanan dan kurangi stok
            foreach ($produkCheckout as $item) {
                $stmtProduk = $conn->prepare(
                    "SELECT nama_produk, harga
                     FROM products WHERE id = ?"
                );
                $stmtProduk->bind_param("i", $item['id']);
                $stmtProduk->execute();
                $dataProduk = $stmtProduk->get_result()->fetch_assoc();

                $harga = (float) $dataProduk['harga'];
                $subtotal = $harga * $item['jumlah'];
                $namaProduk = $dataProduk['nama_produk'];

                $stmtDetail = $conn->prepare(
                    "INSERT INTO order_items
                     (order_id, product_id, nama_produk,
                      harga, jumlah, subtotal)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );

                $stmtDetail->bind_param(
                    "iisdid",
                    $order_id,
                    $item['id'],
                    $namaProduk,
                    $harga,
                    $item['jumlah'],
                    $subtotal
                );
                $stmtDetail->execute();

                $stmtUpdateStok = $conn->prepare(
                    "UPDATE products
                     SET stok = stok - ?
                     WHERE id = ?"
                );
                $stmtUpdateStok->bind_param(
                    "ii",
                    $item['jumlah'],
                    $item['id']
                );
                $stmtUpdateStok->execute();
            }

            // Jika checkout berasal dari keranjang, kosongkan keranjang
            if ($product_id <= 0) {
                $stmtCart = $conn->prepare(
                    "SELECT id FROM cart WHERE user_id = ?"
                );
                $stmtCart->bind_param("i", $user_id);
                $stmtCart->execute();
                $cart = $stmtCart->get_result()->fetch_assoc();

                if ($cart) {
                    $stmtClear = $conn->prepare(
                        "DELETE FROM cart_items WHERE cart_id = ?"
                    );
                    $stmtClear->bind_param("i", $cart['id']);
                    $stmtClear->execute();
                }
            }

            $conn->commit();

            header("Location: pesanan_saya.php?success=1");
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $pesan = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - TokoKita</title>
    <link rel="stylesheet" href="../assets/style.css?v=20261209">

    <style>
        .checkout-container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 20px;
        }

        .checkout-title {
            color: #333446;
            margin-bottom: 25px;
        }

        .checkout-layout {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 25px;
            align-items: start;
        }

        .checkout-card {
            background: #fff;
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(0,0,0,.06);
            margin-bottom: 20px;
        }

        .checkout-card h3 {
            color: #333446;
            margin-top: 0;
            margin-bottom: 20px;
        }

        .checkout-form label {
            display: block;
            font-weight: 600;
            margin: 15px 0 7px;
            color: #333446;
        }

        .checkout-form input,
        .checkout-form textarea,
        .checkout-form select {
            width: 100%;
            padding: 12px;
            border: 1px solid #d5dadd;
            border-radius: 8px;
            box-sizing: border-box;
            font: inherit;
        }

        .checkout-form textarea {
            min-height: 100px;
            resize: vertical;
        }

        .checkout-item {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 14px 0;
            border-bottom: 1px solid #eee;
        }

        .checkout-item strong {
            color: #333446;
        }

        .checkout-total {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            font-size: 18px;
            font-weight: 700;
            color: #333446;
        }

        .checkout-button {
            width: 100%;
            border: none;
            background: #333446;
            color: white;
            padding: 14px;
            border-radius: 9px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
        }

        .checkout-button:hover {
            background: #7F8CAA;
        }

        .checkout-alert {
            background: #fff0f0;
            color: #a83232;
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .checkout-back {
            color: #333446;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 20px;
        }

        @media(max-width: 750px) {
            .checkout-layout {
                grid-template-columns: 1fr;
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

<main class="checkout-container">

    <a href="keranjang.php" class="checkout-back">
        ← Kembali
    </a>

    <h2 class="checkout-title">Checkout Pesanan</h2>

    <?php if ($pesan): ?>
        <div class="checkout-alert">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($produkCheckout)): ?>

    <form method="POST" class="checkout-form">
        <?php if ($product_id > 0): ?>
            <input type="hidden" name="product_id"
                   value="<?= $product_id ?>">
            <input type="hidden" name="jumlah"
                   value="<?= $jumlahLangsung ?>">
        <?php endif; ?>

        <div class="checkout-layout">

            <section>
                <div class="checkout-card">
                    <h3>Informasi Pengiriman</h3>

                    <label>Nama Penerima</label>
                    <input type="text"
                           value="<?= htmlspecialchars($user['nama']) ?>"
                           readonly>

                    <label>Nomor HP</label>
                    <input type="text" name="no_hp"
                           value="<?= htmlspecialchars($user['no_hp'] ?? '') ?>"
                           required>

                    <label>Alamat Pengiriman</label>
                    <textarea name="alamat_pengiriman"
                              required><?= htmlspecialchars($user['alamat'] ?? '') ?></textarea>
                </div>

                <div class="checkout-card">
                    <h3>Metode Pembayaran</h3>

                    <label for="metode_pembayaran">
                        Pilih Pembayaran
                    </label>

                    <select name="metode_pembayaran"
                            id="metode_pembayaran" required>
                        <option value="">-- Pilih Pembayaran --</option>
                        <option value="COD">COD (Bayar di Tempat)</option>
                        <option value="Transfer Bank">Transfer Bank</option>
                    </select>
                </div>
            </section>

            <aside class="checkout-card">
                <h3>Ringkasan Pesanan</h3>

                <?php foreach ($produkCheckout as $item): ?>
                    <div class="checkout-item">
                        <div>
                            <strong>
                                <?= htmlspecialchars($item['nama_produk']) ?>
                            </strong>
                            <div>
                                <?= $item['jumlah'] ?> ×
                                Rp <?= number_format($item['harga'], 0, ',', '.') ?>
                            </div>
                        </div>

                        <strong>
                            Rp <?= number_format(
                                $item['harga'] * $item['jumlah'],
                                0, ',', '.'
                            ) ?>
                        </strong>
                    </div>
                <?php endforeach; ?>

                <div class="checkout-total">
                    <span>Total</span>
                    <span>
                        Rp <?= number_format($total, 0, ',', '.') ?>
                    </span>
                </div>

                <button type="submit" name="buat_pesanan"
                        class="checkout-button"
                        onclick="return confirm('Buat pesanan sekarang?')">
                    Buat Pesanan
                </button>
            </aside>

        </div>
    </form>

    <?php endif; ?>

</main>

</body>
</html>
