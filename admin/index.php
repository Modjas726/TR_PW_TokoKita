
<?php
session_start();
include "../config/database.php";

// Cek apakah yang login adalah Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}


// Menghitung jumlah produk
$produk = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM products"
));

// Menghitung jumlah pengguna
$pengguna = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM users WHERE role='user'"
));

// Menghitung jumlah penjualan (pesanan tidak dibatalkan)
$penjualan = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE status != 'Dibatalkan'"
));

// Menghitung total pendapatan (pesanan tidak dibatalkan)
$pendapatan = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total_harga), 0) AS total
     FROM orders
     WHERE status != 'Dibatalkan'"
));

// Mengambil 5 pesanan terbaru
$query_pesanan = mysqli_query($conn, "
    SELECT orders.*, users.nama
    FROM orders
    LEFT JOIN users ON orders.user_id = users.id
    ORDER BY orders.created_at DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - TokoKita</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<header class="tk-header">
    <a href="index.php" class="tk-brand">
        <span class="tk-brand-icon">🛍️</span>
        <span class="tk-brand-name">
            Toko<span>Kita</span>
            <small>Admin Panel</small>
        </span></a>
    <nav class="tk-nav">
        <a href="index.php" class="active">🏠 Dashboard</a>
        <a href="produk.php">📦 Produk</a>
        <a href="pesanan.php">🧾 Pesanan</a>
        <a href="pengguna.php">👥 Pengguna</a>
        <a href="../auth/logout.php" class="tk-logout">🚪 Logout</a>

    </nav>
</header>


<div class="container">

    <!-- BAGIAN WELCOME -->
    <div class="welcome">
        <h1>Dashboard Admin</h1>

        <p>
            Selamat datang,
            <?php echo htmlspecialchars($_SESSION['nama']); ?>!
        </p>

        <p>Anda login sebagai Administrator TokoKita.</p>
    </div>

    <!-- STATISTIK ADMIN -->

<div class="statistik-wrapper">

    <h2>Ringkasan Statistik</h2>

    <table class="statistik-table">
        <thead>
            <tr>
                <th>👥 Total Pengguna</th>
                <th>🛍️ Total Penjualan</th>
                <th>💰 Total Pendapatan</th>
                <th>📦 Total Produk</th>
            </tr>
        </thead>

        <tbody>
            <tr>
                <td>
                    <?php echo number_format($pengguna['total']); ?>
                    <small>Pengguna terdaftar</small>
                </td>

                <td>
                    <?php echo number_format($penjualan['total']); ?>
                    <small>Pesanan tidak dibatalkan</small>
                </td>

                <td>
                    Rp<?php echo number_format($pendapatan['total'], 0, ',', '.'); ?>
                    <small>Akumulasi pendapatan</small>
                </td>

                <td>
                    <?php echo number_format($produk['total']); ?>
                    <small>Produk dalam katalog</small>
                </td>
            </tr>
        </tbody>
    </table>


    <!-- TABEL PESANAN TERBARU -->
    <div class="tabel">

        <h2>Pesanan Terbaru</h2>

        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Pengguna</th>
                    <th>Total Harga</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                </tr>
            </thead>

            <tbody>
                <?php
                $no = 1;

                if (mysqli_num_rows($query_pesanan) > 0) {
                    while ($row = mysqli_fetch_assoc($query_pesanan)) {
                ?>

                <tr>
                    <td><?php echo $no++; ?></td>

                    <td>
                        <?php echo htmlspecialchars($row['nama'] ?? 'Pengguna tidak ditemukan'); ?>
                    </td>

                    <td>
                        Rp<?php echo number_format($row['total_harga'], 0, ',', '.'); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['status']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['created_at']); ?>
                    </td>
                </tr>

                <?php
                    }
                } else {
                    echo "<tr><td colspan='5'>Belum ada pesanan.</td></tr>";
                }
                ?>
            </tbody>
        </table>

    </div>
</div>

</body>
</html>

