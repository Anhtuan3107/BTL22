<?php
include 'config.php';
include_once 'admin_header.php';
$conn = getConnection();

// Cập nhật quyền tài khoản
if (isset($_POST['update_role'])) {
    $user_tendangnhap = $_POST['user_tendangnhap'];
    $new_role = $_POST['la_quantri'];
    
    $sql_update = "UPDATE khach_hang SET la_quantri = ? WHERE tendangnhap = ?";
    $stmt = $conn->prepare($sql_update);
    $stmt->bind_param("is", $new_role, $user_tendangnhap);
    $stmt->execute();
}

// Lấy danh sách tài khoản
$sql = "SELECT tendangnhap, email, la_quantri FROM khach_hang";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Tài Khoản</title>
    <link rel="stylesheet" href="assets/styles/qltaikhoan.css">
    <link rel="stylesheet" href="assets/styles/tieudead.css">
    <script src="assets/js/qltaikhoan.js" defer></script>
</head>

<body>
    <div class="container">
        <h2>Quản Lý Tài Khoản</h2>
        <input type="text" id="search" placeholder="Tìm kiếm tài khoản...">
        <table>
            <thead>
                <tr>
                    <th>Tên Đăng Nhập</th>
                    <th>Email</th>
                    <th>Quyền</th>
                    <th>Hành Động</th>
                </tr>
            </thead>
            <tbody id="userTable">
                <?php while ($row = $result->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo $row['tendangnhap']; ?></td>
                    <td><?php echo $row['email']; ?></td>
                    <td><?php echo $row['la_quantri'] ? "Admin" : "User"; ?></td>
                    <td>
                        <form method="POST">
                            <input type="hidden" name="user_tendangnhap" value="<?php echo $row['tendangnhap']; ?>">
                            <select name="la_quantri">
                                <option value="0" <?php if ($row['la_quantri'] == 0) echo "selected"; ?>>User</option>
                                <option value="1" <?php if ($row['la_quantri'] == 1) echo "selected"; ?>>Admin</option>
                            </select>
                            <button type="submit" name="update_role">Cập Nhật</button>
                        </form>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</body>

</html>