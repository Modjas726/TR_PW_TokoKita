
<?php
session_start();
include "../config/database.php";

// Cek login user
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['id'];

// Mengambil seluruh pesanan milik user
$query = "SELECT * FROM orders
          WHERE user_id = ?
          ORDER BY created_at DESC";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat Pesanan - TokoKita</title>

    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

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

<div class="riwayat-container">

    <h1>Riwayat Pesanan Saya</h1>

    <p>
        Halo, <?php echo htmlspecialchars($_SESSION['nama']); ?>!
        Berikut daftar pesanan kamu.
    </p>

    <div class="riwayat-card">

        <h2>Daftar Pesanan</h2>

        <div class="tabel-scroll">

            <table class="tabel-riwayat">

                <thead>
                    <tr>
                        <th>ID Pesanan</th>
                        <th>Tanggal</th>
                        <th>Total Harga</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($result) > 0) { ?>

                        <?php while ($pesanan = mysqli_fetch_assoc($result)) { ?>

                            <?php
                            $status = $pesanan['status'];

                            $class_status = 'status-menunggu';

                            if ($status === 'Diproses') {
                                $class_status = 'status-diproses';
                            } elseif ($status === 'Dikirim') {
                                $class_status = 'status-dikirim';
                            } elseif ($status === 'Selesai') {
                                $class_status = 'status-selesai';
                            } elseif ($status === 'Dibatalkan') {
                                $class_status = 'status-dibatalkan';
                            }
                            ?>

                            <tr>

                                <td>
                                    #<?php echo (int)$pesanan['id']; ?>
                                </td>

                                <td>
                                    <?php
                                    echo date(
                                        'd-m-Y H:i',
                                        strtotime($pesanan['created_at'])
                                    );
                                    ?>
                                </td>

                                <td>
                                    Rp<?php echo number_format(
                                        $pesanan['total_harga'],
                                        0,
                                        ',',
                                        '.'
                                    ); ?>
                                </td>

                                <td>
                                    <span class="status-pesanan <?php echo $class_status; ?>">
                                        <?php echo htmlspecialchars($status); ?>
                                    </span>
                                </td>

                                <td>
                                    <a
                                        href="detail_pesanan.php?id=<?php echo (int)$pesanan['id']; ?>"
                                        class="btn-detail-pesanan">
                                        Lihat Detail
                                    </a>
                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="5" class="pesanan-kosong">
                                Kamu belum memiliki pesanan.
                            </td>
                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
