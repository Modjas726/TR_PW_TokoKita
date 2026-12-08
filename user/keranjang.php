
<?php
session_start();
require_once '../config/database.php';

// Pastikan user sudah login
if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['id'];

// Ambil atau buat keranjang user
$stmt = $conn->prepare("SELECT id FROM cart WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$resultCart = $stmt->get_result();

if ($resultCart->num_rows > 0) {
    $cart = $resultCart->fetch_assoc();
    $cart_id = $cart['id'];
} else {
    $stmt = $conn->prepare("INSERT INTO cart (user_id) VALUES (?)");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $cart_id = $conn->insert_id;
}

// Proses aksi keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // Update jumlah produk
    if ($aksi === 'update') {
        $item_id = (int) ($_POST['item_id'] ?? 0);
        $jumlah = (int) ($_POST['jumlah'] ?? 1);

        if ($jumlah < 1) {
            header("Location: keranjang.php?error=jumlah");
            exit;
        }

        // Pastikan item milik keranjang user
        $stmt = $conn->prepare("
            SELECT ci.id, p.stok
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.id
            WHERE ci.id = ? AND ci.cart_id = ?
        ");
        $stmt->bind_param("ii", $item_id, $cart_id);
        $stmt->execute();
        $item = $stmt->get_result()->fetch_assoc();

        if (!$item) {
            header("Location: keranjang.php?error=item");
            exit;
        }

        if ($jumlah > (int) $item['stok']) {
            header("Location: keranjang.php?error=stok");
            exit;
        }

        $stmt = $conn->prepare("
            UPDATE cart_items
            SET jumlah = ?
            WHERE id = ? AND cart_id = ?
        ");
        $stmt->bind_param("iii", $jumlah, $item_id, $cart_id);
        $stmt->execute();

        header("Location: keranjang.php?updated=1");
        exit;
    }

    // Hapus produk dari keranjang
    if ($aksi === 'hapus') {
        $item_id = (int) ($_POST['item_id'] ?? 0);

        $stmt = $conn->prepare("
            DELETE FROM cart_items
            WHERE id = ? AND cart_id = ?
        ");
        $stmt->bind_param("ii", $item_id, $cart_id);
        $stmt->execute();

        header("Location: keranjang.php?deleted=1");
        exit;
    }

    // Kosongkan keranjang
    if ($aksi === 'kosongkan') {
        $stmt = $conn->prepare("
            DELETE FROM cart_items
            WHERE cart_id = ?
        ");
        $stmt->bind_param("i", $cart_id);
        $stmt->execute();

        header("Location: keranjang.php?cleared=1");
        exit;
    }
}

// Ambil isi keranjang
$stmt = $conn->prepare("
    SELECT
        ci.id AS cart_item_id,
        ci.jumlah,
        p.id AS product_id,
        p.nama_produk,
        p.harga,
        p.stok,
        p.gambar
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    WHERE ci.cart_id = ?
    ORDER BY ci.id DESC
");
$stmt->bind_param("i", $cart_id);
$stmt->execute();
$result = $stmt->get_result();

$items = [];
$total = 0;
$checkoutBisa = true;

while ($row = $result->fetch_assoc()) {
    $row['subtotal'] = $row['harga'] * $row['jumlah'];
    $total += $row['subtotal'];

    if ($row['stok'] < $row['jumlah'] || $row['stok'] <= 0) {
        $checkoutBisa = false;
    }

    $items[] = $row;
}

$jumlahItem = count($items);

// Fungsi gambar produk
function gambarProduk($gambar) {
    $gambar = basename($gambar ?? '');

    $paths = [
        '../uploads/' . $gambar,
        '../uploads/produk/' . $gambar,
        '../uploads/products/' . $gambar,
        '../assets/images/' . $gambar
    ];

    foreach ($paths as $path) {
        if ($gambar !== '' && file_exists(__DIR__ . '/' . $path)) {
            return $path;
        }
    }

    return '../assets/no-image.png';
}

$namaUser = $_SESSION['nama'] ?? 'Pengguna';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - TokoKita</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #EAEFEF;
            color: #333446;
        }

        .navbar {
            background: #333446;
            padding: 18px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
            flex-wrap: wrap;
            gap: 15px;
        }

        .logo {
            font-size: 23px;
            font-weight: bold;
        }

        .nav-links {
            display: flex;
            gap: 22px;
            flex-wrap: wrap;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            font-size: 14px;
        }

        .nav-links a:hover {
            color: #B8CFCE;
        }

        .container {
            max-width: 1150px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .page-title {
            margin-bottom: 25px;
        }

        .page-title h1 {
            font-size: 28px;
            margin-bottom: 7px;
        }

        .page-title p {
            color: #7F8CAA;
        }

        .alert {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            background: #d8eee4;
            color: #246344;
        }

        .alert.error {
            background: #f8dddd;
            color: #a12d2d;
        }

        .cart-layout {
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 25px;
            align-items: start;
        }

        .cart-list,
        .summary {
            background: white;
            border-radius: 13px;
            padding: 22px;
            box-shadow: 0 4px 15px rgba(51, 52, 70, 0.06);
        }

        .cart-list h2,
        .summary h2 {
            font-size: 19px;
            margin-bottom: 20px;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr auto;
            gap: 18px;
            align-items: center;
            padding: 18px 0;
            border-bottom: 1px solid #EAEFEF;
        }

        .cart-item:first-of-type {
            padding-top: 0;
        }

        .product-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 10px;
            background: #EAEFEF;
        }

        .product-name {
            font-weight: bold;
            margin-bottom: 8px;
            font-size: 16px;
        }

        .product-price {
            color: #7F8CAA;
            margin-bottom: 8px;
        }

        .stock-info {
            font-size: 12px;
            color: #7F8CAA;
        }

        .stock-warning {
            color: #c0392b;
            font-size: 12px;
            margin-top: 5px;
        }

        .quantity-form {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
        }

        .quantity-form input {
            width: 65px;
            padding: 8px;
            border: 1px solid #B8CFCE;
            border-radius: 6px;
        }

        button {
            cursor: pointer;
            border: none;
            border-radius: 6px;
            padding: 9px 13px;
            font-weight: bold;
        }

        .btn-update {
            background: #B8CFCE;
            color: #333446;
        }

        .btn-delete {
            background: #f8dddd;
            color: #a12d2d;
            margin-top: 9px;
        }

        .item-subtotal {
            font-weight: bold;
            text-align: right;
            white-space: nowrap;
        }

        .summary {
            position: sticky;
            top: 20px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin: 15px 0;
            color: #7F8CAA;
        }

        .summary-total {
            border-top: 1px solid #EAEFEF;
            padding-top: 18px;
            margin-top: 18px;
            color: #333446;
            font-size: 19px;
            font-weight: bold;
        }

        .btn-checkout {
            display: block;
            width: 100%;
            background: #333446;
            color: white;
            text-align: center;
            text-decoration: none;
            padding: 14px;
            border-radius: 8px;
            margin-top: 20px;
            font-weight: bold;
        }

        .btn-checkout:hover {
            background: #7F8CAA;
        }

        .btn-disabled {
            background: #999;
            cursor: not-allowed;
        }

        .btn-clear {
            background: transparent;
            color: #a12d2d;
            padding: 8px 0;
            margin-top: 12px;
        }

        .empty-cart {
            text-align: center;
            padding: 55px 20px;
        }

        .empty-cart .icon {
            font-size: 55px;
            margin-bottom: 15px;
        }

        .empty-cart h2 {
            margin-bottom: 10px;
        }

        .empty-cart p {
            color: #7F8CAA;
            margin-bottom: 22px;
        }

        .btn-shop {
            display: inline-block;
            background: #333446;
            color: white;
            padding: 12px 22px;
            text-decoration: none;
            border-radius: 7px;
        }

        @media (max-width: 800px) {
            .cart-layout {
                grid-template-columns: 1fr;
            }

            .summary {
                position: static;
            }
        }

        @media (max-width: 500px) {
            .cart-item {
                grid-template-columns: 75px 1fr;
                gap: 12px;
            }

            .product-image {
                width: 75px;
                height: 75px;
            }

            .item-subtotal {
                grid-column: 2;
                text-align: left;
            }

            .navbar {
                padding: 16px 5%;
            }

            .nav-links {
                gap: 13px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">
    <div class="logo">TokoKita</div>

    <div class="nav-links">
        <a href="dashboard.php">Beranda</a>
        <a href="dashboard.php">Produk</a>
        <a href="keranjang.php">Keranjang</a>
        <a href="pesanan_saya.php">Pesanan Saya</a>
        <a href="../profil/index.php">Profil</a>
        <a href="../auth/logout.php">Logout</a>
    </div>
</nav>

<div class="container">

    <div class="page-title">
        <h1>Keranjang Belanja</h1>
        <p>Halo, <?= htmlspecialchars($namaUser); ?>. Periksa produk sebelum checkout.</p>
    </div>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert">Jumlah produk berhasil diperbarui.</div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert">Produk berhasil dihapus dari keranjang.</div>
    <?php endif; ?>

    <?php if (isset($_GET['cleared'])): ?>
        <div class="alert">Keranjang berhasil dikosongkan.</div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert error">
            <?php
            if ($_GET['error'] === 'stok') {
                echo 'Jumlah produk melebihi stok yang tersedia.';
            } elseif ($_GET['error'] === 'jumlah') {
                echo 'Jumlah produk minimal 1.';
            } else {
                echo 'Produk tidak ditemukan atau terjadi kesalahan.';
            }
            ?>
        </div>
    <?php endif; ?>

    <?php if ($jumlahItem > 0): ?>

        <div class="cart-layout">

            <div class="cart-list">
                <h2>Produk dalam Keranjang (<?= $jumlahItem; ?>)</h2>

                <?php foreach ($items as $item): ?>

                    <div class="cart-item">

                        <img
                            src="<?= htmlspecialchars(gambarProduk($item['gambar'])); ?>"
                            alt="<?= htmlspecialchars($item['nama_produk']); ?>"
                            class="product-image"
                        >

                        <div>
                            <div class="product-name">
                                <?= htmlspecialchars($item['nama_produk']); ?>
                            </div>

                            <div class="product-price">
                                Rp <?= number_format($item['harga'], 0, ',', '.'); ?>
                            </div>

                            <div class="stock-info">
                                Stok tersedia: <?= (int) $item['stok']; ?>
                            </div>

                            <?php if ($item['stok'] < $item['jumlah'] || $item['stok'] <= 0): ?>
                                <div class="stock-warning">
                                    Stok tidak mencukupi. Perbarui jumlah produk.
                                </div>
                            <?php endif; ?>

                            <form method="POST" class="quantity-form">
                                <input type="hidden" name="aksi" value="update">
                                <input type="hidden" name="item_id"
                                       value="<?= (int) $item['cart_item_id']; ?>">

                                <input
                                    type="number"
                                    name="jumlah"
                                    min="1"
                                    max="<?= (int) $item['stok']; ?>"
                                    value="<?= (int) $item['jumlah']; ?>"
                                    required
                                >

                                <button type="submit" class="btn-update">
                                    Update
                                </button>
                            </form>

                            <form method="POST"
                                  onsubmit="return confirm('Hapus produk ini dari keranjang?');">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="item_id"
                                       value="<?= (int) $item['cart_item_id']; ?>">

                                <button type="submit" class="btn-delete">
                                    Hapus
                                </button>
                            </form>
                        </div>

                        <div class="item-subtotal">
                            Rp <?= number_format($item['subtotal'], 0, ',', '.'); ?>
                        </div>

                    </div>

                <?php endforeach; ?>

                <form method="POST"
                      onsubmit="return confirm('Yakin ingin mengosongkan seluruh keranjang?');">
                    <input type="hidden" name="aksi" value="kosongkan">
                    <button type="submit" class="btn-clear">
                        Kosongkan Keranjang
                    </button>
                </form>
            </div>

            <div class="summary">
                <h2>Ringkasan Belanja</h2>

                <div class="summary-row">
                    <span>Total Produk</span>
                    <span><?= $jumlahItem; ?> produk</span>
                </div>

                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>
                        Rp <?= number_format($total, 0, ',', '.'); ?>
                    </span>
                </div>

                <div class="summary-row summary-total">
                    <span>Total</span>
                    <span>
                        Rp <?= number_format($total, 0, ',', '.'); ?>
                    </span>
                </div>

                <?php if ($checkoutBisa): ?>
                    <a href="checkout.php" class="btn-checkout">
                        Lanjut Checkout
                    </a>
                <?php else: ?>
                    <button class="btn-checkout btn-disabled" disabled>
                        Periksa Stok Produk
                    </button>
                <?php endif; ?>

            </div>

        </div>

    <?php else: ?>

        <div class="cart-list empty-cart">
            <div class="icon">🛒</div>
            <h2>Keranjang Masih Kosong</h2>
            <p>Belum ada produk yang ditambahkan ke keranjang.</p>
            <a href="dashboard.php" class="btn-shop">
                Mulai Belanja
            </a>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
