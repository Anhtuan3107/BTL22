import requests
from bs4 import BeautifulSoup
import openpyxl
from openpyxl.styles import PatternFill
from datetime import datetime

BASE_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/dangky.php"

green_fill = PatternFill(start_color="C6EFCE", end_color="C6EFCE", fill_type="solid")
red_fill = PatternFill(start_color="FFC7CE", end_color="FFC7CE", fill_type="solid")


def get_soup():
    response = requests.get(BASE_URL)
    assert response.status_code == 200, f"Lỗi HTTP {response.status_code}"
    return BeautifulSoup(response.text, "html.parser")


def run_tests():

    print("\n=== CHẠY KIỂM THỬ dangky.php ===\n")

    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "TestCases"

    ws.append([
        "ID TestCase", "Description", "Pre-condition", "Test Steps",
        "Expected", "Post-condition", "Result", "Test Date", "Note"
    ])

    test_cases = [

        ("TC01", "Kiểm tra truy cập trang đăng ký",
         "Server chạy", "Mở URL", "HTTP 200",
         "Trang load thành công",
         lambda: get_soup() is not None),

        ("TC02", "Kiểm tra tiêu đề Đăng Ký Tài Khoản",
         "Trang đã load", "Tìm <h1>", "Hiển thị tiêu đề",
         "UI hiển thị đúng",
         lambda: get_soup().find("h1", string=lambda x: x and "đăng ký" in x.lower()) is not None),

        ("TC03", "Kiểm tra tồn tại ô nhập username",
         "Có form", "Tìm input#username", "Có ô nhập",
         "Người dùng nhập được",
         lambda: get_soup().find("input", {"id": "username"}) is not None),

        ("TC04", "Kiểm tra tồn tại ô nhập password",
         "Có form", "Tìm input#password", "Có ô nhập",
         "Người dùng nhập được",
         lambda: get_soup().find("input", {"id": "password"}) is not None),

        ("TC05", "Kiểm tra tồn tại ô nhập email",
         "Có form", "Tìm input#email", "Có ô email",
         "Người dùng nhập được",
         lambda: get_soup().find("input", {"id": "email"}) is not None),

        ("TC06", "Kiểm tra nút Đăng Ký tồn tại",
         "Có form", "Tìm button submit", "Có nút",
         "Cho phép gửi form",
         lambda: get_soup().find("button", string=lambda x: x and "đăng ký" in x.lower()) is not None),

        ("TC07", "Kiểm tra link chuyển sang login",
         "Có form", "Tìm link login", "Có link",
         "Cho phép điều hướng",
         lambda: get_soup().find("a", href=lambda x: x and "login" in x.lower()) is not None),

        ("TC08", "Kiểm tra không có lỗi PHP",
         "Trang chạy", "Đọc HTML", "Không lỗi",
         "Trang ổn định",
         lambda: all(err not in get_soup().text.lower() for err in ["warning", "fatal", "notice"])),

        ("TC09", "Kiểm tra tồn tại form POST",
         "Trang load", "Tìm thẻ form", "Có form",
         "Có thể gửi dữ liệu",
         lambda: get_soup().find("form", {"method": "POST"}) is not None),

        ("TC10", "Kiểm tra modal thông báo tồn tại",
         "Trang load", "Tìm #modal", "Có modal",
         "Dùng cho AJAX",
         lambda: get_soup().find("div", {"id": "modal"}) is not None),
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

    file_path = r"C:\Users\Public\testcase_dangky.xlsx"
    wb.save(file_path)

    print("\n✔ Xuất file Excel thành công!")
    print("📁 File lưu tại:", file_path)
    print("\n=== KẾT THÚC KIỂM THỬ ===\n")


if __name__ == "__main__":
    run_tests()
