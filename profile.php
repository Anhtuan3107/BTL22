<?php
require_once 'config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$conn = getConnection();
$username = $_SESSION['username'];
$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ten_kh = trim($_POST['ten_kh'] ?? '');
    $gioi_tinh = (int)$_POST['gioi_tinh'] ?? 0;
    $dia_chi = trim($_POST['dia_chi'] ?? '');
    $dien_thoai = trim($_POST['dien_thoai'] ?? '');
    $ngay_sinh = (int)($_POST['ngay_sinh'] ?? 0);
    $thang_sinh = (int)($_POST['thang_sinh'] ?? 0);
    $nam_sinh = (int)($_POST['nam_sinh'] ?? 0);
    $cmnd = trim($_POST['cmnd'] ?? '');

    if (empty($ten_kh) || empty($dia_chi) || empty($dien_thoai) || empty($cmnd) || $ngay_sinh == 0 || $thang_sinh == 0 || $nam_sinh == 0) {
        $error = "Vui lòng điền đầy đủ thông tin!";
    } elseif (!is_numeric($dien_thoai) || strlen($dien_thoai) < 10) {
        $error = "Số điện thoại không hợp lệ!";
    } elseif (!is_numeric($cmnd) || strlen($cmnd) < 9) {
        $error = "CMND/CCCD không hợp lệ!";
    } else {
        $update_query = "UPDATE khach_hang SET ten_kh = ?, gioi_tinh = ?, dia_chi = ?, dien_thoai = ?, ngay_sinh = ?, thang_sinh = ?, nam_sinh = ?, cmnd = ? WHERE tendangnhap = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("sisiiiiss", $ten_kh, $gioi_tinh, $dia_chi, $dien_thoai, $ngay_sinh, $thang_sinh, $nam_sinh, $cmnd, $username);

        if ($stmt->execute()) {
            $success = "Cập nhật thông tin thành công!";
        } else {
            $error = "Lỗi khi cập nhật: " . $conn->error;
        }
        $stmt->close();
    }
}

// Lấy thông tin khách hàng hiện tại
$stmt_kh = $conn->prepare("SELECT ten_kh, gioi_tinh, dia_chi, dien_thoai, ngay_sinh, thang_sinh, nam_sinh, cmnd FROM khach_hang WHERE tendangnhap = ?");
$stmt_kh->bind_param("s", $username);
$stmt_kh->execute();
$customer = $stmt_kh->get_result()->fetch_assoc();
$stmt_kh->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cập Nhật Thông Tin Cá Nhân</title>
    <link rel="stylesheet" href="assets/styles/header.css">
    <link rel="stylesheet" href="assets/styles/footer.css">
    <link rel="stylesheet" href="assets/styles/profile.css">
    <link rel="icon" href="assets/images/Lai Xá Bookstore.png">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="profile-container">
        <h2>Cập Nhật Thông Tin Cá Nhân</h2>
        <?php if ($error): ?>
            <p class="error-message"><?php echo $error; ?></p>
        <?php elseif ($success): ?>
            <p class="success-message"><?php echo $success; ?></p>
        <?php endif; ?>

        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="form-group">
                <label for="ten_kh">Họ và tên:</label>
                <input type="text" id="ten_kh" name="ten_kh" value="<?php echo htmlspecialchars($customer['ten_kh'] ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label>Giới tính:</label>
                <label><input type="radio" name="gioi_tinh" value="1" <?php echo ($customer['gioi_tinh'] == 1) ? 'checked' : ''; ?>> Nam</label>
                <label><input type="radio" name="gioi_tinh" value="0" <?php echo ($customer['gioi_tinh'] == 0) ? 'checked' : ''; ?>> Nữ</label>
            </div>

            <div class="form-group">
                <label for="dia_chi">Địa chỉ:</label>
                <input type="text" id="dia_chi" name="dia_chi" value="<?php echo htmlspecialchars($customer['dia_chi'] ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label for="dien_thoai">Số điện thoại:</label>
                <input type="tel" id="dien_thoai" name="dien_thoai" value="<?php echo htmlspecialchars($customer['dien_thoai'] ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label>Ngày sinh:</label>
                <select name="ngay_sinh" required>
                    <?php for ($i = 1; $i <= 31; $i++): ?>
                        <option value="<?php echo $i; ?>" <?php echo ($customer['ngay_sinh'] == $i) ? 'selected' : ''; ?>><?php echo $i; ?></option>
                    <?php endfor; ?>
                </select>
                <select name="thang_sinh" required>
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?php echo $i; ?>" <?php echo ($customer['thang_sinh'] == $i) ? 'selected' : ''; ?>><?php echo $i; ?></option>
                    <?php endfor; ?>
                </select>
                <select name="nam_sinh" required>
                    <?php for ($i = date('Y') - 100; $i <= date('Y'); $i++): ?>
                        <option value="<?php echo $i; ?>" <?php echo ($customer['nam_sinh'] == $i) ? 'selected' : ''; ?>><?php echo $i; ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="cmnd">CMND/CCCD:</label>
                <input type="text" id="cmnd" name="cmnd" value="<?php echo htmlspecialchars($customer['cmnd'] ?? ''); ?>" required>
            </div>

            <button type="submit" class="submit-button">Cập nhật</button>
        </form>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>