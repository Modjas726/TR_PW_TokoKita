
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

    
</head>
<body>


<!-- NAVBAR SAMA SEPERTI DASHBOARD -->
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
        <a href="keranjang.php" class="active">Keranjang</a>
        <a href="pesanan_saya.php">Pesanan Saya</a>
        <a href="../profil/index.php">Profil</a>
        <a href="../auth/logout.php" class="tk-logout">Logout</a>
    </nav>

</header>


<main class="checkout-container">

    <a href="keranjang.php" class="checkout-back">
    <span>←</span> Kembali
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
