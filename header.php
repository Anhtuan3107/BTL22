<?php
// Bật hiển thị lỗi PHP
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include file config.php
require_once 'config.php'; // Đảm bảo chỉ include một lần với require_once
$conn = getConnection(); // Lấy kết nối từ hàm getConnection
?>

<header class="header">
    <div class="header-container">
        <!-- Logo -->
        <div class="logo">
            <a href="index.php" class="logo-link">
                Lai Xá GYM
            </a>
        </div>

        <!-- Thanh tìm kiếm -->
        <form class="search-form" action="search.php" method="GET">
            <div class="search-container">
                <input type="text" name="query" class="search-input" placeholder="Tìm kiếm sản phẩm..." required>
                <button type="submit" class="search-btn" aria-label="Tìm kiếm">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </form>

        <!-- Navigation -->
        <nav class="nav-menu">
            <ul class="nav-list">
                <li><a href="index.php">Trang Chủ</a></li>
                <!-- Phần danh mục dropdown -->
                <li class="dropdown">
                    <a href="#" class="dropdown-toggle">Danh Mục</a>
                    <ul class="dropdown-menu">
                        <?php
                        try {
                            // Truy vấn lấy danh sách danh mục từ bảng danhmuc_sach
                            $sql = "SELECT ma_dms, ten_dms FROM danhmuc_sach ORDER BY ten_dms ASC";
                            $result = mysqli_query($conn, $sql);

                            if ($result === false) {
                                throw new Exception("Lỗi truy vấn: " . mysqli_error($conn));
                            }

                            if (mysqli_num_rows($result) > 0) {
                                while ($row = mysqli_fetch_assoc($result)) {
                                    $ma_dms = htmlspecialchars($row['ma_dms']);
                                    $ten_dms = htmlspecialchars($row['ten_dms']);
                                    echo "<li><a href='category.php?ma_dms=$ma_dms'>$ten_dms</a></li>";
                                }
                            } else {
                                echo "<li><a href='#'>Không có danh mục</a></li>";
                            }
                        } catch (Exception $e) {
                            // Hiển thị lỗi trong hộp thoại JavaScript
                            echo "<script>alert('Đã xảy ra lỗi: " . addslashes($e->getMessage()) . "');</script>";
                            echo "<li><a href='#'>Lỗi tải danh mục</a></li>";
                        }
                        ?>
                    </ul>
                </li>
                <?php if (isset($_SESSION['username'])): ?>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 1): ?>
                <li><a href="quanlysach.php">Quản Trị</a></li>
                <?php endif; ?>
                <li><a href="logout.php">Đăng Xuất (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a></li>
                <li>
                    <a href="cart.php" class="cart-link" id="cart-link">
                        <span class="cart-icon">🛒</span>
                        <span class="cart-text">Giỏ hàng</span>
                        <?php
                            $cartCount = 0;
                            if (isset($_SESSION['cart'])) {
                                $cartCount = array_sum($_SESSION['cart']);
                            }
                            if ($cartCount > 0) {
                                echo "<span class='cart-count' id='cart-count'>$cartCount</span>";
                            }
                            ?>
                    </a>
                </li>
                <?php else: ?>
                <li><a href="login.php">Đăng Nhập</a></li>
                <li><a href="dangky.php">Đăng Ký</a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <!-- Hamburger menu cho mobile -->
        <button class="hamburger" aria-label="Menu">
            <span class="bar"></span>
            <span class="bar"></span>
            <span class="bar"></span>
        </button>
    </div>
</header>

<!-- Script xử lý hamburger menu và dropdown -->
<script>
// Xử lý hamburger menu
const hamburger = document.querySelector('.hamburger');
const navMenu = document.querySelector('.nav-list');

hamburger.addEventListener('click', () => {
    hamburger.classList.toggle('active');
    navMenu.classList.toggle('active');
});

// Đóng menu khi nhấp vào liên kết trên mobile
document.querySelectorAll('.nav-list a').forEach(link => {
    link.addEventListener('click', () => {
        hamburger.classList.remove('active');
        navMenu.classList.remove('active');
    });
});

// Xử lý dropdown menu
const dropdownToggle = document.querySelector('.dropdown-toggle');
const dropdownMenu = document.querySelector('.dropdown-menu');

dropdownToggle.addEventListener('click', (e) => {
    e.preventDefault();
    dropdownMenu.classList.toggle('active');
});

// Đóng dropdown khi nhấp ra ngoài
document.addEventListener('click', (e) => {
    if (!dropdownToggle.contains(e.target) && !dropdownMenu.contains(e.target)) {
        dropdownMenu.classList.remove('active');
    }
});

// Đóng dropdown khi nhấp vào một mục trong danh sách
document.querySelectorAll('.dropdown-menu a').forEach(item => {
    item.addEventListener('click', () => {
        dropdownMenu.classList.remove('active');
    });
});
</script>