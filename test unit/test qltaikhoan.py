import requests
from bs4 import BeautifulSoup
import openpyxl
from openpyxl.styles import PatternFill
from datetime import datetime

BASE_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/qltaikhoan.php"

green_fill = PatternFill(start_color="C6EFCE", end_color="C6EFCE", fill_type="solid")
red_fill = PatternFill(start_color="FFC7CE", end_color="FFC7CE", fill_type="solid")


def get_soup():
    response = requests.get(BASE_URL)
    assert response.status_code == 200, f"Lỗi HTTP {response.status_code}"
    return BeautifulSoup(response.text, "html.parser")


def run_tests():

    print("\n=== CHẠY KIỂM THỬ qltaikhoan.php ===\n")

    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "TestCases"

    ws.append([
        "ID TestCase", "Description", "Pre-condition", "Test Steps",
        "Expected", "Post-condition", "Result", "Test Date", "Note"
    ])

    test_cases = [
        ("TC01", "Kiểm tra truy cập trang qltaikhoan.php",
         "Server chạy", "Mở URL", "HTTP 200",
         "Trang load thành công",
         lambda: get_soup() is not None),

        ("TC02", "Kiểm tra thẻ <table>",
         "Đã truy cập", "Tìm table", "Có bảng",
         "Bảng tài khoản hiển thị",
         lambda: get_soup().find('table') is not None),

        ("TC03", "Kiểm tra ô tìm kiếm",
         "Trang chạy OK", "Tìm input#search", "Có ô tìm",
         "Cho phép tìm kiếm",
         lambda: get_soup().find("input", {"id": "search"}) is not None),

        ("TC04", "Kiểm tra tiêu đề Tên Đăng Nhập",
         "Có bảng", "Tìm thẻ th", "Có tiêu đề",
         "Cấu trúc đúng",
         lambda: get_soup().find("th", string=lambda x: x and "tên" in x.lower()) is not None),

        ("TC05", "Kiểm tra có hiển thị email",
         "Có dữ liệu", "Tìm email", "Có cột email",
         "Hiển thị đúng",
         lambda: get_soup().find("th", string=lambda x: x and "email" in x.lower()) is not None),

        ("TC06", "Kiểm tra cột quyền",
         "Có bảng", "Tìm cột", "Có cột quyền",
         "User/Admin hiển thị đúng",
         lambda: get_soup().find("th", string=lambda x: x and "quyền" in x.lower()) is not None),

        ("TC07", "Kiểm tra có dropdown chọn quyền",
         "Có danh sách", "Tìm thẻ select", "Có select",
         "Cho phép đổi quyền",
         lambda: get_soup().find("select") is not None),

        ("TC08", "Kiểm tra nút cập nhật",
         "Có form", "Tìm button", "Có nút cập nhật",
         "Cho phép cập nhật quyền",
         lambda: get_soup().find("button", string=lambda x: x and "cập nhật" in x.lower()) is not None),

        ("TC09", "Kiểm tra bảng có dòng dữ liệu",
         "Có bảng", "Đếm tr", ">1 dòng",
         "Có tài khoản hiển thị",
         lambda: len(get_soup().find_all("tr")) > 1),

        ("TC10", "Kiểm tra lỗi PHP",
         "Trang chạy bình thường", "Đọc nội dung", "Không lỗi",
         "Trang ổn định",
         lambda: all(err not in get_soup().text.lower() for err in ["warning", "fatal", "notice"]))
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

    file_path = r"C:\Users\Public\testcase_qltaikhoan.xlsx"
    wb.save(file_path)

    print("\n✔ Xuất file Excel thành công!")
    print("📁 File lưu tại:", file_path)
    print("\n=== KẾT THÚC KIỂM THỬ ===\n")


if __name__ == "__main__":
    run_tests()
