<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');
$conn = getConnection();
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Kết nối cơ sở dữ liệu thất bại']);
    exit();
}

function checkStock($conn, $ma_sach) {
    $stmt = $conn->prepare("SELECT so_luong FROM sach WHERE ma_sach = ?");
    $stmt->bind_param("i", $ma_sach);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $result ? $result['so_luong'] : 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ma_sach']) && isset($_POST['quantity'])) {
    $ma_sach = (int)$_POST['ma_sach'];
    $quantity = (int)$_POST['quantity'];
    $stock = checkStock($conn, $ma_sach);

    if ($quantity <= 0) {
        if (isset($_SESSION['cart'][$ma_sach])) {
            unset($_SESSION['cart'][$ma_sach]);
        }
    } elseif ($quantity <= $stock) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        $_SESSION['cart'][$ma_sach] = $quantity;
    } else {
        echo json_encode(['success' => false, 'error' => "Số lượng vượt quá tồn kho. Tồn kho hiện tại: $stock"]);
        $conn->close();
        exit();
    }

    $cartCount = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
    if (empty($_SESSION['cart'])) {
        unset($_SESSION['cart']);
    }

    echo json_encode(['success' => true, 'cartCount' => $cartCount]);
} else {
    echo json_encode(['success' => false, 'error' => 'Yêu cầu không hợp lệ']);
}
$conn->close();
?>