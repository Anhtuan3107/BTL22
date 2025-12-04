import requests
from bs4 import BeautifulSoup
import openpyxl
from openpyxl.styles import PatternFill
from datetime import datetime

BASE_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/login.php"

green_fill = PatternFill(start_color="C6EFCE", end_color="C6EFCE", fill_type="solid")
red_fill = PatternFill(start_color="FFC7CE", end_color="FFC7CE", fill_type="solid")


def get_soup():
    response = requests.get(BASE_URL)
    assert response.status_code == 200, f"Lỗi HTTP {response.status_code}"
    return BeautifulSoup(response.text, "html.parser")


def run_tests():

    print("\n=== CHẠY KIỂM THỬ login.php ===\n")

    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "TestCases"

    ws.append([
        "ID TestCase", "Description", "Pre-condition", "Test Steps",
        "Expected", "Post-condition", "Result", "Test Date", "Note"
    ])

    test_cases = [

        ("TC01", "Kiểm tra truy cập trang đăng nhập",
         "Server chạy", "Mở URL", "HTTP 200",
         "Trang load OK",
         lambda: get_soup() is not None),

        ("TC02", "Kiểm tra tiêu đề Đăng Nhập",
         "Trang đã load", "Tìm <h1>", "Có chữ Đăng Nhập",
         "UI đúng",
         lambda: get_soup().find("h1", string=lambda x: x and "đăng nhập" in x.lower()) is not None),

        ("TC03", "Kiểm tra input username tồn tại",
         "Trang load", "Tìm #username", "Có ô nhập",
         "User nhập được",
         lambda: get_soup().find("input", {"id": "username"}) is not None),

        ("TC04", "Kiểm tra input password tồn tại",
         "Trang load", "Tìm #password", "Có ô nhập",
         "User nhập được",
         lambda: get_soup().find("input", {"id": "password"}) is not None),

        ("TC05", "Kiểm tra nút đăng nhập tồn tại",
         "Trang load", "Tìm button", "Có nút",
         "Cho phép submit form",
         lambda: get_soup().find("button", string=lambda x: x and "đăng nhập" in x.lower()) is not None),

        ("TC06", "Kiểm tra link chuyển sang đăng ký",
         "Trang load", "Tìm thẻ <a>", "Có link 'Đăng ký'",
         "Hỗ trợ điều hướng",
         lambda: get_soup().find("a", href=lambda x: x and "dangky" in x.lower()) is not None),

        ("TC07", "Kiểm tra tồn tại form POST",
         "Trang load", "Tìm thẻ form", "Có form method POST",
         "Gửi dữ liệu được",
         lambda: get_soup().find("form", {"method": "POST"}) is not None),

        ("TC08", "Kiểm tra không có lỗi PHP",
         "Trang chạy", "Đọc nội dung", "Không Warning/Fatal",
         "Trang ổn định",
         lambda: all(err not in get_soup().text.lower() for err in ["warning", "fatal", "notice"])),

        ("TC09", "Kiểm tra class login-card tồn tại",
         "Trang load", "Tìm div.login-card", "Có khung giao diện",
         "UI đúng chuẩn",
         lambda: get_soup().find("div", {"class": "login-card"}) is not None),

        ("TC10", "Kiểm tra JS login được tải",
         "Trang load", "Tìm script dangnhap.js", "Có file JS",
         "Đảm bảo validate phía client",
         lambda: get_soup().find("script", {"src": lambda x: x and "dangnhap.js" in x}) is not None),

    ]

    row = 2
    for tc_id, desc, pre, steps, expected, post, func in test_cases:
        try:
            passed = func()
            result = "Passed" if passed else "Failed"
        except Exception:
            result = "Failed"

        print(f"{tc_id} - {desc}: {result}")

        ws.append([
            tc_id, desc, pre, steps, expected, post,
            result, datetime.now().strftime("%d/%m/%Y"), ""
        ])

        ws[f"G{row}"].fill = green_fill if result == "Passed" else red_fill
        row += 1

    file_path = r"C:\Users\Public\testcase_dangnhap.xlsx"
    wb.save(file_path)

    print("\n✔ Xuất file Excel thành công!")
    print("📁 File lưu tại:", file_path)
    print("\n=== KẾT THÚC KIỂM THỬ ===\n")


if __name__ == "__main__":
    run_tests()
