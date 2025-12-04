<?php
$page_title = "Quản Lý Sản Phẩm";
include 'admin_header.php';

// Số lượng sách trên mỗi trang
$items_per_page = 5;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $items_per_page;

// Xử lý xóa sách
if (isset($_GET['delete'])) {
    $ma_sach = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM sach WHERE ma_sach = ?");
    $stmt->bind_param("i", $ma_sach);
    $stmt->execute();
    $stmt->close();
    header("Location: quanlysach.php?message=Xóa sản phẩm thành công&page=$page");
    exit();
}

// Xử lý tìm kiếm
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Xây dựng truy vấn SQL
$sql = "SELECT s.ma_sach, s.ten_sach, s.gia, s.so_luong, s.link_sach, 
               COALESCE(tls.ten_tls, 'Không xác định') AS ten_tls, 
               COALESCE(nxb.ten_nxb, 'Không xác định') AS ten_nxb, 
               COALESCE(km.ten_km, 'Không có KM') AS ten_km, 
               COALESCE(km.noi_dung, 'Không có khuyến mãi') AS noi_dung
        FROM sach s 
        LEFT JOIN the_loai_sach tls ON s.ma_tls = tls.ma_tls 
        LEFT JOIN nha_xuat_ban nxb ON s.ma_nxb = nxb.ma_nxb 
        LEFT JOIN chi_tiet_khuyen_mai ctkm ON s.ma_sach = ctkm.ma_sach
        LEFT JOIN khuyen_mai km ON ctkm.ma_km = km.ma_km";

if (!empty($search)) {
    $search = $conn->real_escape_string($search);
    $sql .= " WHERE s.ten_sach LIKE '%$search%' OR s.ma_sach LIKE '%$search%'";
}

$sql_count = "SELECT COUNT(*) as total FROM sach s";
if (!empty($search)) {
    $sql_count .= " WHERE s.ten_sach LIKE '%$search%' OR s.ma_sach LIKE '%$search%'";
}
$result_count = $conn->query($sql_count);
$total_items = $result_count->fetch_assoc()['total'];
$total_pages = ceil($total_items / $items_per_page);

$sql .= " LIMIT $offset, $items_per_page";
$result = $conn->query($sql);

$books = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $books[] = $row;
    }
}

$message = isset($_GET['message']) ? $_GET['message'] : '';
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - <?php echo htmlspecialchars($page_title); ?></title>
    <link rel="stylesheet" href="assets/styles/qlsach.css">
    <link rel="stylesheet" href="assets/styles/tieudead.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body>
    <div class="container">
        <?php if ($message) { ?>
        <p class="message"><?php echo htmlspecialchars($message); ?></p>
        <script>
        setTimeout(() => {
            document.querySelector('.message').style.display = 'none';
            window.history.replaceState(null, null, window.location.pathname);
        }, 3000);
        </script>
        <?php } ?>

        <!-- Nút Thêm Sách Mới -->
        <a href="themsach.php" class="btn-add"><i class="fas fa-plus"></i> Thêm Sản Phẩm Mới</a>

        <table>
            <thead>
                <tr>
                    <th>Mã Sản phẩm</th>
                    <th>Tên Sản phẩm</th>
                    <th>Ảnh</th>
                    <th>Giá</th>
                    <th>Số Lượng</th>
                    <th>Thể Loại</th>
                    <th>Xuất Sứ</th>
                    <th>Khuyến Mãi</th>
                    <th>Thao Tác</th> <!-- Thêm lại cột Thao Tác -->
                </tr>
            </thead>
            <tbody>
                <?php if (empty($books)) { ?>
                <tr>
                    <td colspan="9">Chưa có </td>
                </tr>
                <?php } else { ?>
                <?php foreach ($books as $book) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($book['ma_sach']); ?></td>
                    <td>
                        <a href="suasach.php?id=<?php echo $book['ma_sach']; ?>" class="book-title-link">
                            <?php echo htmlspecialchars($book['ten_sach']); ?>
                        </a>
                    </td>
                    <td>
                        <?php if ($book['link_sach']) { ?>
                        <img src="<?php echo htmlspecialchars($book['link_sach']); ?>" alt="Ảnh 
                            class="book-image">
                        <?php } else { ?>
                        Không có ảnh
                        <?php } ?>
                    </td>
                    <td><?php echo number_format($book['gia'], 2); ?></td>
                    <td><?php echo htmlspecialchars($book['so_luong']); ?></td>
                    <td><?php echo htmlspecialchars($book['ten_tls']); ?></td>
                    <td><?php echo htmlspecialchars($book['ten_nxb']); ?></td>
                    <td><?php echo htmlspecialchars($book['ten_km'] . " - " . $book['noi_dung']); ?></td>
                    <td class="action-buttons">
                        <a href="quanlysach.php?delete=<?php echo $book['ma_sach']; ?>" class="btn-delete"
                            onclick="return confirmDelete(<?php echo $book['ma_sach']; ?>);"><i
                                class="fas fa-trash"></i> Xóa</a>
                    </td>
                </tr>
                <?php } ?>
                <?php } ?>
            </tbody>
        </table>

        <!-- Phân trang -->
        <?php if ($total_pages > 1) { ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
            <a href="quanlysach.php?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . htmlspecialchars($search) : ''; ?>"
                class="pagination-link <?php echo $i === $page ? 'active' : ''; ?>">
                <?php echo $i; ?>
            </a>
            <?php } ?>
        </div>
        <?php } ?>
    </div>

    <script>
    function confirmDelete(maSach) {
        return confirm('Bạn có chắc chắn muốn xóa sản phẩm có mã ' + maSach + '?');
    }
    </script>
</body>

</html>