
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

    <link rel="stylesheet" href="../assets/style.css?v=20261210">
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
                <label for="login-password">Password</label>

                <div class="password-field">

                    <input
                        type="password"
                        id="login-password"
                        name="password"
                        placeholder="Masukkan password"
                        required
                    >

                    <!-- Tombol ikon mata -->
                    <button
                        type="button"
                        class="password-toggle"
                        onclick="togglePassword()"
                        aria-label="Tampilkan password"
                        title="Tampilkan password"
                    >
                        <svg
                            id="eye-icon"
                            xmlns="http://www.w3.org/2000/svg"
                            width="21"
                            height="21"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>

                </div>
            </div>

            <!-- Tombol Login -->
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
    const icon = document.getElementById("eye-icon");

    if (password.type === "password") {

        password.type = "text";

        button.setAttribute("aria-label", "Sembunyikan password");
        button.setAttribute("title", "Sembunyikan password");

        icon.innerHTML = `
            <path d="M3 3l18 18"/>
            <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
            <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a15.5 15.5 0 0 1-4 4.8"/>
            <path d="M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7c1.1 0 2.1-.2 3-.5"/>
        `;

    } else {

        password.type = "password";

        button.setAttribute("aria-label", "Tampilkan password");
        button.setAttribute("title", "Tampilkan password");

        icon.innerHTML = `
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
            <circle cx="12" cy="12" r="3"/>
        `;
    }
}
</script>

</body>
</html>
