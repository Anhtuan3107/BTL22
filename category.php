<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';
$conn = getConnection();

if (!isset($_GET['ma_dms']) || !is_numeric($_GET['ma_dms'])) {
    die("Danh mục không hợp lệ.");
}

$ma_dms = intval($_GET['ma_dms']);

// Debug: In ra ma_dms để kiểm tra
echo "<!-- ma_dms: $ma_dms -->";

$sql_category = "SELECT ten_dms FROM danhmuc_sach WHERE ma_dms = ?";
$stmt_category = mysqli_prepare($conn, $sql_category);
mysqli_stmt_bind_param($stmt_category, "i", $ma_dms);
mysqli_stmt_execute($stmt_category);
$result_category = mysqli_stmt_get_result($stmt_category);

if (mysqli_num_rows($result_category) == 0) {
    die("Danh mục không tồn tại.");
}

$category = mysqli_fetch_assoc($result_category);
$category_name = htmlspecialchars($category['ten_dms'] ?? '');

// Debug: In ra tên danh mục
echo "<!-- category_name: $category_name -->";

// Truy vấn sách với thông tin khuyến mãi
$sql_books = "
    SELECT s.ma_sach, s.ten_sach, s.gia, s.mo_ta_ngan, s.link_sach,
           km.ma_km, km.ten_km, km.noi_dung, km.tu_ngay, km.den_ngay
    FROM sach s
    LEFT JOIN (
        SELECT ctkm.ma_sach, ctkm.ma_dms, ctkm.ma_tls, 
               MAX(
                   CASE 
                       WHEN ctkm.ma_sach IS NOT NULL THEN 3
                       WHEN ctkm.ma_dms IS NOT NULL THEN 2
                       WHEN ctkm.ma_tls IS NOT NULL THEN 1
                   END
               ) AS priority,
               MAX(
                   CAST(
                       REGEXP_REPLACE(
                           REGEXP_SUBSTR(km.noi_dung, 'Giảm[:\\s]*(\\d+)%'),
                           '[^0-9]', ''
                       ) AS DECIMAL
                   )
               ) AS max_giam
        FROM chi_tiet_khuyen_mai ctkm
        JOIN khuyen_mai km ON ctkm.ma_km = km.ma_km
        WHERE km.den_ngay >= CURDATE()
        GROUP BY ctkm.ma_sach, ctkm.ma_dms, ctkm.ma_tls
    ) max_km ON (s.ma_sach = max_km.ma_sach OR s.ma_dms = max_km.ma_dms OR s.ma_tls = max_km.ma_tls)
    LEFT JOIN chi_tiet_khuyen_mai ctkm ON (s.ma_sach = ctkm.ma_sach OR s.ma_dms = ctkm.ma_dms OR s.ma_tls = ctkm.ma_tls)
    LEFT JOIN khuyen_mai km ON ctkm.ma_km = km.ma_km 
        AND CAST(
                REGEXP_REPLACE(
                    REGEXP_SUBSTR(km.noi_dung, 'Giảm[:\\s]*(\\d+)%'),
                    '[^0-9]', ''
                ) AS DECIMAL
            ) = max_km.max_giam
    WHERE s.ma_dms = ?
    AND (km.den_ngay >= CURDATE() OR km.den_ngay IS NULL)
    GROUP BY s.ma_sach, s.ten_sach, s.gia, s.mo_ta_ngan, s.link_sach
    ORDER BY s.ten_sach ASC
";
$stmt_books = mysqli_prepare($conn, $sql_books);
mysqli_stmt_bind_param($stmt_books, "i", $ma_dms);
mysqli_stmt_execute($stmt_books);
$result_books = mysqli_stmt_get_result($stmt_books);

// Debug: Kiểm tra số hàng và lỗi
$num_rows = mysqli_num_rows($result_books);
echo "<!-- Number of rows: $num_rows -->";
if (!$result_books) {
    echo "<!-- Error: " . mysqli_error($conn) . " -->";
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danh mục: <?php echo $category_name; ?> - Lai Xá BookStore</title>
    <link rel="stylesheet" href="assets/styles/category.css">
    <link rel="stylesheet" href="assets/styles/header.css">
    <link rel="stylesheet" href="assets/styles/footer.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="category-container">
        <h1 class="category-title">Danh mục: <?php echo $category_name; ?></h1>
        
        <div class="book-list">
            <?php
            if ($num_rows > 0) {
                while ($book = mysqli_fetch_assoc($result_books)) {
                    $ma_sach = htmlspecialchars($book['ma_sach'] ?? '');
                    $ten_sach = htmlspecialchars($book['ten_sach'] ?? '');
                    $gia_goc = $book['gia'] ?? 0;
                    $mo_ta_ngan = htmlspecialchars($book['mo_ta_ngan'] ?? '');
                    $link_sach = htmlspecialchars($book['link_sach'] ?? '');
                    $noi_dung = $book['noi_dung'] ?? '';

                    // Trích xuất phần trăm giảm giá bằng PHP
                    $phan_tram_giam = 0;
                    if ($noi_dung && preg_match('/Giảm\s*[:\s]*(\d+)%/', $noi_dung, $matches)) {
                        $phan_tram_giam = (int)$matches[1];
                    }

                    // Debug
                    echo "<!-- ma_sach: $ma_sach, phan_tram_giam: $phan_tram_giam, noi_dung: " . htmlspecialchars($noi_dung ?? '') . " -->";

                    // Xử lý giá khuyến mãi
                    $gia_khuyen_mai = null;
                    if ($phan_tram_giam > 0) {
                        $gia_khuyen_mai = $gia_goc * (1 - $phan_tram_giam / 100);
                    }

                    $gia_hien_thi = number_format($gia_goc, 0, ',', '.') . " đ";
                    $gia_km_hien_thi = $gia_khuyen_mai ? number_format($gia_khuyen_mai, 0, ',', '.') . " đ" : null;

                    // Kiểm tra trạng thái đăng nhập
                    $isLoggedIn = isset($_SESSION['username']);
                    ?>
                    <div class="book-item">
                        <img src="<?php echo $link_sach ?: 'assets/images/no-image.jpg'; ?>" alt="<?php echo $ten_sach; ?>" class="book-image">
                        <h2 class="book-title"><a href="detail.php?id=<?php echo $ma_sach; ?>"><?php echo $ten_sach; ?></a></h2>
                        <p class="book-price">
                            <?php if ($gia_km_hien_thi): ?>
                                <span class="original-price"><?php echo $gia_hien_thi; ?></span>
                                <span class="discount-price"><?php echo $gia_km_hien_thi; ?></span>
                                <span class="discount-percentage">-<?php echo $phan_tram_giam; ?>%</span>
                            <?php else: ?>
                                <span class="normal-price"><?php echo $gia_hien_thi; ?></span>
                            <?php endif; ?>
                        </p>
                        <?php if ($isLoggedIn): ?>
                            <a href="cart.php?add=<?php echo $ma_sach; ?>" class="buy-button">Mua ngay</a>
                        <?php else: ?>
                            <p class="login-required">Đăng nhập để mua hàng <a href="login.php">Đăng nhập</a></p>
                        <?php endif; ?>
                    </div>
                    <?php
                }
            } else {
                echo "<p class='no-books'>Không có sách nào trong danh mục này.</p>";
            }
            ?>
        </div>
    </div>

    <?php 
    mysqli_stmt_close($stmt_category);
    mysqli_stmt_close($stmt_books);
    mysqli_close($conn);
    ?>
    <?php
    include 'footer.php';
    ?>
</body>
</html>