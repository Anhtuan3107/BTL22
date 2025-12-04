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

// Kiểm tra giỏ hàng
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

$conn = getConnection();
$username = $_SESSION['username'];
$error = '';
$success = '';
$total_price = 0;
$has_out_of_stock = false;

// Xóa sản phẩm khỏi giỏ hàng
if (isset($_POST['remove_item'])) {
    $ma_sach = (int)$_POST['ma_sach'];
    if (isset($_SESSION['cart'][$ma_sach])) {
        unset($_SESSION['cart'][$ma_sach]);
        if (empty($_SESSION['cart'])) {
            unset($_SESSION['cart']);
            header("Location: cart.php");
            exit();
        }
    }
    header("Location: checkout.php");
    exit();
}

// Lấy danh sách hình thức thanh toán
$stmt_httt = $conn->prepare("SELECT ma_httt, ten_httt FROM hinh_thuc_thanh_toan");
$stmt_httt->execute();
$payment_methods = $stmt_httt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_httt->close();

// Xử lý cập nhật số lượng sản phẩm trong giỏ hàng
if (isset($_POST['update_quantity'])) {
    $ma_sach = (int)$_POST['ma_sach'];
    $new_quantity = max(1, (int)$_POST['quantity']);
    if (isset($_SESSION['cart'][$ma_sach])) {
        $_SESSION['cart'][$ma_sach] = $new_quantity;
        if ($new_quantity <= 0) {
            unset($_SESSION['cart'][$ma_sach]);
        }
        if (empty($_SESSION['cart'])) {
            unset($_SESSION['cart']);
            header("Location: cart.php");
            exit();
        }
    }
    header("Location: checkout.php");
    exit();
}

// Hàm trích xuất phần trăm giảm giá từ nội dung khuyến mãi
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

// Tính tổng tiền và kiểm tra tồn kho
$cart_items = [];
foreach ($_SESSION['cart'] as $ma_sach => $quantity) {
    $stmt = $conn->prepare("SELECT ma_sach, ten_sach, gia, so_luong, link_sach, ma_dms, ma_tls FROM sach WHERE ma_sach = ?");
    $stmt->bind_param("i", $ma_sach);
    $stmt->execute();
    $book = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($book) {
        $out_of_stock = $book['so_luong'] < $quantity;
        if ($out_of_stock) {
            $has_out_of_stock = true;
            $error .= "Sản phẩm '{$book['ten_sach']}' không đủ số lượng tồn kho (còn {$book['so_luong']} sản phẩm).<br>";
        }

        // Kiểm tra khuyến mãi
        $discount = getDiscount($conn, $ma_sach);
        $originalPrice = $book['gia'];
        $price = $discount > 0 ? round($originalPrice * (1 - $discount / 100)) : $originalPrice;

        $subtotal = $price * $quantity;
        $total_price += $subtotal;
        $cart_items[] = [
            'ma_sach' => $book['ma_sach'],
            'ten_sach' => $book['ten_sach'],
            'gia' => $book['gia'],
            'price_after_discount' => $price,
            'so_luong' => $quantity,
            'subtotal' => $subtotal,
            'link_sach' => $book['link_sach'],
            'out_of_stock' => $out_of_stock,
            'so_luong_ton_kho' => $book['so_luong']
        ];
    } else {
        unset($_SESSION['cart'][$ma_sach]);
        $error .= "Sản phẩm với mã $ma_sach không tồn tại.<br>";
    }
}
if (empty($_SESSION['cart'])) {
    unset($_SESSION['cart']);
    header("Location: cart.php");
    exit();
}

// Xử lý thanh toán khi submit form
if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($error) && !$has_out_of_stock) {
    $ten_kh = trim($_POST['ten_kh'] ?? '');
    $gioi_tinh = (int)$_POST['gioi_tinh'] ?? 0;
    $dia_chi = trim($_POST['dia_chi'] ?? '');
    $dien_thoai = trim($_POST['dien_thoai'] ?? '');
    $ngay_sinh = (int)$_POST['ngay_sinh'] ?? 0;
    $thang_sinh = (int)$_POST['thang_sinh'] ?? 0;
    $nam_sinh = (int)$_POST['nam_sinh'] ?? 0;
    $cmnd = trim($_POST['cmnd'] ?? '');
    $ma_httt = (int)$_POST['ma_httt'] ?? 1;
    $qr_scanned = isset($_POST['qr_scanned']) ? 1 : 0;

    // Kiểm tra dữ liệu đầu vào
    if (empty($ten_kh) || empty($dia_chi) || empty($dien_thoai) || empty($cmnd) || $ngay_sinh == 0 || $thang_sinh == 0 || $nam_sinh == 0) {
        $error = "Vui lòng điền đầy đủ thông tin!";
    } elseif (!is_numeric($dien_thoai) || strlen($dien_thoai) < 10) {
        $error = "Số điện thoại không hợp lệ!";
    } elseif (!is_numeric($cmnd) || strlen($cmnd) < 9) {
        $error = "CMND/CCCD không hợp lệ!";
    } elseif ($ma_httt == 2 && !$qr_scanned) {
        $error = "Vui lòng xác nhận đã quét mã QR và thanh toán thành công!";
    } else {
        // Cập nhật thông tin khách hàng
        $stmt = $conn->prepare("
            UPDATE khach_hang 
            SET ten_kh = ?, gioi_tinh = ?, dia_chi = ?, dien_thoai = ?, ngay_sinh = ?, thang_sinh = ?, nam_sinh = ?, cmnd = ? 
            WHERE tendangnhap = ?
        ");
        $stmt->bind_param("sisiiiiss", $ten_kh, $gioi_tinh, $dia_chi, $dien_thoai, $ngay_sinh, $thang_sinh, $nam_sinh, $cmnd, $username);

        if ($stmt->execute()) {
            // Tạo đơn hàng
            $trang_thai_thanh_toan = ($ma_httt == 2) ? 1 : 0; // Nếu chuyển khoản, giả định đã thanh toán
            $ngay_lap_dh = date('Y-m-d H:i:s');
            $ngay_giao_dh = null;
            $dia_chi_giao = $dia_chi;

            $stmt_dh = $conn->prepare("
                INSERT INTO donhang (ngay_lap_dh, ngay_giao_dh, dia_chi_giao, trang_thai_thanh_toan, ma_httt, tendangnhap) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt_dh->bind_param("ssssis", $ngay_lap_dh, $ngay_giao_dh, $dia_chi_giao, $trang_thai_thanh_toan, $ma_httt, $username);

            if ($stmt_dh->execute()) {
                $ma_dh = $conn->insert_id;

                // Thêm chi tiết đơn hàng và cập nhật số lượng tồn kho
                foreach ($cart_items as $item) {
                    $ma_sach = $item['ma_sach'];
                    $quantity = $item['so_luong'];
                    $don_gia = $item['price_after_discount'];

                    $stmt_ctdh = $conn->prepare("
                        INSERT INTO chi_tiet_don_hang (ma_sach, ma_dh, so_luong, don_gia) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt_ctdh->bind_param("iiid", $ma_sach, $ma_dh, $quantity, $don_gia);
                    $stmt_ctdh->execute();
                    $stmt_ctdh->close();

                    $stmt_update_qty = $conn->prepare("
                        UPDATE sach 
                        SET so_luong = so_luong - ? 
                        WHERE ma_sach = ?
                    ");
                    $stmt_update_qty->bind_param("ii", $quantity, $ma_sach);
                    $stmt_update_qty->execute();
                    $stmt_update_qty->close();
                }

                unset($_SESSION['cart']);
                $success = "Đặt hàng thành công! Mã đơn hàng: #$ma_dh.";
            } else {
                $error = "Lỗi khi tạo đơn hàng: " . $conn->error;
            }
            $stmt_dh->close();
        } else {
            $error = "Lỗi khi cập nhật thông tin: " . $conn->error;
        }
        $stmt->close();
    }
}

// Lấy thông tin khách hàng hiện tại
$stmt_kh = $conn->prepare("
    SELECT ten_kh, gioi_tinh, dia_chi, dien_thoai, ngay_sinh, thang_sinh, nam_sinh, cmnd 
    FROM khach_hang 
    WHERE tendangnhap = ?
");
$stmt_kh->bind_param("s", $username);
$stmt_kh->execute();
$customer = $stmt_kh->get_result()->fetch_assoc();
$stmt_kh->close();
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh Toán</title>
    <link rel="stylesheet" href="assets/styles/header.css">
    <link rel="stylesheet" href="assets/styles/footer.css">
    <link rel="stylesheet" href="assets/styles/checkout.css">
    <link rel="stylesheet" href="assets/styles/common.css">
    <link rel="icon" href="assets/images/Lai Xá Bookstore.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
    #qr-code-container {
        text-align: center;
    }

    #qr-code-image {
        border: 1px solid #ddd;
        padding: 5px;
        background: #fff;
    }

    #qr-confirmation {
        margin-top: 10px;
        text-align: center;
    }

    .checkout-button:disabled {
        background-color: #ccc;
        cursor: not-allowed;
    }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <?php include 'breadcrumb.php'; ?>

    <!-- Thêm breadcrumb -->
    <?php echo generateBreadcrumb([
        ['title' => 'Trang Chủ', 'url' => 'index.php'],
        ['title' => 'Giỏ Hàng', 'url' => 'cart.php'],
        ['title' => 'Thanh Toán', 'url' => '']
    ]); ?>

    <div class="checkout-container">
        <h2 class="checkout-title">Thanh Toán</h2>

        <?php if ($error): ?>
        <p class="error-message"><?php echo $error; ?></p>
        <?php elseif ($success): ?>
        <p class="success-message"><?php echo $success; ?></p>
        <?php endif; ?>

        <?php if (empty($success)): ?>
        <div class="checkout-wrapper">
            <div class="cart-summary">
                <h3 class="section-title">Thông tin giỏ hàng</h3>
                <?php if (!empty($cart_items)): ?>
                <div class="cart-items">
                    <?php foreach ($cart_items as $item): ?>
                    <div class="cart-item <?php echo $item['out_of_stock'] ? 'out-of-stock' : ''; ?>">
                        <div class="cart-item-image">
                            <?php if ($item['link_sach']): ?>
                            <img src="<?php echo htmlspecialchars($item['link_sach']); ?>"
                                alt="<?php echo htmlspecialchars($item['ten_sach']); ?>">
                            <?php else: ?>
                            <div class="no-image">Không có ảnh</div>
                            <?php endif; ?>
                        </div>
                        <div class="cart-item-details">
                            <h4><?php echo htmlspecialchars($item['ten_sach']); ?></h4>
                            <p>Số lượng:
                                <?php if (!$item['out_of_stock']): ?>
                            <form method="POST" action="checkout.php" style="display:inline;">
                                <input type="hidden" name="ma_sach" value="<?php echo $item['ma_sach']; ?>">
                                <input type="number" name="quantity" value="<?php echo $item['so_luong']; ?>" min="1"
                                    max="<?php echo $item['so_luong_ton_kho']; ?>" onchange="this.form.submit()">
                                <input type="hidden" name="update_quantity" value="1">
                            </form>
                            <?php else: ?>
                            <?php echo $item['so_luong']; ?>
                            <?php endif; ?>
                            <?php if ($item['out_of_stock']): ?>
                            <span class="stock-status"> (Còn: <?php echo $item['so_luong_ton_kho']; ?> sản phẩm)</span>
                            <?php endif; ?>
                            </p>
                            <p>Đơn giá: <span><?php echo number_format($item['price_after_discount'], 0); ?>₫</span></p>
                            <p>Thành tiền: <span
                                    class="subtotal"><?php echo number_format($item['subtotal'], 0); ?>₫</span></p>
                            <?php if ($item['out_of_stock']): ?>
                            <form method="POST" action="checkout.php" style="margin-top: 10px;">
                                <input type="hidden" name="ma_sach" value="<?php echo $item['ma_sach']; ?>">
                                <button type="submit" name="remove_item" class="remove-button">Xóa sản phẩm</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="total-price">
                    <span>Tổng cộng:</span>
                    <span class="price"><?php echo number_format($total_price, 0); ?>₫</span>
                </div>
                <?php if ($has_out_of_stock): ?>
                <div class="action-buttons">
                    <a href="cart.php" class="back-to-cart">Quay lại giỏ hàng để chọn mặt hàng khác</a>
                </div>
                <?php endif; ?>
                <?php else: ?>
                <p>Giỏ hàng trống. <a href="cart.php">Quay lại giỏ hàng</a></p>
                <?php endif; ?>
            </div>

            <div class="checkout-form">
                <h3 class="section-title">Thông tin thanh toán</h3>
                <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <div class="form-group">
                        <label for="ten_kh">Họ và tên <span class="required">*</span></label>
                        <input type="text" id="ten_kh" name="ten_kh"
                            value="<?php echo htmlspecialchars($customer['ten_kh'] ?? ''); ?>"
                            placeholder="Nhập họ và tên" required>
                    </div>

                    <div class="form-group">
                        <label>Giới tính <span class="required">*</span></label>
                        <div class="radio-group">
                            <label><input type="radio" name="gioi_tinh" value="1"
                                    <?php echo ($customer['gioi_tinh'] == 1) ? 'checked' : ''; ?>> Nam</label>
                            <label><input type="radio" name="gioi_tinh" value="0"
                                    <?php echo ($customer['gioi_tinh'] == 0) ? 'checked' : ''; ?>> Nữ</label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="dia_chi">Địa chỉ giao hàng <span class="required">*</span></label>
                        <input type="text" id="dia_chi" name="dia_chi"
                            value="<?php echo htmlspecialchars($customer['dia_chi'] ?? ''); ?>"
                            placeholder="Nhập địa chỉ giao hàng" required>
                    </div>

                    <div class="form-group">
                        <label for="dien_thoai">Số điện thoại <span class="required">*</span></label>
                        <input type="tel" id="dien_thoai" name="dien_thoai"
                            value="<?php echo htmlspecialchars($customer['dien_thoai'] ?? ''); ?>"
                            placeholder="Nhập số điện thoại" required>
                    </div>

                    <div class="form-group">
                        <label>Ngày sinh <span class="required">*</span></label>
                        <div class="date-group">
                            <select name="ngay_sinh" required>
                                <option value="">Ngày</option>
                                <?php for ($i = 1; $i <= 31; $i++): ?>
                                <option value="<?php echo $i; ?>"
                                    <?php echo ($customer['ngay_sinh'] == $i) ? 'selected' : ''; ?>><?php echo $i; ?>
                                </option>
                                <?php endfor; ?>
                            </select>
                            <select name="thang_sinh" required>
                                <option value="">Tháng</option>
                                <?php for ($i = 1; $i <= 12; $i++): ?>
                                <option value="<?php echo $i; ?>"
                                    <?php echo ($customer['thang_sinh'] == $i) ? 'selected' : ''; ?>><?php echo $i; ?>
                                </option>
                                <?php endfor; ?>
                            </select>
                            <select name="nam_sinh" required>
                                <option value="">Năm</option>
                                <?php for ($i = date('Y') - 100; $i <= date('Y'); $i++): ?>
                                <option value="<?php echo $i; ?>"
                                    <?php echo ($customer['nam_sinh'] == $i) ? 'selected' : ''; ?>><?php echo $i; ?>
                                </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="cmnd">CMND/CCCD <span class="required">*</span></label>
                        <input type="text" id="cmnd" name="cmnd"
                            value="<?php echo htmlspecialchars($customer['cmnd'] ?? ''); ?>"
                            placeholder="Nhập CMND/CCCD" required>
                    </div>

                    <div class="form-group">
                        <label for="ma_httt">Hình thức thanh toán <span class="required">*</span></label>
                        <select name="ma_httt" id="ma_httt" required>
                            <option value="">Chọn hình thức thanh toán</option>
                            <?php foreach ($payment_methods as $method): ?>
                            <?php
                                    // Cứng mã QR cho "Chuyển khoản ngân hàng" (ma_httt = 2)
                                    $qr_code = ($method['ma_httt'] == 2) ? 'assets/images/qr-code.png' : '';
                                    ?>
                            <option value="<?php echo $method['ma_httt']; ?>"
                                data-qr="<?php echo htmlspecialchars($qr_code); ?>">
                                <?php echo htmlspecialchars($method['ten_httt']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="qr-code-container" style="display: none; margin-top: 10px;">
                            <img id="qr-code-image" src="" alt="Mã QR thanh toán" style="max-width: 200px;">
                            <div id="qr-confirmation">
                                <label>
                                    <input type="checkbox" id="qr-scanned" name="qr_scanned">
                                    Tôi đã quét mã QR và thanh toán thành công
                                </label>
                            </div>
                        </div>
                    </div>

                    <button type="submit" id="checkout-button" class="checkout-button"
                        <?php echo $has_out_of_stock ? 'disabled' : ''; ?>>Xác nhận thanh toán</button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const selectElement = document.getElementById('ma_httt');
        const qrContainer = document.getElementById('qr-code-container');
        const qrImage = document.getElementById('qr-code-image');
        const qrScannedCheckbox = document.getElementById('qr-scanned');
        const checkoutButton = document.getElementById('checkout-button');

        // Ban đầu, nút "Xác nhận thanh toán" có thể hoạt động (trừ khi có hàng hết tồn kho)
        let isBankTransfer = false;

        if (selectElement) {
            selectElement.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const qrCodeUrl = selectedOption.getAttribute('data-qr');
                isBankTransfer = (this.value === '2'); // ma_httt = 2 là "Chuyển khoản ngân hàng"

                if (qrCodeUrl && qrCodeUrl !== '') {
                    qrImage.src = qrCodeUrl;
                    qrContainer.style.display = 'block';
                    // Vô hiệu hóa nút "Xác nhận thanh toán" cho đến khi checkbox được chọn
                    checkoutButton.disabled = true;
                } else {
                    qrContainer.style.display = 'none';
                    // Nếu không phải "Chuyển khoản ngân hàng", bật nút "Xác nhận thanh toán"
                    checkoutButton.disabled = <?php echo $has_out_of_stock ? 'true' : 'false'; ?>;
                }
            });
        }

        if (qrScannedCheckbox) {
            qrScannedCheckbox.addEventListener('change', function() {
                if (isBankTransfer) {
                    // Chỉ bật nút "Xác nhận thanh toán" nếu checkbox được chọn và đang ở chế độ "Chuyển khoản ngân hàng"
                    checkoutButton.disabled = !this.checked;
                }
            });
        }
    });
    </script>

    <?php include 'footer.php'; ?>
</body>

</html>

<?php
$conn->close();
?>