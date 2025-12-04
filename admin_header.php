<?php
session_start();
include 'config.php';

// Lấy kết nối (nếu cần thiết)
$conn = getConnection();

// Xử lý đăng xuất
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Lấy tên file hiện tại để kiểm tra
$current_page = basename($_SERVER['PHP_SELF']);
?>

<header class="admin-header">
    <div class="admin-header-container">
        <h1 class="admin-title">Lai Xá BookStore-Admin</h1>
        
        <!-- Thanh tìm kiếm - Chỉ hiển thị ở trang quanlysach.php -->
        <?php if ($current_page === 'quanlysach.php'): ?>
        <form class="search-form" action="quanlysach.php" method="GET">
            <div class="search-container">
                <input type="text" name="search" class="search-input" placeholder="Tìm kiếm sách..." 
                       value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                <button type="submit" class="search-btn" aria-label="Tìm kiếm">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </form>
        <?php endif; ?>

        <nav class="admin-nav">
            <ul class="admin-nav-links">
                <li><a href="index.php">Trang Chủ</a></li>
                <li><a href="qltaikhoan.php">Quản Lý Tài Khoản</a></li>
                <li><a href="khuyenmai.php">Khuyến Mãi</a></li>
                <li><a href="baocao.php">Báo Cáo</a></li>
                <li><a href="?logout=true" class="btn-logout">Đăng Xuất</a></li>
            </ul>
        </nav>
        <!-- Nút Hamburger cho mobile -->
        <button class="admin-hamburger" aria-label="Menu">
            <span class="bar"></span>
            <span class="bar"></span>
            <span class="bar"></span>
        </button>
    </div>
</header>

<script>
    const adminHamburger = document.querySelector('.admin-hamburger');
    const adminNavLinks = document.querySelector('.admin-nav-links');

    adminHamburger.addEventListener('click', () => {
        adminHamburger.classList.toggle('active');
        adminNavLinks.classList.toggle('active');
    });

    document.querySelectorAll('.admin-nav-links a').forEach(link => {
        link.addEventListener('click', () => {
            adminHamburger.classList.remove('active');
            adminNavLinks.classList.remove('active');
        });
    });
</script>