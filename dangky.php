<?php
session_start();
include 'config.php';
$log_file = 'debug.log';
error_log("--- New Request at " . date('Y-m-d H:i:s') . " ---", 3, $log_file);

// Hàm kiểm tra dữ liệu đầu vào
function sanitizeInput($data, $conn) {
    return mysqli_real_escape_string($conn, trim($data));
}

// Xử lý form khi gửi
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = getConnection();
    
    $username = sanitizeInput($_POST['username'] ?? '', $conn);
    $password = sanitizeInput($_POST['password'] ?? '', $conn);
    $email = sanitizeInput($_POST['email'] ?? '', $conn);

    // Kiểm tra dữ liệu cơ bản
    if (empty($username) || empty($password) || empty($email)) {
        $error = "Vui lòng điền đầy đủ thông tin!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email không hợp lệ!";
    } elseif (strlen($username) < 3) {
        $error = "Tên đăng nhập phải có ít nhất 3 ký tự!";
    } elseif (strlen($password) < 6) {
        $error = "Mật khẩu phải có ít nhất 6 ký tự!";
    } else {
        // Kiểm tra username hoặc email đã tồn tại
        $check_query = "SELECT * FROM khach_hang WHERE tendangnhap = ? OR email = ?";
        $stmt = mysqli_prepare($conn, $check_query);
        mysqli_stmt_bind_param($stmt, "ss", $username, $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            $error = "Tên đăng nhập hoặc email đã tồn tại!";
        } else {
            // Thêm khách hàng mới (chỉ với thông tin cơ bản)
            $insert_query = "INSERT INTO khach_hang (tendangnhap, matkhau, email, ma_kich_hoat, trang_thai, la_quantri) 
                            VALUES (?, ?, ?, NULL, 1, 0)";
            $stmt = mysqli_prepare($conn, $insert_query);
            mysqli_stmt_bind_param($stmt, "sss", $username, $password, $email);

            if (mysqli_stmt_execute($stmt)) {
                $success_message = "Đăng ký thành công!";
                // Kiểm tra nếu yêu cầu là AJAX
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'message' => $success_message]);
                    mysqli_stmt_close($stmt);
                    mysqli_close($conn);
                    exit();
                } else {
                    // Nếu không phải AJAX, chuyển hướng trực tiếp
                    $_SESSION['success'] = $success_message;
                    header("Location: login.php");
                    exit();
                }
            } else {
                $error = "Đăng ký thất bại: " . mysqli_error($conn);
            }
        }
        mysqli_stmt_close($stmt);
    }
    mysqli_close($conn);

    // Nếu có lỗi, trả về JSON nếu là AJAX, hoặc lưu vào session nếu không
    if (isset($error)) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => $error]);
            exit();
        } else {
            $_SESSION['error'] = $error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Ký - Lai Xá Bookstore</title>
    <link rel="stylesheet" href="assets/styles/dangky.css">
    <link rel="icon" href="assets/images/Lai Xá Bookstore.png">
</head>
<body>
    <div class="container">
        <h1>Đăng Ký Tài Khoản</h1>
        <?php if (isset($_SESSION['error'])): ?>
            <p class="error-message"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
        <?php elseif (isset($_SESSION['success'])): ?>
            <p class="success-message"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
        <?php endif; ?>
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" id="registerForm" novalidate>
            <label for="username">Tên đăng nhập</label>
            <input type="text" id="username" name="username" required aria-required="true" placeholder="Nhập tên đăng nhập">

            <label for="password">Mật khẩu</label>
            <input type="password" id="password" name="password" required aria-required="true" placeholder="Nhập mật khẩu">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" required aria-required="true" placeholder="Nhập email">

            <button type="submit">Đăng Ký</button>
            <p>Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
        </form>
    </div>

    <!-- Modal -->
    <div id="modal" class="modal">
        <div class="modal-content">
            <span id="modal-close" class="modal-close">&times;</span>
            <div id="modal-message"></div>
        </div>
    </div>

    <script src="assets/js/dangky.js" defer></script>
</body>
</html>