<?php
// Bật hiển thị lỗi để debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Bao gồm file config
require_once 'config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Kiểm tra đăng nhập
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Kết nối cơ sở dữ liệu
$conn = getConnection();
if ($conn->connect_error) {
    die("<!-- Debug: Kết nối cơ sở dữ liệu thất bại: " . $conn->connect_error . " -->");
}
echo "<!-- Debug: Kết nối cơ sở dữ liệu thành công -->";

// Hàm kiểm tra khuyến mãi cho sách
function getDiscount($conn, $ma_sach) {
    $currentDate = date('Y-m-d');
    $query = "
        SELECT km.noi_dung
        FROM khuyen_mai km
        JOIN chi_tiet_khuyen_mai ctkm ON km.ma_km = ctkm.ma_km
        JOIN sach s ON (ctkm.ma_sach = s.ma_sach OR ctkm.ma_dms = s.ma_dms OR ctkm.ma_tls = s.ma_tls)
        WHERE s.ma_sach = ? 
        AND ? BETWEEN km.tu_ngay AND km.den_ngay
        ORDER BY 
            CASE 
                WHEN km.noi_dung REGEXP 'Giảm\\s+[0-9]+%' 
                THEN CAST(REGEXP_REPLACE(km.noi_dung, '.*Giảm\\s+([0-9]+)%.*', '$1') AS UNSIGNED)
                ELSE 0 
            END DESC
        LIMIT 1
    ";
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        error_log("Prepare failed in getDiscount: " . $conn->error);
        return 0;
    }
    $stmt->bind_param("is", $ma_sach, $currentDate);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($result) {
        preg_match('/Giảm\\s*[:\\s]*(\\d+)%/', $result['noi_dung'], $matches);
        return isset($matches[1]) ? (int)$matches[1] : 0;
    }
    return 0;
}

// Thêm sản phẩm vào giỏ hàng
if (isset($_GET['add'])) {
    $ma_sach = (int)$_GET['add'];
    $quantity = isset($_GET['quantity']) ? (int)$_GET['quantity'] : 1;

    $stmt = $conn->prepare("SELECT so_luong FROM sach WHERE ma_sach = ?");
    $stmt->bind_param("i", $ma_sach);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($result && $quantity <= $result['so_luong']) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        $_SESSION['cart'][$ma_sach] = $quantity;
    } else {
        $_SESSION['cart_errors'] = ["Sản phẩm không đủ số lượng. Tồn kho hiện tại: " . ($result ? $result['so_luong'] : 0)];
    }
    header("Location: cart.php");
    exit();
}

// Xóa sản phẩm khỏi giỏ hàng (AJAX)
if (isset($_GET['remove'])) {
    header('Content-Type: application/json');
    $ma_sach = (int)$_GET['remove'];
    $response = ['success' => false, 'cartCount' => 0, 'total' => 0, 'cartEmpty' => false];

    if (isset($_SESSION['cart'][$ma_sach])) {
        unset($_SESSION['cart'][$ma_sach]);
        if (empty($_SESSION['cart'])) {
            unset($_SESSION['cart']);
            $response['cartEmpty'] = true;
        }

        // Tính lại tổng tiền
        $total = 0;
        if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $ma_sach => $quantity) {
                $stmt = $conn->prepare("SELECT gia FROM sach WHERE ma_sach = ?");
                $stmt->bind_param("i", $ma_sach);
                $stmt->execute();
                $book = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($book) {
                    $discount = getDiscount($conn, $ma_sach);
                    $currentPrice = $discount > 0 
                        ? round($book['gia'] * (1 - $discount / 100)) 
                        : $book['gia'];
                    $total += $currentPrice * $quantity;
                }
            }
        }

        $response['success'] = true;
        $response['cartCount'] = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
        $response['total'] = number_format($total, 0);
    }

    echo json_encode($response);
    $conn->close();
    exit(); // Đảm bảo dừng thực thi sau khi gửi JSON
}

// Hiển thị giỏ hàng (chỉ thực thi nếu không phải yêu cầu AJAX)
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giỏ Hàng</title>
    <link rel="stylesheet" href="assets/styles/header.css">
    <link rel="stylesheet" href="assets/styles/footer.css">
    <link rel="stylesheet" href="assets/styles/cart.css">
    <link rel="icon" href="assets/images/Lai Xá Bookstore.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/styles/common.css">
</head>
<body>
    <?php include 'header.php'; ?>
    <?php include 'breadcrumb.php'; ?>
    <?php echo generateBreadcrumb([
        ['title' => 'Trang Chủ', 'url' => 'index.php'],
        ['title' => 'Giỏ Hàng', 'url' => '']
    ]); ?>
    <div class="cart-container">
        <h2>Giỏ Hàng Của Bạn</h2>
        <?php
        // Hiển thị thông báo lỗi nếu có
        if (isset($_SESSION['cart_errors'])) {
            echo '<div class="error-messages">';
            foreach ($_SESSION['cart_errors'] as $error) {
                echo '<p class="error">' . htmlspecialchars($error) . '</p>';
            }
            echo '</div>';
            unset($_SESSION['cart_errors']);
        }

        // Debug session cart
        echo "<!-- Debug: Session cart = " . (isset($_SESSION['cart']) ? print_r($_SESSION['cart'], true) : 'Empty') . " -->";

        if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])): ?>
            <div class="empty-cart">
                <p>Giỏ hàng của bạn đang trống.</p>
                <a href="index.php" class="continue-shopping">Tiếp tục mua sắm</a>
            </div>
        <?php else: ?>
            <div class="cart-items">
                <?php
                $total = 0;
                foreach ($_SESSION['cart'] as $ma_sach => $quantity) {
                    $stmt = $conn->prepare("SELECT ma_sach, ten_sach, gia, link_sach, so_luong FROM sach WHERE ma_sach = ?");
                    if (!$stmt) {
                        echo "<!-- Debug: Prepare failed for ma_sach = $ma_sach: " . $conn->error . " -->";
                        continue;
                    }
                    $stmt->bind_param("i", $ma_sach);
                    if (!$stmt->execute()) {
                        echo "<!-- Debug: Execute failed for ma_sach = $ma_sach: " . $stmt->error . " -->";
                        $stmt->close();
                        continue;
                    }
                    $book = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if ($book) {
                        $discount = getDiscount($conn, $ma_sach);
                        $originalPrice = $book['gia'];
                        $currentPrice = $discount > 0 
                            ? round($originalPrice * (1 - $discount / 100)) 
                            : $book['gia'];
                        $subtotal = $currentPrice * $quantity;
                        $total += $subtotal;

                        echo "<!-- Debug: ma_sach = $ma_sach, ten_sach = " . htmlspecialchars($book['ten_sach']) . ", discount = $discount%, currentPrice = $currentPrice -->";
                ?>
                <div class="cart-item" data-ma-sach="<?php echo htmlspecialchars($book['ma_sach']); ?>">
                    <div class="cart-item-image">
                        <?php if ($book['link_sach']): ?>
                            <img src="<?php echo htmlspecialchars($book['link_sach']); ?>" alt="<?php echo htmlspecialchars($book['ten_sach']); ?>" class="cart-image">
                        <?php else: ?>
                            <div class="no-image">Không có ảnh</div>
                        <?php endif; ?>
                    </div>
                    <div class="cart-item-details">
                        <h3 class="cart-item-name"><?php echo htmlspecialchars($book['ten_sach']); ?></h3>
                        <div class="price-info">
                            <span class="current-price"><?php echo number_format($currentPrice, 0); ?>₫</span>
                            <?php if ($discount > 0): ?>
                                <span class="old-price"><?php echo number_format($originalPrice, 0); ?>₫</span>
                                <span class="discount"><?php echo $discount; ?>% OFF</span>
                            <?php endif; ?>
                        </div>
                        <div class="quantity-controls">
                            <button class="quantity-btn decrease" data-ma-sach="<?php echo $ma_sach; ?>">-</button>
                            <input type="number" id="quantity_<?php echo $ma_sach; ?>" 
                                   name="quantity[<?php echo $ma_sach; ?>]" 
                                   value="<?php echo $quantity; ?>" 
                                   min="1" 
                                   max="<?php echo $book['so_luong']; ?>" 
                                   class="quantity-input" 
                                   data-price="<?php echo $currentPrice; ?>" 
                                   data-ma-sach="<?php echo $ma_sach; ?>">
                            <button class="quantity-btn increase" data-ma-sach="<?php echo $ma_sach; ?>">+</button>
                        </div>
                        <p class="cart-item-subtotal">Thành tiền: <span id="subtotal_<?php echo $ma_sach; ?>"><?php echo number_format($subtotal, 0); ?>₫</span></p>
                    </div>
                    <div class="cart-item-actions">
                        <button class="remove-button" data-ma-sach="<?php echo $ma_sach; ?>" type="button">Xóa</button>
                    </div>
                </div>
                <?php
                    } else {
                        echo "<!-- Debug: Không tìm thấy sách với ma_sach = $ma_sach -->";
                        unset($_SESSION['cart'][$ma_sach]);
                    }
                }
                if (empty($_SESSION['cart'])) {
                    unset($_SESSION['cart']);
                }
                ?>
            </div>
            <div class="cart-summary">
                <p>Tổng cộng: <span id="total"><?php echo number_format($total, 0); ?>₫</span></p>
                <a href="checkout.php" class="checkout-button">Thanh Toán Ngay</a>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'footer.php'; ?>
    <script src="assets/js/cart.js" defer></script>
</body>
</html>

<?php
$conn->close();
?>