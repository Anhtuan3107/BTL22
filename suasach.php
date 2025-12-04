<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'config.php';

// Kiểm tra quyền admin (đã bị comment, giữ nguyên)
// if (!isset($_SESSION['la_quantri']) || $_SESSION['la_quantri'] != 1) {
//     header("Location: login.php");
//     exit();
// }

$conn = getConnection();
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

$ma_sach = $_GET['id'] ?? null;
$message = $_GET['message'] ?? '';

if (!$ma_sach) {
    header("Location: quanlysach.php?message=Không tìm thấy mã sách");
    exit();
}

// Lấy thông tin sách
$stmt = $conn->prepare("SELECT * FROM sach WHERE ma_sach = ?");
if ($stmt === false) {
    die("Lỗi chuẩn bị câu lệnh SELECT: " . $conn->error);
}
$stmt->bind_param("i", $ma_sach);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$book) {
    header("Location: quanlysach.php?message=Sách không tồn tại");
    exit();
}

// Lấy danh sách thể loại và nhà xuất bản
$stmt_tls = $conn->prepare("SELECT * FROM the_loai_sach");
if ($stmt_tls === false) {
    die("Lỗi chuẩn bị câu lệnh the_loai_sach: " . $conn->error);
}
$stmt_tls->execute();
$result_tls = $stmt_tls->get_result();
$the_loai = [];
while ($row = $result_tls->fetch_assoc()) {
    $the_loai[] = $row;
}
$stmt_tls->close();

$stmt_nxb = $conn->prepare("SELECT * FROM nha_xuat_ban");
if ($stmt_nxb === false) {
    die("Lỗi chuẩn bị câu lệnh nha_xuat_ban: " . $conn->error);
}
$stmt_nxb->execute();
$result_nxb = $stmt_nxb->get_result();
$nha_xuat_ban = [];
while ($row = $result_nxb->fetch_assoc()) {
    $nha_xuat_ban[] = $row;
}
$stmt_nxb->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ten_sach = $_POST['ten_sach'] ?? '';
    $gia = floatval($_POST['gia'] ?? 0);
    $mo_ta_ngan = $_POST['mo_ta_ngan'] ?? '';
    $mo_ta_chi_tiet = $_POST['mo_ta_chi_tiet'] ?: null;
    $so_luong = intval($_POST['so_luong'] ?? 0);
    $ma_tls = intval($_POST['ma_tls'] ?? 0);
    $ma_nxb = intval($_POST['ma_nxb'] ?? 0);
    $link_sach = $_POST['link_sach'] ?? '';

    if (empty($ten_sach) || empty($gia) || empty($mo_ta_ngan) || empty($so_luong) || empty($link_sach)) {
        $message = "Lỗi: Vui lòng điền đầy đủ các trường bắt buộc!";
    } else {
        $sql = "UPDATE sach SET ten_sach=?, gia=?, mo_ta_ngan=?, mo_ta_chi_tiet=?, so_luong=?, ma_tls=?, ma_nxb=?, link_sach=? WHERE ma_sach=?";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            die("Lỗi chuẩn bị câu lệnh UPDATE: " . $conn->error);
        }
        $stmt->bind_param("sdssiiisi", $ten_sach, $gia, $mo_ta_ngan, $mo_ta_chi_tiet, $so_luong, $ma_tls, $ma_nxb, $link_sach, $ma_sach);

        if ($stmt->execute()) {
            header("Location: " . $_SERVER['PHP_SELF'] . "?id=" . $ma_sach . "&message=Cập nhật sách thành công!");
            exit();
        } else {
            $message = "Lỗi khi thực thi: " . $conn->error;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Sửa Sách</title>
    <link rel="stylesheet" href="assets/styles/themsach.css">
</head>

<body>
    <div class="container">
        <h1>Sửa Sách</h1>
        <?php if ($message) { ?>
        <p class="<?php echo strpos($message, 'Lỗi') === false ? 'message' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </p>
        <?php } ?>
        <form id="editBookForm" method="POST">
            <div class="form-info">
                <div class="form-group">
                    <label for="ten_sach">Tên sách:</label>
                    <input type="text" id="ten_sach" name="ten_sach"
                        value="<?php echo htmlspecialchars($book['ten_sach']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="gia">Giá:</label>
                    <input type="number" id="gia" name="gia" step="0.01" value="<?php echo $book['gia']; ?>" required>
                </div>
                <div class="form-group">
                    <label for="mo_ta_ngan">Mô tả ngắn:</label>
                    <textarea id="mo_ta_ngan" name="mo_ta_ngan"
                        required><?php echo htmlspecialchars($book['mo_ta_ngan']); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="mo_ta_chi_tiet">Mô tả chi tiết:</label>
                    <textarea id="mo_ta_chi_tiet"
                        name="mo_ta_chi_tiet"><?php echo htmlspecialchars($book['mo_ta_chi_tiet'] ?: ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="so_luong">Số lượng:</label>
                    <input type="number" id="so_luong" name="so_luong" value="<?php echo $book['so_luong']; ?>"
                        required>
                </div>
                <div class="form-group">
                    <label for="ma_tls">Thể loại:</label>
                    <select id="ma_tls" name="ma_tls" required>
                        <?php foreach ($the_loai as $tl) { ?>
                        <option value="<?php echo $tl['ma_tls']; ?>"
                            <?php echo $tl['ma_tls'] == $book['ma_tls'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($tl['ten_tls']); ?>
                        </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="ma_nxb">Suất Xứ:</label>
                    <select id="ma_nxb" name="ma_nxb" required>
                        <?php foreach ($nha_xuat_ban as $nxb) { ?>
                        <option value="<?php echo $nxb['ma_nxb']; ?>"
                            <?php echo $nxb['ma_nxb'] == $book['ma_nxb'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($nxb['ten_nxb']); ?>
                        </option>
                        <?php } ?>
                    </select>
                </div>
            </div>
            <div class="form-image">
                <div class="form-group">
                    <label for="link_sach">Link ảnh :</label>
                    <input type="url" id="link_sach" name="link_sach"
                        value="<?php echo htmlspecialchars($book['link_sach']); ?>"
                        placeholder="Nhập URL ảnh (VD: https://example.com/image.jpg)" required>
                    <img src="<?php echo htmlspecialchars($book['link_sach'] ?: ''); ?>" alt="Preview ảnh"
                        class="preview-image" id="previewImage">
                </div>
            </div>
            <button type="submit">Cập Nhật</button>
            <a href="quanlysach.php" class="btn-back">Quay Lại</a>
        </form>
    </div>

    <script>
    document.getElementById('link_sach').addEventListener('input', function() {
        const previewImage = document.getElementById('previewImage');
        const url = this.value.trim();
        if (url) {
            previewImage.src = url;
        } else {
            previewImage.src = '';
        }
    });
    </script>
</body>

</html>