
<?php
session_start();
include "../config/database.php";

if (
    !isset($_SESSION['id'], $_SESSION['role']) ||
    $_SESSION['role'] !== 'user'
) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION['id'];

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !isset($_POST['product_id'], $_POST['jumlah'])
) {
    header("Location: dashboard.php");
    exit;
}

$product_id = (int) $_POST['product_id'];
$jumlah = (int) $_POST['jumlah'];

if ($product_id <= 0 || $jumlah <= 0) {
    echo "Data produk atau jumlah tidak valid.";
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, nama_produk, stok, status_produk
     FROM products
     WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$produk = mysqli_fetch_assoc($result);

if (!$produk) {
    echo "Produk tidak ditemukan.";
    exit;
}

// Pastikan produk masih aktif
if ($produk['status_produk'] !== 'Aktif') {
    echo "Maaf, produk ini sudah tidak tersedia.";
    exit;
}

// Pastikan stok mencukupi
if ($produk['stok'] < $jumlah) {
    echo "Stok produk tidak mencukupi.";
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM cart WHERE user_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$cart = mysqli_fetch_assoc($result);

if ($cart) {

    $cart_id = (int) $cart['id'];

} else {

    // Buat keranjang baru jika belum tersedia
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO cart (user_id) VALUES (?)"
    );

    mysqli_stmt_bind_param($stmt, "i", $user_id);

    if (!mysqli_stmt_execute($stmt)) {
        echo "Gagal membuat keranjang.";
        exit;
    }

    $cart_id = mysqli_insert_id($conn);
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, jumlah
     FROM cart_items
     WHERE cart_id = ? AND product_id = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $cart_id,
    $product_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$item = mysqli_fetch_assoc($result);

if ($item) {

    // Produk sudah ada di keranjang
    $jumlah_baru = (int) $item['jumlah'] + $jumlah;

    // Cek total jumlah dengan stok
    if ($jumlah_baru > $produk['stok']) {
        echo "Jumlah produk melebihi stok yang tersedia.";
        exit;
    }

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE cart_items
         SET jumlah = ?
         WHERE id = ? AND cart_id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "iii",
        $jumlah_baru,
        $item['id'],
        $cart_id
    );

    if (!mysqli_stmt_execute($stmt)) {
        echo "Gagal memperbarui jumlah produk.";
        exit;
    }

} else {

    // Produk belum ada di keranjang
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO cart_items
         (cart_id, product_id, jumlah)
         VALUES (?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "iii",
        $cart_id,
        $product_id,
        $jumlah
    );

    if (!mysqli_stmt_execute($stmt)) {
        echo "Gagal menambahkan produk ke keranjang.";
        exit;
    }
}

header("Location: keranjang.php");
exit;

?>
