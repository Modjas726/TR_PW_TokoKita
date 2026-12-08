
<?php
session_start();
include "../config/database.php";

// Cek login admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

// Pastikan request menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: produk.php");
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    header("Location: produk.php");
    exit;
}

// Ambil data produk
$stmt = mysqli_prepare(
    $conn,
    "SELECT gambar FROM products WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$produk = mysqli_fetch_assoc($result);

if (!$produk) {
    header("Location: produk.php?pesan=tidak_ditemukan");
    exit;
}

// Cek apakah produk pernah digunakan dalam pesanan
$stmt_cek = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM order_items
     WHERE product_id = ?"
);

mysqli_stmt_bind_param($stmt_cek, "i", $id);
mysqli_stmt_execute($stmt_cek);

$result_cek = mysqli_stmt_get_result($stmt_cek);
$data_cek = mysqli_fetch_assoc($result_cek);

if ((int)$data_cek['total'] > 0) {

    // Jika pernah dibeli, nonaktifkan produk
    $stmt_update = mysqli_prepare(
        $conn,
        "UPDATE products
         SET status_produk = 'Nonaktif'
         WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt_update, "i", $id);
    mysqli_stmt_execute($stmt_update);

    header("Location: produk.php?pesan=dinonaktifkan");
    exit;

} else {

    // Jika belum pernah dibeli, hapus permanen
    $stmt_hapus = mysqli_prepare(
        $conn,
        "DELETE FROM products WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt_hapus, "i", $id);

    if (mysqli_stmt_execute($stmt_hapus)) {

        // Hapus file gambar produk jika tersedia
        if (!empty($produk['gambar'])) {

            $nama_file = basename($produk['gambar']);

            $file = "../uploads/produk/" . $nama_file;

            if (is_file($file)) {
                unlink($file);
            }
        }

        header("Location: produk.php?pesan=terhapus");
        exit;

    } else {

        echo "Produk gagal dihapus: " .
             htmlspecialchars(mysqli_error($conn));

        echo '<br><a href="produk.php">Kembali</a>';
        exit;
    }
}
