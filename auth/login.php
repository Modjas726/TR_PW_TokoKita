
<?php
session_start();
include "../config/database.php";

$pesan = "";

if (isset($_POST['login'])) {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Mencari akun berdasarkan email
    $query = "SELECT * FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $query);

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($hasil);

    // Memeriksa password
    if ($user && password_verify($password, $user['password'])) {

        $_SESSION['id'] = $user['id'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];

        // Mengarahkan berdasarkan role
        if ($user['role'] == "admin") {

            header("Location: ../admin/index.php");
            exit;

        } else {

            header("Location: ../user/dashboard.php");
            exit;

        }

    } else {

        $pesan = "Email atau password salah!";

    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - TokoKita</title>

    <link rel="stylesheet" href="../assets/style.css?v=20261209">
</head>

<body class="login-page">

    <div class="login-container">

        <div class="login-header">

            <div class="login-logo">🛍️</div>

            <h2>Selamat Datang!</h2>

            <p>Silakan login ke akun TokoKita kamu.</p>

        </div>

        <?php if ($pesan != "") { ?>

            <div class="login-alert">
                <?php echo htmlspecialchars($pesan); ?>
            </div>

        <?php } ?>

        <form method="POST" class="login-form">

            <div class="form-group">

                <label for="email">Email</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Masukkan email"
                    required
                >

            </div>

            <div class="form-group">

                <label for="password">Password</label>

                <div class="password-field">

                    <input
                        type="password"
                        id="login-password"
                        name="password"
                        placeholder="Masukkan password"
                        required
                    >

                    <button
                        type="button"
                        class="password-toggle"
                        onclick="togglePassword()"
                    >
                        Lihat
                    </button>

                </div>

            </div>

            <button
                type="submit"
                name="login"
                class="login-button"
            >
                Login
            </button>

        </form>

        <div class="login-footer">

            <p>
                Belum punya akun?
                <a href="register.php">Daftar sekarang</a>
            </p>

        </div>

    </div>

<script>

function togglePassword() {

    const password = document.getElementById("login-password");
    const button = document.querySelector(".password-toggle");

    if (password.type === "password") {

        password.type = "text";
        button.textContent = "Sembunyikan";

    } else {

        password.type = "password";
        button.textContent = "Lihat";

    }

}

</script>

</body>
</html>
