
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
    <link rel="stylesheet" href="../assets/style.css?v=20261209">

    
</head>

<body>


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
        <a href="dashboard.php">Produk</a>
        <a href="keranjang.php">Keranjang</a>
        <a href="pesanan_saya.php">Pesanan Saya</a>
        <a href="../profil/index.php">Profil</a>
        <a href="../auth/logout.php" class="tk-logout">Logout</a>
    </nav>
</header>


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

                           
<div class="cart-actions">

    <!-- Form Update -->
    <form method="POST" class="update-form">
        <input type="hidden" name="aksi" value="update">
        <input type="hidden" name="item_id"
               value="<?= (int) $item['cart_item_id']; ?>">

        <input
            type="number"
            name="jumlah"
            value="<?= (int) $item['jumlah']; ?>"
            min="1"
            max="<?= (int) $item['stok']; ?>"
            required
        >

        <button type="submit" class="btn-update">
            Update
        </button>
    </form>

    <!-- Form Hapus -->
    <form method="POST"
          class="delete-form form-konfirmasi"
          data-pesan="Yakin ingin menghapus produk ini dari keranjang?">

        <input type="hidden" name="aksi" value="hapus">
        <input type="hidden" name="item_id"
               value="<?= (int) $item['cart_item_id']; ?>">

        <button type="submit" class="btn-hapus">
            Hapus
        </button>
    </form>

</div>

                        </div>

                        <div class="item-subtotal">
                            Rp <?= number_format($item['subtotal'], 0, ',', '.'); ?>
                        </div>

                    </div>

                <?php endforeach; ?>

                               <form method="POST" class="form-konfirmasi"
      data-pesan="Yakin ingin mengosongkan seluruh keranjang?">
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

<div class="modal-overlay" id="modalKonfirmasi">
    <div class="modal-box">
        <div class="modal-icon">!</div>

        <h3>Konfirmasi</h3>
        <p id="pesanKonfirmasi">
            Apakah kamu yakin?
        </p>

        <div class="modal-actions">
            <button type="button" id="btnBatal" class="modal-batal">
                Batal
            </button>

            <button type="button" id="btnYa" class="modal-ya">
                Ya, Lanjutkan
            </button>
        </div>
    </div>
</div>

<script>
let formAktif = null;

document.querySelectorAll('.form-konfirmasi').forEach(form => {
    form.addEventListener('submit', function(e) {
        e.preventDefault();

        formAktif = this;

        document.getElementById('pesanKonfirmasi').textContent =
            this.dataset.pesan;

        document.getElementById('modalKonfirmasi')
            .classList.add('show');
    });
});

document.getElementById('btnBatal').addEventListener('click', function() {
    document.getElementById('modalKonfirmasi')
        .classList.remove('show');

    formAktif = null;
});

document.getElementById('btnYa').addEventListener('click', function() {
    if (formAktif) {
        formAktif.submit();
    }
});
</script>

</body>
</html>
