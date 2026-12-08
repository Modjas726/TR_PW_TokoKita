
<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION['id'];
$pesan = '';
$error = '';

// Proses update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($nama === '' || $email === '') {
        $error = 'Nama dan email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        // Periksa email agar tidak digunakan user lain
        $stmt = $conn->prepare("
            SELECT id FROM users
            WHERE email = ? AND id != ?
        ");
        $stmt->bind_param("si", $email, $user_id);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Email sudah digunakan oleh akun lain.';
        } else {
            $stmt = $conn->prepare("
                UPDATE users
                SET nama = ?, email = ?, no_hp = ?, alamat = ?
                WHERE id = ?
            ");
            $stmt->bind_param(
                "ssssi",
                $nama,
                $email,
                $no_hp,
                $alamat,
                $user_id
            );

            if ($stmt->execute()) {
                $_SESSION['nama'] = $nama;
                $_SESSION['email'] = $email;
                $pesan = 'Profil berhasil diperbarui.';
            } else {
                $error = 'Gagal memperbarui profil.';
            }
        }
    }
}

// Ambil data profil
$stmt = $conn->prepare("
    SELECT id, nama, email, no_hp, alamat, foto, role, created_at
    FROM users
    WHERE id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

$foto = !empty($user['foto'])
    ? '../uploads/' . basename($user['foto'])
    : '../assets/default-user.png';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - TokoKita</title>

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
            color: white;
            padding: 18px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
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
            max-width: 850px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .heading {
            margin-bottom: 25px;
        }

        .heading h1 {
            font-size: 28px;
            margin-bottom: 8px;
        }

        .heading p {
            color: #7F8CAA;
        }

        .profile-card {
            background: white;
            border-radius: 14px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(51, 52, 70, 0.06);
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            padding-bottom: 25px;
            border-bottom: 1px solid #EAEFEF;
            margin-bottom: 25px;
        }

        .profile-photo {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            object-fit: cover;
            background: #EAEFEF;
        }

        .profile-header h2 {
            margin-bottom: 7px;
        }

        .role {
            display: inline-block;
            background: #B8CFCE;
            color: #333446;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        .alert {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            background: #d8eee4;
            color: #246344;
        }

        .alert.error {
            background: #f8dddd;
            color: #a12d2d;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #B8CFCE;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            color: #333446;
            background: white;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #333446;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .btn-save {
            background: #333446;
            color: white;
            border: none;
            padding: 13px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }

        .btn-save:hover {
            background: #7F8CAA;
        }

        .account-info {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #EAEFEF;
            color: #7F8CAA;
            font-size: 13px;
            line-height: 1.8;
        }

        @media (max-width: 600px) {
            .navbar {
                padding: 16px 5%;
            }

            .nav-links {
                gap: 13px;
            }

            .profile-card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">
    <div class="logo">TokoKita</div>

    <div class="nav-links">
        <a href="../user/dashboard.php">Beranda</a>
        <a href="../user/keranjang.php">Keranjang</a>
        <a href="../user/pesanan_saya.php">Pesanan Saya</a>
        <a href="index.php">Profil</a>
        <a href="../auth/logout.php">Logout</a>
    </div>
</nav>

<div class="container">

    <div class="heading">
        <h1>Profil Saya</h1>
        <p>Kelola informasi akun TokoKita Anda.</p>
    </div>

    <div class="profile-card">

        <div class="profile-header">
            <img
                src="<?= htmlspecialchars($foto); ?>"
                alt="Foto Profil"
                class="profile-photo"
                onerror="this.src='../assets/default-user.png'"
            >

            <div>
                <h2><?= htmlspecialchars($user['nama']); ?></h2>
                <span class="role">
                    <?= htmlspecialchars(ucfirst($user['role'])); ?>
                </span>
            </div>
        </div>

        <?php if ($pesan): ?>
            <div class="alert">
                <?= htmlspecialchars($pesan); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert error">
                <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Nama Lengkap</label>
                <input
                    type="text"
                    name="nama"
                    value="<?= htmlspecialchars($user['nama']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Email</label>
                <input
                    type="email"
                    name="email"
                    value="<?= htmlspecialchars($user['email']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Nomor HP</label>
                <input
                    type="text"
                    name="no_hp"
                    value="<?= htmlspecialchars($user['no_hp'] ?? ''); ?>"
                    placeholder="Masukkan nomor HP"
                >
            </div>

            <div class="form-group">
                <label>Alamat</label>
                <textarea
                    name="alamat"
                    placeholder="Masukkan alamat lengkap"
                ><?= htmlspecialchars($user['alamat'] ?? ''); ?></textarea>
            </div>

            <button type="submit" class="btn-save">
                Simpan Perubahan
            </button>

        </form>

        <div class="account-info">
            <p>ID Pengguna: <?= (int) $user['id']; ?></p>
            <p>Tanggal Bergabung: <?= htmlspecialchars($user['created_at']); ?></p>
        </div>

    </div>
</div>

</body>
</html>
