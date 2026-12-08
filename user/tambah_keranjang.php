
<?php
session_start();
require_once '../config/database.php';

// Pastikan user sudah login
if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION['id'];

// Pastikan request menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit;
}

$product_id = (int) ($_POST['product_id'] ?? 0);
$jumlah = (int) ($_POST['jumlah'] ?? 1);

if ($product_id <= 0 || $jumlah <= 0) {
    header("Location: dashboard.php?error=produk");
    exit;
}

// Periksa produk dan stok
$stmt = $conn->prepare("
    SELECT id, nama_produk, stok
    FROM products
    WHERE id = ?
");
$stmt->bind_param("i", $product_id);
$stmt->execute();

$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    header("Location: dashboard.php?error=produk");
    exit;
}

if ($product['stok'] <= 0) {
    header("Location: detail_produk.php?id=" . $product_id . "&error=habis");
    exit;
}

if ($jumlah > $product['stok']) {
    header("Location: detail_produk.php?id=" . $product_id . "&error=stok");
    exit;
}

// Ambil keranjang milik user
$stmt = $conn->prepare("
    SELECT id
    FROM cart
    WHERE user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();

$cart = $stmt->get_result()->fetch_assoc();

if ($cart) {
    $cart_id = (int) $cart['id'];
} else {
    // Buat keranjang jika belum tersedia
    $stmt = $conn->prepare("
        INSERT INTO cart (user_id)
        VALUES (?)
    ");
    $stmt->bind_param("i", $user_id);

    if (!$stmt->execute()) {
        die("Gagal membuat keranjang: " . $conn->error);
    }

    $cart_id = $conn->insert_id;
}

// Periksa apakah produk sudah ada di keranjang
$stmt = $conn->prepare("
    SELECT id, jumlah
    FROM cart_items
    WHERE cart_id = ? AND product_id = ?
");
$stmt->bind_param("ii", $cart_id, $product_id);
$stmt->execute();

$cartItem = $stmt->get_result()->fetch_assoc();

if ($cartItem) {
    // Tambahkan jumlah jika produk sudah ada
    $jumlahBaru = (int) $cartItem['jumlah'] + $jumlah;

    if ($jumlahBaru > $product['stok']) {
        header("Location: detail_produk.php?id=" . $product_id . "&error=stok");
        exit;
    }

    $stmt = $conn->prepare("
        UPDATE cart_items
        SET jumlah = ?
        WHERE id = ? AND cart_id = ?
    ");
    $stmt->bind_param(
        "iii",
        $jumlahBaru,
        $cartItem['id'],
        $cart_id
    );

    if (!$stmt->execute()) {
        die("Gagal memperbarui keranjang: " . $conn->error);
    }
} else {
    // Masukkan produk baru ke keranjang
    $stmt = $conn->prepare("
        INSERT INTO cart_items (cart_id, product_id, jumlah)
        VALUES (?, ?, ?)
    ");
    $stmt->bind_param(
        "iii",
        $cart_id,
        $product_id,
        $jumlah
    );

    if (!$stmt->execute()) {
        die("Gagal menambahkan produk: " . $conn->error);
    }
}

// Kembali ke halaman keranjang
header("Location: keranjang.php?added=1");
exit;
?>
