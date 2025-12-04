<?php
require_once 'config.php';

// Kiểm tra session và khởi động nếu cần
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Hàm trích xuất phần trăm giảm giá từ chuỗi nội dung khuyến mãi
function extractDiscountPercent($noi_dung) {
    if (preg_match('/Giảm\s*[:\s]*(\d+)%/', $noi_dung, $matches)) {
        return (int)$matches[1];
    }
    return 0;
}

// Hàm áp dụng khuyến mãi cho sách (có thể mở rộng trong tương lai)
function applyPromotion(&$book, $promotion) {
    if ($promotion && isset($promotion['noi_dung'])) {
        $discount_percent = extractDiscountPercent($promotion['noi_dung']);
        echo "<!-- Applying promotion for " . htmlspecialchars($book['ten_sach']) . ": " . $discount_percent . "% -->";
        if ($discount_percent > 0) {
            $book['discount_percent'] = $discount_percent;
            $book['gia'] = round($book['gia'] * (1 - $discount_percent / 100));
        }
    } else {
        echo "<!-- No promotion applied for " . htmlspecialchars($book['ten_sach']) . " -->";
    }
}

// Lấy danh sách sách bán chạy nhất với khuyến mãi cao nhất
$sql_bestsellers = "
    SELECT s.ma_sach, s.ten_sach, s.gia, s.link_sach, s.ma_dms, s.ma_tls, 
           COALESCE(SUM(ctdh.so_luong), 0) as total_sold,
           km.ten_km, km.loai_km, km.noi_dung, km.ma_km
    FROM sach s
    LEFT JOIN chi_tiet_don_hang ctdh ON s.ma_sach = ctdh.ma_sach
    LEFT JOIN (
        SELECT ma_sach, ma_dms, ma_tls, ma_km, ten_km, loai_km, noi_dung
        FROM (
            SELECT ctkm.ma_sach, ctkm.ma_dms, ctkm.ma_tls, km.ma_km, km.ten_km, km.loai_km, km.noi_dung,
                   ROW_NUMBER() OVER (PARTITION BY COALESCE(ctkm.ma_sach, ctkm.ma_dms, ctkm.ma_tls) 
                                     ORDER BY 
                                        CASE WHEN ctkm.ma_sach IS NOT NULL THEN 3
                                             WHEN ctkm.ma_dms IS NOT NULL THEN 2
                                             WHEN ctkm.ma_tls IS NOT NULL THEN 1 END DESC,
                                        CASE WHEN km.noi_dung REGEXP 'Giảm\s+[0-9]+%' 
                                             THEN CAST(REGEXP_REPLACE(km.noi_dung, '.*Giảm\s+([0-9]+)%.*', '$1') AS UNSIGNED)
                                             ELSE 0 END DESC) AS rn
            FROM chi_tiet_khuyen_mai ctkm
            JOIN khuyen_mai km ON ctkm.ma_km = km.ma_km 
            WHERE km.tu_ngay <= CURDATE() AND km.den_ngay >= CURDATE()
        ) ranked_km
        WHERE rn = 1
    ) km ON (s.ma_sach = km.ma_sach OR s.ma_dms = km.ma_dms OR s.ma_tls = km.ma_tls)
    GROUP BY s.ma_sach, s.ten_sach, s.gia, s.link_sach, s.ma_dms, s.ma_tls
    ORDER BY total_sold DESC
    LIMIT 5";
$result_bestsellers = $conn->query($sql_bestsellers);
$bestsellers = [];
if ($result_bestsellers) {
    while ($row = $result_bestsellers->fetch_assoc()) {
        $row['original_price'] = $row['gia'];
        applyPromotion($row, [
            'ma_km' => $row['ma_km'],
            'noi_dung' => $row['noi_dung']
        ]);
        $bestsellers[] = $row;
    }
} else {
    echo "<!-- Error in bestsellers query: " . $conn->error . " -->";
}

// Kiểm tra đăng nhập
$isLoggedIn = isset($_SESSION['username']);
$la_quantri = isset($_SESSION['la_quantri']) ? $_SESSION['la_quantri'] : 0;

// Lấy danh sách sách nổi bật (sách mới nhất) với khuyến mãi cao nhất
$sql = "
    SELECT s.ma_sach, s.ten_sach, s.gia, s.link_sach, s.ma_dms, s.ma_tls,
           km.ten_km, km.loai_km, km.noi_dung, km.ma_km
    FROM sach s
    LEFT JOIN (
        SELECT ma_sach, ma_dms, ma_tls, ma_km, ten_km, loai_km, noi_dung
        FROM (
            SELECT ctkm.ma_sach, ctkm.ma_dms, ctkm.ma_tls, km.ma_km, km.ten_km, km.loai_km, km.noi_dung,
                   ROW_NUMBER() OVER (PARTITION BY COALESCE(ctkm.ma_sach, ctkm.ma_dms, ctkm.ma_tls) 
                                     ORDER BY 
                                        CASE WHEN ctkm.ma_sach IS NOT NULL THEN 3
                                             WHEN ctkm.ma_dms IS NOT NULL THEN 2
                                             WHEN ctkm.ma_tls IS NOT NULL THEN 1 END DESC,
                                        CASE WHEN km.noi_dung REGEXP 'Giảm\s+[0-9]+%' 
                                             THEN CAST(REGEXP_REPLACE(km.noi_dung, '.*Giảm\s+([0-9]+)%.*', '$1') AS UNSIGNED)
                                             ELSE 0 END DESC) AS rn
            FROM chi_tiet_khuyen_mai ctkm
            JOIN khuyen_mai km ON ctkm.ma_km = km.ma_km 
            WHERE km.tu_ngay <= CURDATE() AND km.den_ngay >= CURDATE()
        ) ranked_km
        WHERE rn = 1
    ) km ON (s.ma_sach = km.ma_sach OR s.ma_dms = km.ma_dms OR s.ma_tls = km.ma_tls)
    ORDER BY s.ngay_cap_nhat DESC 
    LIMIT 5";
$result = $conn->query($sql);
$books = [];
if ($result) {
    $book_map = [];
    while ($row = $result->fetch_assoc()) {
        if (!isset($book_map[$row['ma_sach']])) {
            $row['original_price'] = $row['gia'];
            applyPromotion($row, [
                'ma_km' => $row['ma_km'],
                'noi_dung' => $row['noi_dung']
            ]);
            $book_map[$row['ma_sach']] = $row;
        }
    }
    $books = array_values($book_map);
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Trang Chủ</title>
    <link rel="stylesheet" href="assets/styles/header.css">
    <link rel="stylesheet" href="assets/styles/footer.css">
    <link rel="stylesheet" href="assets/styles/welcome.css">
    <link rel="stylesheet" href="assets/styles/banner.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="icon" href="assets/images/Lai Xá Bookstore.png">
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="banner-container">
        <button class="banner-btn prev">❮</button>
        <div class="banner-slides" id="bannerSlides">
            <div class="banner-slide">
                <img src="assets/images/anhnen1.jpg" alt="Banner 1">
                <div class="banner-text">
                    <h2>Sản phẩm Mới Nhất</h2>
                    <p>Khám phá các ưu đãi mới cập nhật</p>
                </div>
            </div>
            <div class="banner-slide">
                <img src="assets/images/anhnen2.jpg" alt="Banner 2">
                <div class="banner-text">
                    <h2>Ưu Đãi Đặc Biệt</h2>
                    <p>Giảm giá lên đến 50% trong tuần này</p>
                </div>
            </div>
            <div class="banner-slide">
                <img src="assets/images/anhnen3.jpg" alt="Banner 3">
                <div class="banner-text">
                    <h2>Bộ Sưu Tập Nổi Bật</h2>
                    <p>Các tựa sản phẩm được yêu thích nhất</p>
                </div>
            </div>
        </div>
        <button class="banner-btn next">❯</button>
        <div class="banner-dots" id="bannerDots">
            <span class="dot active"></span>
            <span class="dot"></span>
            <span class="dot"></span>
        </div>
    </div>

    <div class="policy-container">
        <div class="policy-item">
            <i class="fas fa-truck"></i>
            <div class="policy-text">
                <strong>Miễn Phí Ship</strong><br>
                Đơn hàng trên 1 triệu
            </div>
        </div>
        <div class="policy-item">
            <i class="fas fa-sync-alt"></i>
            <div class="policy-text">
                <strong>Miễn Phí trả hàng</strong><br>
                Trong 30 ngày
            </div>
        </div>
        <div class="policy-item">
            <i class="fas fa-tags"></i>
            <div class="policy-text">
                <strong>Nhận ưu đãi 20%</strong><br>
                Khi đăng ký thành viên
            </div>
        </div>
        <div class="policy-item">
            <i class="fas fa-headset"></i>
            <div class="policy-text">
                <strong>Hỗ trợ 24/24</strong><br>
                Dịch vụ hỗ trợ 24/24
            </div>
        </div>
    </div>
    <!-- Sản Phẩm Nổi Bật -->
    <div class="welcome-container">
        <div class="welcome-content">
            <h3>sản phẩm Nổi Bật</h3>
            <div class="book-grid">
                <?php if (empty($books)): ?>
                <p>Không có sản phẩm nào để hiển thị.</p>
                <?php else: ?>
                <?php foreach ($books as $book): ?>
                <div class="book-card">
                    <?php if ($book['link_sach']): ?>
                    <img src="<?php echo htmlspecialchars($book['link_sach']); ?>"
                        alt="<?php echo htmlspecialchars($book['ten_sach']); ?>" class="book-image">
                    <?php else: ?>
                    <div class="no-image">Không có ảnh</div>
                    <?php endif; ?>
                    <div class="book-info">
                        <a href="detail.php?id=<?php echo $book['ma_sach']; ?>" class="book-name">
                            <?php echo htmlspecialchars($book['ten_sach']); ?>
                        </a>
                        <div class="book-prices">
                            <span class="book-price"><?php echo number_format($book['gia'], 0); ?>₫</span>
                            <?php if (isset($book['discount_percent'])): ?>
                            <span
                                class="book-old-price"><?php echo number_format($book['original_price'], 0); ?>₫</span>
                            <span class="discount-badge">-<?php echo $book['discount_percent']; ?>%</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($isLoggedIn): ?>
                        <a href="cart.php?add=<?php echo $book['ma_sach']; ?>" class="buy-button">Mua ngay</a>
                        <?php else: ?>
                        <p class="login-required">Vui lòng <a href="login.php">đăng nhập</a> để mua sản phẩm.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sách Bán Chạy -->
    <div class="welcome-container">
        <div class="welcome-content">
            <h3>Sản Phẩm Bán Chạy Nhất</h3>
            <div class="book-grid">
                <?php if (empty($bestsellers)): ?>
                <p>Không có sản phẩm nào để hiển thị.</p>
                <?php else: ?>
                <?php foreach ($bestsellers as $book): ?>
                <div class="book-card bestseller-card">
                    <?php if ($book['link_sach']): ?>
                    <img src="<?php echo htmlspecialchars($book['link_sach']); ?>"
                        alt="<?php echo htmlspecialchars($book['ten_sach']); ?>" class="book-image">
                    <?php else: ?>
                    <div class="no-image">Không có ảnh</div>
                    <?php endif; ?>
                    <div class="book-info">
                        <a href="detail.php?id=<?php echo $book['ma_sach']; ?>" class="book-name">
                            <?php echo htmlspecialchars($book['ten_sach']); ?>
                        </a>
                        <div class="book-prices">
                            <span class="book-price"><?php echo number_format($book['gia'], 0); ?>₫</span>
                            <?php if (isset($book['discount_percent'])): ?>
                            <span
                                class="book-old-price"><?php echo number_format($book['original_price'], 0); ?>₫</span>
                            <span class="discount-badge">-<?php echo $book['discount_percent']; ?>%</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($isLoggedIn): ?>
                        <a href="cart.php?add=<?php echo $book['ma_sach']; ?>" class="buy-button">Mua ngay</a>
                        <?php else: ?>
                        <p class="login-required">Vui lòng <a href="login.php">đăng nhập</a> để mua sản phẩm.</p>
                        <?php endif; ?>
                        <span class="bestseller-badge">Bán chạy</span>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>


    <?php include 'footer.php'; ?>
    <script src="assets/js/banner.js"></script>
</body>

</html>
<?php
$conn->close();
?>