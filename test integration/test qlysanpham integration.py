import requests
from bs4 import BeautifulSoup
import openpyxl
from openpyxl.styles import PatternFill
from datetime import datetime

BASE_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/quanlysach.php"
DELETE_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/delete.php"
EDIT_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/edit.php"
SEARCH_URL = BASE_URL

green_fill = PatternFill(start_color="C6EFCE", end_color="C6EFCE", fill_type="solid")
red_fill = PatternFill(start_color="FFC7CE", end_color="FFC7CE", fill_type="solid")


def get_soup(url=BASE_URL):
    r = requests.get(url)
    assert r.status_code == 200, f"Lỗi HTTP {r.status_code}"
    return BeautifulSoup(r.text, "html.parser")


def run_tests():

    print("\n=== CHẠY INTEGRATION TEST quanlysach.php ===\n")

    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "IntegrationTests"

    ws.append([
        "ID TestCase", "Description", "Pre-condition", "Test Steps",
        "Expected", "Post-condition", "Result", "Test Date", "Note"
    ])

    test_cases = [

        ("IT01", "Kiểm tra truy cập trang quanlysach.php",
         "Server chạy", "Gửi GET", "HTTP 200",
         "Trang load thành công",
         lambda: get_soup() is not None),

        ("IT02", "Kiểm tra bảng có tồn tại",
         "Trang load OK", "Tìm <table>", "Có thẻ <table>",
         "Bảng tồn tại",
         lambda: get_soup().find("table") is not None),

        ("IT03", "Kiểm tra nút Thêm tồn tại",
         "Trang load OK", "Tìm nút Thêm", "Có text 'Thêm'",
         "Có thể điều hướng thêm sản phẩm",
         lambda: get_soup().find("a", string=lambda x: x and "thêm" in x.lower()) is not None),

        ("IT04", "Kiểm tra nút Edit tồn tại",
         "Có danh sách", "Tìm link edit", "Có link edit",
         "Có thể chỉnh sửa",
         lambda: len(get_soup().find_all("a", href=lambda x: x and "edit" in x.lower())) > 0),

        ("IT05", "Kiểm tra nút Delete tồn tại",
         "Có danh sách", "Tìm link delete", "Có link delete",
         "Có thể xóa",
         lambda: len(get_soup().find_all("a", href=lambda x: x and "delete" in x.lower())) > 0),

        ("IT06", "Kiểm tra bảng có dữ liệu",
         "Có bảng", "Đếm số <tr>", "Số dòng > 1",
         "Có dữ liệu hiển thị",
         lambda: len(get_soup().find_all("tr")) > 1),

        ("IT07", "Kiểm tra có tiêu đề cột Tên Sách",
         "Có bảng", "Tìm text 'Tên'", "Có thẻ <th>",
         "Cấu trúc đúng",
         lambda: get_soup().find("th", string=lambda x: x and "tên" in x.lower()) is not None),

        ("IT08", "Kiểm tra ô tìm kiếm hoạt động",
         "Trang load OK", "Tìm <input type=text>", "Có input",
         "Có thể tìm kiếm",
         lambda: get_soup().find("input", {"type": "text"}) is not None),

        ("IT09", "Kiểm tra nút quay về (index)",
         "Trang load OK", "Tìm href index", "Có liên kết",
         "Có thể điều hướng",
         lambda: get_soup().find("a", href=lambda x: x and "index" in x.lower()) is not None),

        ("IT10", "Kiểm tra trang không có lỗi PHP",
         "Trang chạy bình thường", "Đọc source HTML", "Không có warning/fatal",
         "Trang an toàn",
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

    file_path = r"C:\Users\Public\integration_test_qlsanpham.xlsx"
    wb.save(file_path)

    print("\n✔ Xuất file Excel thành công!")
    print("📁 File lưu tại:", file_path)
    print("\n=== HOÀN TẤT INTEGRATION TEST ===\n")


if __name__ == "__main__":
    run_tests()
