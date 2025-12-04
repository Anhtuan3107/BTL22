<?php
require_once 'config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$conn = getConnection();
$ma_sach = $_GET['id'] ?? null;

if (!$ma_sach) {
    header("Location: index.php");
    exit();
}

// Lấy thông tin sách và khuyến mãi với ưu tiên phần trăm cao nhất
$stmt = $conn->prepare("
    SELECT s.*, tls.ten_tls, nxb.ten_nxb,
           km.ma_km, km.ten_km, km.noi_dung AS discount_info, km.tu_ngay, km.den_ngay,
           ctkm.ma_sach, ctkm.ma_dms, ctkm.ma_tls
    FROM sach s 
    LEFT JOIN the_loai_sach tls ON s.ma_tls = tls.ma_tls 
    LEFT JOIN nha_xuat_ban nxb ON s.ma_nxb = nxb.ma_nxb 
    LEFT JOIN chi_tiet_khuyen_mai ctkm ON 
        (ctkm.ma_sach = s.ma_sach OR ctkm.ma_dms = s.ma_dms OR ctkm.ma_tls = s.ma_tls)
    LEFT JOIN khuyen_mai km ON ctkm.ma_km = km.ma_km
    WHERE s.ma_sach = ? AND (km.ma_km IS NULL OR ? BETWEEN km.tu_ngay AND km.den_ngay)
    ORDER BY 
        CASE 
            WHEN km.noi_dung REGEXP 'Giảm\s+[0-9]+%' 
            THEN CAST(REGEXP_REPLACE(km.noi_dung, '.*Giảm\s+([0-9]+)%.*', '$1') AS UNSIGNED)
            ELSE 0 
        END DESC
    LIMIT 1
");
$currentDate = date('Y-m-d');
$stmt->bind_param("is", $ma_sach, $currentDate);

if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->execute();
$result = $stmt->get_result();
$book = $result->fetch_assoc();
$stmt->close();

if (!$book) {
    header("Location: index.php?message=Sách không tồn tại");
    exit();
}

// Tính giá sau khuyến mãi
$original_price = $book['gia']; // Chỉ có cột 'gia' trong bảng sach, không có 'gia_cu'
$current_price = $original_price;
$discount_percentage = 0;
$discount_info = '';

if ($book['ma_km']) {
    // Trích xuất phần trăm giảm giá từ noi_dung
    preg_match('/Giảm\s*[:\s]*(\d+)%/', $book['discount_info'], $matches);
    $discount_percentage = isset($matches[1]) ? (int)$matches[1] : 0;

    if ($discount_percentage > 0) {
        $current_price = round($original_price * (1 - $discount_percentage / 100));
    }

    // Xác định loại khuyến mãi
    if ($book['ma_sach'] == $ma_sach) {
        $discount_info = "Khuyến mãi sách: " . htmlspecialchars($book['ten_km']);
    } elseif ($book['ma_tls'] == $book['ma_tls']) { // Điều kiện này luôn đúng, cần kiểm tra cẩn thận
        $discount_info = "Khuyến mãi thể loại " . htmlspecialchars($book['ten_tls']) . ": " . htmlspecialchars($book['ten_km']);
    } elseif ($book['ma_dms'] == $book['ma_dms']) { // Điều kiện này luôn đúng, cần kiểm tra cẩn thận
        $discount_info = "Khuyến mãi danh mục: " . htmlspecialchars($book['ten_km']);
    }
}

// Xử lý số lượng
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
$quantity_error = '';
if ($quantity <= 0) {
    $quantity = 1;
}
if ($quantity > $book['so_luong']) {
    $quantity_error = "Số lượng vượt quá tồn kho (còn {$book['so_luong']} sản phẩm).";
    $quantity = $book['so_luong'];
}

// Biến thông báo
$cart_message = '';
$buy_message = '';

// Xử lý thêm vào giỏ hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$quantity_error && !isset($_POST['rating']) && isset($_POST['add_to_cart'])) {
    if (!isset($_SESSION['username'])) {
        $cart_message = "Vui lòng <a href='login.php'>đăng nhập</a> để thêm vào giỏ hàng.";
    } else {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        $_SESSION['cart'][$ma_sach] = $quantity;
        $cart_message = "Đã thêm vào giỏ hàng thành công!";
    }
}

// Xử lý mua ngay
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$quantity_error && !isset($_POST['rating']) && isset($_POST['buy_now'])) {
    if (!isset($_SESSION['username'])) {
        $buy_message = "Vui lòng <a href='login.php'>đăng nhập</a> để mua hàng.";
    } else {
        header("Location: cart.php?add={$ma_sach}&quantity={$quantity}");
        exit();
    }
}

// Xử lý đánh giá
$rating_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rating'])) {
    if (!isset($_SESSION['username'])) {
        $rating_error = "Vui lòng <a href='login.php'>đăng nhập</a> để đánh giá.";
    } else {
        $rating = (int)$_POST['rating'];
        $comment = $_POST['comment'] ?? '';
        $username = $_SESSION['username'];

        if ($rating < 1 || $rating > 5) {
            $rating_error = "Điểm đánh giá phải từ 1 đến 5 sao.";
        } else {
            $stmt = $conn->prepare("INSERT INTO danh_gia (ma_sach, tendangnhap, diem_danh_gia, noi_dung) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isis", $ma_sach, $username, $rating, $comment);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// Phân trang đánh giá
$reviews_per_page = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $reviews_per_page;

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM danh_gia WHERE ma_sach = ?");
$stmt->bind_param("i", $ma_sach);
$stmt->execute();
$total_reviews = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();
$total_pages = ceil($total_reviews / $reviews_per_page);

$stmt = $conn->prepare("SELECT dg.*, kh.ten_kh FROM danh_gia dg 
                        LEFT JOIN khach_hang kh ON dg.tendangnhap = kh.tendangnhap 
                        WHERE dg.ma_sach = ? ORDER BY dg.ngay_danh_gia DESC LIMIT ? OFFSET ?");
$stmt->bind_param("iii", $ma_sach, $reviews_per_page, $offset);
$stmt->execute();
$reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$avg_rating = 0;
if ($total_reviews > 0) {
    $stmt = $conn->prepare("SELECT AVG(diem_danh_gia) as avg FROM danh_gia WHERE ma_sach = ?");
    $stmt->bind_param("i", $ma_sach);
    $stmt->execute();
    $avg_rating = round($stmt->get_result()->fetch_assoc()['avg'], 1);
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chi Tiết Sách - <?php echo htmlspecialchars($book['ten_sach']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/styles/detail.css">
    <link rel="stylesheet" href="assets/styles/header.css">
    <link rel="stylesheet" href="assets/styles/footer.css">
    <link rel="stylesheet" href="assets/styles/common.css">
    <link rel="icon" href="assets/images/Lai Xá Bookstore.png">
    <script>
    function toggleReviewForm() {
        const form = document.getElementById('review-form');
        form.style.display = form.style.display === 'block' ? 'none' : 'block';
    }

    function showTab(tabId) {
        document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        document.getElementById(tabId).classList.add('active');
        document.querySelector(`button[onclick="showTab('${tabId}')"]`).classList.add('active');
    }
    </script>
</head>

<body>
    <?php include 'header.php'; ?>
    <!-- Sửa breadcrumb -->
    <?php include 'breadcrumb.php'; ?>
    <?php echo generateBreadcrumb([
    ['title' => 'Trang Chủ', 'url' => 'index.php'],
    ['title' => 'Chi Tiết', 'url' => 'index.php'],
    ['title' => $book['ten_sach'], 'url' => '']
]); ?>
    <div class="detail-container">
        <div class="book-wrapper">
            <div class="book-image-container">
                <?php if ($book['link_sach']): ?>
                <img src="<?php echo htmlspecialchars($book['link_sach']); ?>"
                    alt="<?php echo htmlspecialchars($book['ten_sach']); ?>" class="book-image">
                <?php else: ?>
                <div class="no-image">Không có ảnh</div>
                <?php endif; ?>
                <div class="stock-info">
                    <span class="stock-label">Tình trạng: </span>
                    <span class="stock-status <?php echo $book['so_luong'] > 0 ? 'in-stock' : 'out-of-stock'; ?>">
                        <?php echo $book['so_luong'] > 0 ? "Còn hàng ({$book['so_luong']} sản phẩm)" : 'Hết hàng'; ?>
                    </span>
                </div>
            </div>

            <div class="book-details">
                <h2 class="book-title"><?php echo htmlspecialchars($book['ten_sach']); ?></h2>
                <div class="price-section">
                    <span class="current-price"><?php echo number_format($current_price, 0); ?>₫</span>
                    <?php if ($original_price > $current_price): ?>
                    <span class="old-price"><?php echo number_format($original_price, 0); ?>₫</span>
                    <span class="discount-label"><?php echo $discount_percentage; ?>% OFF</span>
                    <?php endif; ?>
                    <?php if ($discount_info && $discount_percentage > 0): ?>
                    <p class="discount-info"><?php echo $discount_info; ?></p>
                    <?php endif; ?>
                </div>

                <div class="book-meta">
                    <p><strong>Thể loại:</strong> <?php echo htmlspecialchars($book['ten_tls'] ?: 'Không xác định'); ?>
                    </p>
                    <p><strong>Suất Xứ:</strong> <?php echo htmlspecialchars($book['ten_nxb'] ?: 'Không xác định'); ?>
                    </p>
                    <p><strong>Ngày cập nhật:</strong> <?php echo date('d/m/Y', strtotime($book['ngay_cap_nhat'])); ?>
                    </p>
                    <p><strong>Đánh giá:</strong>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fas fa-star <?php echo $i <= $avg_rating ? 'rated' : ''; ?>"></i>
                        <?php endfor; ?>
                        (<?php echo $avg_rating; ?>/5 - <?php echo $total_reviews; ?> đánh giá)
                    </p>
                </div>

                <form method="POST" action="">
                    <div class="quantity-section">
                        <label for="quantity" class="quantity-label">Số lượng:</label>
                        <input type="number" id="quantity" name="quantity" value="<?php echo $quantity; ?>" min="1"
                            max="<?php echo $book['so_luong']; ?>" onchange="this.form.submit()">
                        <?php if ($quantity_error): ?>
                        <span class="quantity-error"><?php echo $quantity_error; ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="action-buttons">
                        <button type="submit" name="buy_now" class="buy-button">Mua ngay</button>
                        <button type="submit" name="add_to_cart" class="add-to-cart-button">Thêm vào giỏ hàng</button>
                    </div>
                    <?php if ($buy_message): ?>
                    <div class="message"><?php echo $buy_message; ?></div>
                    <?php endif; ?>
                    <?php if ($cart_message): ?>
                    <div class="message <?php echo strpos($cart_message, 'thành công') !== false ? 'success' : ''; ?>">
                        <?php echo $cart_message; ?>
                    </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Tab mô tả và đánh giá (giữ nguyên phần này) -->
        <div class="tab-container">
            <div class="tab-buttons">
                <button class="tab-btn active" onclick="showTab('description')">Mô tả chi tiết</button>
                <button class="tab-btn" onclick="showTab('reviews')">Đánh giá (<?php echo $total_reviews; ?>)</button>
            </div>

            <div id="description" class="tab-content active">
                <div class="description-content">
                    <?php echo $book['mo_ta_chi_tiet'] ? nl2br(htmlspecialchars($book['mo_ta_chi_tiet'])) : 'Không có mô tả chi tiết.'; ?>
                </div>
            </div>

            <div id="reviews" class="tab-content">
                <div class="book-reviews">
                    <button class="show-review-form" onclick="toggleReviewForm()">Viết đánh giá</button>
                    <div id="review-form" class="review-form" style="display: none;">
                        <?php if (isset($_SESSION['username'])): ?>
                        <form method="POST" action="">
                            <div class="rating-section">
                                <label>Điểm đánh giá:</label>
                                <select name="rating" required>
                                    <option value="">Chọn số sao</option>
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?> sao</option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="comment-section">
                                <label for="comment">Bình luận:</label>
                                <textarea id="comment" name="comment" rows="4"
                                    placeholder="Nhập bình luận của bạn..."></textarea>
                            </div>
                            <?php if ($rating_error): ?>
                            <span class="rating-error"><?php echo $rating_error; ?></span>
                            <?php endif; ?>
                            <button type="submit" class="submit-review">Gửi đánh giá</button>
                        </form>
                        <?php else: ?>
                        <p>Vui lòng <a href="login.php">đăng nhập</a> để viết đánh giá.</p>
                        <?php endif; ?>
                    </div>

                    <div class="review-list">
                        <?php if (count($reviews) > 0): ?>
                        <?php foreach ($reviews as $review): ?>
                        <div class="review-item">
                            <div class="review-header">
                                <span
                                    class="reviewer"><?php echo htmlspecialchars($review['ten_kh'] ?: $review['tendangnhap']); ?></span>
                                <span
                                    class="review-date"><?php echo date('d/m/Y H:i', strtotime($review['ngay_danh_gia'])); ?></span>
                            </div>
                            <div class="review-rating">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?php echo $i <= $review['diem_danh_gia'] ? 'rated' : ''; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <div class="review-content">
                                <?php echo htmlspecialchars($review['noi_dung'] ?: 'Không có bình luận.'); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <p>Chưa có đánh giá nào cho sản phẩm này.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Phân trang (giữ nguyên phần này) -->
                    <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                        <a href="?id=<?php echo $ma_sach; ?>&page=<?php echo $page - 1; ?>" class="page-link">Trang
                            trước</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?id=<?php echo $ma_sach; ?>&page=<?php echo $i; ?>"
                            class="page-link <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>
                        <?php if ($page < $total_pages): ?>
                        <a href="?id=<?php echo $ma_sach; ?>&page=<?php echo $page + 1; ?>" class="page-link">Trang
                            sau</a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>

</html>