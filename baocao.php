<?php
include 'config.php'; // Kết nối database

// Lấy dữ liệu từ database
function getData($query) {
    global $conn;
    $result = mysqli_query($conn, $query);
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// Doanh thu theo ngày
$doanhthu_ngay = getData("SELECT DATE(dh.ngay_lap_dh) as ngay, SUM(ct.so_luong * ct.don_gia) as doanh_thu
                           FROM donhang dh 
                           JOIN chi_tiet_don_hang ct ON dh.ma_dh = ct.ma_dh
                           GROUP BY ngay ORDER BY ngay DESC LIMIT 30");

// Doanh thu theo tháng
$doanhthu_thang = getData("SELECT DATE_FORMAT(dh.ngay_lap_dh, '%Y-%m') as thang, SUM(ct.so_luong * ct.don_gia) as doanh_thu
                           FROM donhang dh 
                           JOIN chi_tiet_don_hang ct ON dh.ma_dh = ct.ma_dh
                           GROUP BY thang ORDER BY thang DESC LIMIT 12");

// Doanh thu theo năm
$doanhthu_nam = getData("SELECT YEAR(dh.ngay_lap_dh) as nam, SUM(ct.so_luong * ct.don_gia) as doanh_thu
                         FROM donhang dh 
                         JOIN chi_tiet_don_hang ct ON dh.ma_dh = ct.ma_dh
                         GROUP BY nam ORDER BY nam DESC");

// Tổng doanh thu & tổng đơn hàng
$tong_data = getData("SELECT SUM(ct.so_luong * ct.don_gia) as tong_doanhthu, COUNT(DISTINCT dh.ma_dh) as tong_donhang
                      FROM donhang dh 
                      JOIN chi_tiet_don_hang ct ON dh.ma_dh = ct.ma_dh")[0];

// Số lượng sách bán ra
$sach_ban_ra = getData("SELECT SUM(so_luong) as sach_ban_ra FROM chi_tiet_don_hang")[0]['sach_ban_ra'];

// Sách tồn kho
$sach_ton_kho = getData("SELECT SUM(so_luong) as sach_ton_kho FROM Sach")[0]['sach_ton_kho'];

// Khách hàng mua nhiều nhất
$top_khachhang = getData("SELECT dh.tendangnhap, COUNT(dh.ma_dh) as so_don, SUM(ct.so_luong * ct.don_gia) as tong_chi
                          FROM donhang dh 
                          JOIN chi_tiet_don_hang ct ON dh.ma_dh = ct.ma_dh
                          GROUP BY dh.tendangnhap
                          ORDER BY tong_chi DESC LIMIT 5");

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Báo Cáo Doanh Thu</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            text-align: center;
        }

        .container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 20px;
        }

        .box {
            width: 400px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-shadow: 0 0 10px #aaa;
            background: #fff;
        }

        canvas {
            max-width: 100%;
        }

        .export-button {
            padding: 10px 20px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 17px;
            margin-bottom: 20px;
        }
        .export-button:hover {
            background-color: #218838;
        }

        .back-button {
            margin: 20px;
            padding: 10px 20px;
            background-color: #dc3545;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        .back-button:hover {
            background-color: #c82333;
        }
    </style>
</head>

<body>

    <h2>Báo Cáo Doanh Thu</h2>

    <!-- Nút Xuất Báo Cáo Excel -->
    <button class="export-button" onclick="window.location.href='export_excel.php';">
        📥 Xuất Báo Cáo Excel
    </button>

    <div class="container">
        <!-- Tổng doanh thu & tổng đơn hàng -->
        <div class="box">
            <h3>Tổng Doanh Thu</h3>
            <p style="font-size: 24px; font-weight: bold; color: green;">
                <?= number_format($tong_data['tong_doanhthu'], 0, ',', '.'); ?> VND
            </p>
            <h3>Tổng Đơn Hàng</h3>
            <p style="font-size: 24px; font-weight: bold; color: blue;">
                <?= $tong_data['tong_donhang']; ?>
            </p>
        </div>

        <!-- Sản phẩm bán ra & tồn kho -->
        <div class="box">
            <h3>Sản Phẩm Bán Ra</h3>
            <p style="font-size: 24px; font-weight: bold; color: red;"><?= $sach_ban_ra; ?></p>
            <h3>Sách Tồn Kho</h3>
            <p style="font-size: 24px; font-weight: bold; color: gray;"><?= $sach_ton_kho; ?></p>
        </div>

        <!-- Biểu đồ doanh thu theo ngày -->
        <div class="box">
            <h3>Doanh Thu Theo Ngày</h3>
            <canvas id="chartNgay"></canvas>
        </div>

        <!-- Biểu đồ doanh thu theo tháng -->
        <div class="box">
            <h3>Doanh Thu Theo Tháng</h3>
            <canvas id="chartThang"></canvas>
        </div>

        <!-- Khách hàng mua nhiều nhất -->
        <div class="box">
            <h3>Top 5 Khách Hàng</h3>
            <ul>
                <?php foreach ($top_khachhang as $kh) {
                    echo "<li>{$kh['tendangnhap']} - {$kh['so_don']} đơn - " . number_format($kh['tong_chi'], 0, ',', '.') . " VND</li>";
                } ?>
            </ul>
        </div>
    </div>

<script>
    // Dữ liệu từ PHP
    const doanhThuNgay = <?= json_encode($doanhthu_ngay); ?>;
    const doanhThuThang = <?= json_encode($doanhthu_thang); ?>;

    // Biểu đồ doanh thu theo ngày
    new Chart(document.getElementById('chartNgay').getContext('2d'), {
        type: 'line',
        data: {
            labels: doanhThuNgay.map(d => d.ngay),
            datasets: [{
                label: 'Doanh thu (VND)',
                data: doanhThuNgay.map(d => d.doanh_thu),
                borderColor: 'blue',
                fill: false
            }]
        }
    });

    // Biểu đồ doanh thu theo tháng
    new Chart(document.getElementById('chartThang').getContext('2d'), {
        type: 'bar',
        data: {
            labels: doanhThuThang.map(d => d.thang),
            datasets: [{
                label: 'Doanh thu (VND)',
                data: doanhThuThang.map(d => d.doanh_thu),
                backgroundColor: 'green'
            }]
        }
    });
</script>

<!-- Nút quay lại -->
<button class="back-button" onclick="window.location.href='quanlysach.php';">🔙 Quay Lại</button>

</body>
</html>
