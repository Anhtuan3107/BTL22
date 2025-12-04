import requests
from bs4 import BeautifulSoup
import openpyxl
from openpyxl.styles import PatternFill
from datetime import datetime   # Đã sửa đúng

BASE_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/quanlysach.php"

green_fill = PatternFill(start_color="C6EFCE", end_color="C6EFCE", fill_type="solid")
red_fill = PatternFill(start_color="FFC7CE", end_color="FFC7CE", fill_type="solid")

def get_soup():
    response = requests.get(BASE_URL)
    assert response.status_code == 200, f"Lỗi HTTP {response.status_code}"
    return BeautifulSoup(response.text, "html.parser")


def run_tests():

    print("\n=== CHẠY KIỂM THỬ quanlysach.php ===\n")

    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "TestCases"

    ws.append([
        "ID TestCase", "Description", "Pre-condition", "Test Steps",
        "Expected", "Post-condition", "Result", "Test Date", "Note"
    ])

    test_cases = [
       ("TC01", "Kiểm tra truy cập trang quanlysach.php",
 "Server chạy", "Mở URL", "HTTP 200",
 "Trang load thành công",
 lambda: get_soup() is not None),

("TC02", "Kiểm tra thẻ <table>",
 "Đã truy cập", "Tìm thẻ table", "Có bảng",
 "Bảng hiển thị đầy đủ",
 lambda: get_soup().find('table') is not None),

("TC03", "Kiểm tra nút Thêm",
 "Trang truy cập OK", "Tìm chữ 'Thêm'", "Có nút Thêm",
 "Có thể thêm sản phẩm",
 lambda: get_soup().find('a', string=lambda x: x and "thêm" in x.lower()) is not None),

("TC04", "Kiểm tra nút sửa",
 "Có danh sách", "Tìm 'edit'", "Có nút sửa",
 "Có thể sửa dữ liệu",
 lambda: len(get_soup().find_all('a', href=lambda x: x and "edit" in x.lower())) > 0),

("TC05", "Kiểm tra nút xóa",
 "Có danh sách", "Tìm 'delete'", "Có nút xóa",
 "Có thể xóa dữ liệu",
 lambda: len(get_soup().find_all('a', href=lambda x: x and "delete" in x.lower())) > 0),

("TC06", "Kiểm tra bảng có dòng",
 "Có bảng", "Đếm <tr>", "> 1 dòng",
 "Có dữ liệu",
 lambda: len(get_soup().find_all('tr')) > 1),

("TC07", "Kiểm tra tiêu đề Tên sản phẩm",
 "Có bảng", "Tìm 'Tên'", "Có tiêu đề",
 "Cấu trúc đúng",
 lambda: get_soup().find("th", string=lambda x: x and "tên" in x.lower()) is not None),

("TC08", "Kiểm tra ô tìm kiếm",
 "Có form", "Tìm input text", "Có input",
 "Có thể tìm kiếm",
 lambda: get_soup().find("input", {"type": "text"}) is not None),

("TC09", "Kiểm tra link quay về",
 "Có menu", "Tìm 'index'", "Có link",
 "Có thể điều hướng",
 lambda: get_soup().find("a", href=lambda x: x and "index" in x.lower()) is not None),

("TC10", "Kiểm tra lỗi PHP",
 "Trang chạy bình thường", "Đọc nội dung", "Không có lỗi PHP",
 "Trang ổn định",
 lambda: all(err not in get_soup().text.lower() for err in ["warning", "fatal", "notice"]))

    ]

    row = 2
    for tc_id, desc, pre, steps, expected, post, func in test_cases:
        try:
            passed = func()
            result = "Passed" if passed else "Failed"
        except Exception as e:
            result = "Failed"

        # IN RA TERMINAL
        print(f"{tc_id} - {desc}: {result}")

        # Ghi vào Excel
        ws.append([
            tc_id, desc, pre, steps, expected, post,
            result, datetime.now().strftime("%d/%m/%Y"), ""
        ])

        ws[f"G{row}"].fill = green_fill if result == "Passed" else red_fill
        row += 1

    file_path = r"C:\Users\Public\testcase_qlysach.xlsx"
    wb.save(file_path)

    print("\n✔ Xuất file Excel thành công!")
    print("📁 File lưu tại:", file_path)
    print("\n=== KẾT THÚC KIỂM THỬ ===\n")


if __name__ == "__main__":
    run_tests()
