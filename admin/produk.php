<?php
session_start();
include "../config/database.php";

// Memastikan hanya admin yang bisa masuk
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}



//search keyword
// Search keyword
$keyword = trim($_GET['keyword'] ?? '');

$query = "SELECT products.*, categories.nama_kategori
          FROM products
          LEFT JOIN categories
          ON products.category_id = categories.id";

if ($keyword !== "") {
    $query .= " WHERE products.nama_produk LIKE ? OR products.id = ?";
}

$query .= " ORDER BY products.id DESC";

$stmt = mysqli_prepare($conn, $query);

if ($keyword !== "") {
    $id = ctype_digit($keyword) ? (int)$keyword : 0;
    $pola = "%" . $keyword . "%";

    mysqli_stmt_bind_param($stmt, "si", $pola, $id);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>


<header class="tk-header">

    <a href="index.php" class="tk-brand">
        <span class="tk-brand-icon">🛍️</span>

        <span class="tk-brand-name">
            Toko<span>Kita</span>
            <small>Admin Panel</small>
        </span>
    </a>

    <nav class="tk-nav">
        <a href="index.php">🏠 Dashboard</a>
        <a href="produk.php" class="active">📦 Produk</a>
        <a href="pesanan.php">🧾 Pesanan</a>
        <a href="pengguna.php">👥 Pengguna</a>
        <a href="../auth/logout.php" class="tk-logout">🚪 Logout</a>
    </nav>

</header>


<h1>Kelola Produk TokoKita</h1>


<br><br>

<a href="tambah_produk.php" class="btn-tambah-produk">
    + Tambah Produk
</a><br><br>

<form method="GET" action="produk.php" class="search-form">
    <input
        type="text"
        name="keyword"
        placeholder="Cari nama produk..."
        value="<?= htmlspecialchars($_GET['keyword'] ?? '') ?>"
    >

    <button type="submit" class="btn-search">
        Cari
    </button>

    <a href="produk.php" class="btn-reset">
        Reset
    </a>
</form>
<br>

<table border="1" cellpadding="10" cellspacing="0">
    <tr>
        <th>No</th>
        <th>Gambar</th>
        <th>Nama Produk</th>
        <th>Kategori</th>
        <th>Harga</th>
        <th>Stok</th>
        <th>Aksi</th>
    </tr>

    <?php
    $no = 1;

    if (mysqli_num_rows($result) > 0) {

    while ($produk = mysqli_fetch_assoc($result)) {
    ?>

    <tr>
        <td><?php echo $no++; ?></td>

        <td>
            <?php if (!empty($produk['gambar'])) { ?>
                <img src="../uploads/produk/<?php echo htmlspecialchars($produk['gambar']); ?>"
                     width="70">
            <?php } else { ?>
                Tidak ada gambar
            <?php } ?>
        </td>

        <td><?php echo htmlspecialchars($produk['nama_produk']); ?></td>

        <td>
    <?php echo htmlspecialchars($produk['nama_kategori'] ?? '-'); ?>

</td>

        <td>Rp <?php echo number_format($produk['harga'], 0, ',', '.'); ?></td>

        <td><?php echo $produk['stok']; ?></td>

        

        <td>
            <a href="edit_produk.php?id=<?php echo $produk['id']; ?>">Edit</a>

            <form action="hapus_produk.php" method="POST"
                  onsubmit="return confirm('Yakin ingin menghapus produk ini?');">
                <input type="hidden" name="id" value="<?php echo $produk['id']; ?>">
                <button type="submit">Hapus</button>
            </form>
        </td>
    </tr>

    <?php
    }

    } else {
        echo "<tr>
                <td colspan='7'>Produk tidak ditemukan.</td>
            </tr>";
}
?>

</table>

</body>
</html>