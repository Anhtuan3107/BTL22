<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

include 'config.php'; // Kết nối đến cơ sở dữ liệu

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM khach_hang WHERE tendangnhap = ? AND matkhau = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Lưu thông tin vào session
        $_SESSION['username'] = $user['tendangnhap'];
        $_SESSION['role'] = $user['la_quantri']; // Lưu quyền admin (1: admin, 0: user)

        if ($user['la_quantri'] == 1) {
            header("Location: index.php"); // Chuyển hướng đến trang admin
        } else {
            header("Location: index.php"); // Chuyển hướng đến trang user
        }
        exit();
    } else {
        echo "Sai tên đăng nhập hoặc mật khẩu!";
    }
}
?>


<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập</title>
    <link rel="stylesheet" href="assets/styles/dangnhap.css">
</head>

<body>
    <div class="container">
        <div class="login-card">
            <h1>Đăng Nhập</h1>
            <?php if (isset($_SESSION['error'])): ?>
            <p class="error-message"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
            <?php endif; ?>
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" novalidate>
                <div class="form-group">
                    <label for="username">Tên đăng nhập</label>
                    <input type="text" id="username" name="username" required aria-required="true"
                        placeholder="Nhập tên đăng nhập">
                </div>

                <div class="form-group">
                    <label for="password">Mật khẩu</label>
                    <input type="password" id="password" name="password" required aria-required="true"
                        placeholder="Nhập mật khẩu">
                </div>

                <button type="submit" class="login-btn">Đăng Nhập</button>
                <p class="register-link">Chưa có tài khoản? <a href="dangky.php">Đăng ký</a></p>
            </form>
        </div>
    </div>
    <script src="assets/js/dangnhap.js" defer></script>
</body>

</html>