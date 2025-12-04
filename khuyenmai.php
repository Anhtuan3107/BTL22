<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include_once 'config.php'; // Kết nối database
include 'admin_header.php';
// Xử lý thêm khuyến mãi
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ten_km = $_POST["ten_km"];
    $noi_dung = $_POST["noi_dung"];
    $tu_ngay = $_POST["tu_ngay"];
    $den_ngay = $_POST["den_ngay"];
    $loai_km = $_POST["loai_km"];
    $ma_sach = $_POST["ma_sach"];

    // Thêm vào bảng khuyen_mai
    $insert_km = "INSERT INTO khuyen_mai (ten_km, noi_dung, tu_ngay, den_ngay, loai_km) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_km);
    $stmt->bind_param("sssss", $ten_km, $noi_dung, $tu_ngay, $den_ngay, $loai_km);
    
    if ($stmt->execute()) {
        $ma_km = $conn->insert_id; // Lấy ID khuyến mãi vừa thêm

        // Thêm vào bảng chi_tiet_khuyen_mai
        foreach ($ma_sach as $sach) {
            $insert_ctkm = "INSERT INTO chi_tiet_khuyen_mai (ma_km, ma_sach) VALUES (?, ?)";
            $stmt_ct = $conn->prepare($insert_ctkm);
            $stmt_ct->bind_param("ii", $ma_km, $sach);
            $stmt_ct->execute();
        }
        echo "<script>alert('Thêm khuyến mãi thành công!');</script>";
    } else {
        echo "<script>alert('Lỗi SQL: " . $conn->error . "');</script>";
    }
}

// Lấy danh sách khuyến mãi
$result = $conn->query("SELECT * FROM khuyen_mai");
$sach_list = $conn->query("SELECT ma_sach, ten_sach FROM sach");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Khuyến mãi</title>
    <link rel="stylesheet" href="assets/styles/khuyenmai.css">
    <link rel="stylesheet" href="assets/styles/tieudead.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="container">
        <section class="list-section">
            <h2>Danh sách Khuyến mãi</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Mã KM</th>
                            <th>Tên KM</th>
                            <th>Nội dung</th>
                            <th>Ngày bắt đầu</th>
                            <th>Ngày kết thúc</th>
                            <th>Loại</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()) { ?>
                        <tr>
                            <td><?= $row['ma_km'] ?></td>
                            <td><?= $row['ten_km'] ?></td>
                            <td><?= $row['noi_dung'] ?></td>
                            <td><?= $row['tu_ngay'] ?></td>
                            <td><?= $row['den_ngay'] ?></td>
                            <td><?= $row['loai_km'] ?></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="form-section">
            <h2>Thêm Khuyến mãi</h2>
            <div class="form-container">
                <form method="POST">
                    <div class="form-group">
                        <label for="ten_km">Tên KM:</label>
                        <input type="text" id="ten_km" name="ten_km" required>
                    </div>

                    <div class="form-group">
                        <label for="noi_dung">Nội dung:</label>
                        <input type="text" id="noi_dung" name="noi_dung" required>
                    </div>

                    <div class="form-group">
                        <label for="tu_ngay">Ngày bắt đầu:</label>
                        <input type="date" id="tu_ngay" name="tu_ngay" required>
                    </div>

                    <div class="form-group">
                        <label for="den_ngay">Ngày kết thúc:</label>
                        <input type="date" id="den_ngay" name="den_ngay" required>
                    </div>

                    <div class="form-group">
                        <label for="loai_km">Loại KM:</label>
                        <select id="loai_km" name="loai_km">
                            <option value="sach">Giờ Tập</option>
                            <option value="danhmuc">Danh mục</option>
                            <option value="theloai">Thể loại</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Chọn sách áp dụng:</label>
                        <div class="checkbox-group">
                            <?php while ($sach = $sach_list->fetch_assoc()) { ?>
                            <label>
                                <input type="checkbox" name="ma_sach[]" value="<?= $sach['ma_sach'] ?>"> 
                                <?= $sach['ten_sach'] ?>
                            </label><br>
                            <?php } ?>
                        </div>
                    </div>

                    <button type="submit">Thêm Khuyến mãi</button>
                </form>
            </div>
        </section>
    </div>
</body>
</html>