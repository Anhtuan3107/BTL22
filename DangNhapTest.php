<?php
use PHPUnit\Framework\TestCase;

class DangNhapTest extends TestCase
{
    private $conn;

    protected function setUp(): void
    {
        // Giả lập kết nối database (mock)
        $this->conn = $this->createMock(mysqli::class);
    }

    public function testDangNhapThanhCong()
    {
        // Giả lập dữ liệu đầu vào
        $_POST['username'] = 'admin';
        $_POST['password'] = '123456';
        $_SERVER["REQUEST_METHOD"] = "POST";

        // Tạo mock cho prepare()
        $stmtMock = $this->createMock(mysqli_stmt::class);
        $resultMock = $this->createMock(mysqli_result::class);

        // Giả lập dữ liệu trả về từ DB
        $userData = [
            'tendangnhap' => 'admin',
            'matkhau' => '123456',
            'la_quantri' => 1
        ];

        // Cấu hình mock
        $this->conn->method('prepare')->willReturn($stmtMock);
        $stmtMock->method('bind_param')->willReturn(true);
        $stmtMock->method('execute')->willReturn(true);
        $stmtMock->method('get_result')->willReturn($resultMock);
        $resultMock->method('num_rows')->willReturn(1);
        $resultMock->method('fetch_assoc')->willReturn($userData);

        // Giả lập session
        $_SESSION = [];

        // Include file đăng nhập (nhưng tạm thời tắt header redirect)
        require_once __DIR__ . '/../dangnhap.php';

        // Kiểm tra kết quả
        $this->assertEquals('admin', $_SESSION['username']);
        $this->assertEquals(1, $_SESSION['role']);
    }
}