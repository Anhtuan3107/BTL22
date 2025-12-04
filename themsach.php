<?php
session_start();
include 'config.php';

// Lấy kết nối
$conn = getConnection();

// Lấy danh sách thể loại sách
$stmt_tls = $conn->prepare("SELECT * FROM the_loai_sach");
$stmt_tls->execute();
$the_loai = $stmt_tls->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_tls->close();

// Lấy danh sách nhà xuất bản
$stmt_nxb = $conn->prepare("SELECT * FROM nha_xuat_ban");
$stmt_nxb->execute();
$nha_xuat_ban = $stmt_nxb->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_nxb->close();

// Lấy danh sách danh mục sách
$stmt_dms = $conn->prepare("SELECT * FROM danhmuc_sach");
$stmt_dms->execute();
$danh_muc = $stmt_dms->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_dms->close();

// Xử lý thêm sách
$message = '';
$success = false;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $ten_sach = $_POST['ten_sach'];
        $gia = $_POST['gia'];
        $mo_ta_ngan = $_POST['mo_ta_ngan'];
        $mo_ta_chi_tiet = $_POST['mo_ta_chi_tiet'] ?: null;
        $so_luong = $_POST['so_luong'];
        $ma_tls = $_POST['ma_tls'];
        $ma_nxb = $_POST['ma_nxb'];
        $ma_dms = $_POST['ma_dms'];
        $link_sach = $_POST['link_sach'];
        $ngay_cap_nhat = date('Y-m-d H:i:s');

    $sql = "INSERT INTO sach (ten_sach, gia, mo_ta_ngan, mo_ta_chi_tiet, ngay_cap_nhat, so_luong, ma_tls, ma_nxb, ma_dms, link_sach) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sdsssiiiis", $ten_sach, $gia, $mo_ta_ngan, $mo_ta_chi_tiet, $ngay_cap_nhat, $so_luong, $ma_tls, $ma_nxb, $ma_dms, $link_sach);
    
    if ($stmt->execute()) {
        $message = "Thêm sách thành công!";
        $success = true;
    } else {
        $message = "Lỗi: " . $conn->error;
        $success = false;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Thêm Sản Phẩm</title>
    <link rel="stylesheet" href="assets/styles/themsach.css">
    <style>
    .message-box {
        padding: 15px;
        margin: 20px 0;
        border-radius: 5px;
        text-align: center;
    }

    .success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .home-button {
        display: inline-block;
        padding: 10px 20px;
        background-color: #007bff;
        color: white;
        text-decoration: none;
        border-radius: 5px;
        margin-top: 10px;
    }

    .home-button:hover {
        background-color: #0056b3;
    }
    </style>
</head>

<body>
    <div class="container">
        <?php if ($message) { ?>
        <div class="message-box <?php echo $success ? 'success' : 'error'; ?>">
            <p><?php echo $message; ?></p>
            <?php if ($success) { ?>
            <a href="quanlysach.php" class="home-button">Quay lại trang chủ</a>
            <?php } ?>
        </div>
        <?php } ?>

        <?php if (!$success) { ?>
        <h1>Thêm Sản Phẩm Mới</h1>
        <form id="addBookForm" method="POST">
            <div class="form-group">
                <label for="ten_sach">Tên sản phẩm:</label>
                <input type="text" id="ten_sach" name="ten_sach" required>
            </div>
            <div class="form-group">
                <label for="gia">Giá:</label>
                <input type="number" id="gia" name="gia" step="0.01" required>
            </div>
            <div class="form-group">
                <label for="mo_ta_ngan">Mô tả ngắn:</label>
                <textarea id="mo_ta_ngan" name="mo_ta_ngan" required></textarea>
            </div>
            <div class="form-group">
                <label for="mo_ta_chi_tiet">Mô tả chi tiết:</label>
                <textarea id="mo_ta_chi_tiet" name="mo_ta_chi_tiet"></textarea>
            </div>
            <div class="form-group">
                <label for="so_luong">Số lượng:</label>
                <input type="number" id="so_luong" name="so_luong" required>
            </div>
            <div class="form-group">
                <label for="ma_tls">Xuất Xứ:</label>
                <select id="ma_tls" name="ma_tls" required>
                    <?php foreach ($the_loai as $tl) { ?>
                    <option value="<?php echo $tl['ma_tls']; ?>"><?php echo $tl['ten_tls']; ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-group">
                <label for="ma_nxb">Thể Loại:</label>
                <select id="ma_nxb" name="ma_nxb" required>
                    <?php foreach ($nha_xuat_ban as $nxb) { ?>
                    <option value="<?php echo $nxb['ma_nxb']; ?>"><?php echo $nxb['ten_nxb']; ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-group">
                <label for="ma_dms">Danh mục :</label>
                <select id="ma_dms" name="ma_dms" required>
                    <?php foreach ($danh_muc as $dm) { ?>
                    <option value="<?php echo $dm['ma_dms']; ?>"><?php echo $dm['ten_dms']; ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-group">
                <label for="link_sach">Link ảnh Sản Phẩm:</label>
                <input type="url" id="link_sach" name="link_sach"
                    placeholder="Nhập URL ảnh (VD: https://example.com/image.jpg)" required>
                <img src="" alt="Preview ảnh" class="preview-image" id="previewImage"
                    style="display: none; max-width: 100px; max-height: 100px; margin-top: 10px; border-radius: 4px;">
            </div>
            <button type="submit">Thêm Sản Phẩm</button>
        </form>
        <?php } ?>
    </div>

    <script>
    document.getElementById("link_sach").addEventListener("input", function() {
        let img = document.getElementById("previewImage");
        img.src = this.value;
        img.style.display = this.value ? "block" : "none";
    });
    </script>
</body>

</html>

<?php
$conn->close();
?>