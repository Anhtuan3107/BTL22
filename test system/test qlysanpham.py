import requests
from bs4 import BeautifulSoup
import openpyxl
from openpyxl.styles import PatternFill
from datetime import datetime

BASE_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/quanlysach.php"
DELETE_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/delete.php"
EDIT_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/edit.php"
ADD_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/add.php"
SEARCH_URL = BASE_URL

green_fill = PatternFill(start_color="C6EFCE", end_color="C6EFCE", fill_type="solid")
red_fill = PatternFill(start_color="FFC7CE", end_color="FFC7CE", fill_type="solid")

def get_soup(url=BASE_URL):
    r = requests.get(url)
    assert r.status_code == 200, f"Lỗi HTTP {r.status_code}"
    return BeautifulSoup(r.text, "html.parser")

# ----------------- System Test Case -----------------
def run_system_test():
    print("\n=== CHẠY SYSTEM TEST quanlysach.php ===\n")

    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "SystemTests"

    ws.append([
        "ID TestCase", "Description", "Pre-condition", "Test Steps",
        "Expected", "Post-condition", "Result", "Test Date", "Note"
    ])

    system_tests = [

        ("ST01", "Truy cập trang quản lý sách",
         "Server chạy", "Gửi GET request", "HTTP 200",
         "Trang load thành công",
         lambda: get_soup() is not None),

        ("ST02", "Bảng sách hiển thị",
         "Trang load OK", "Tìm <table>", "Có bảng <table>",
         "Bảng hiển thị đầy đủ",
         lambda: get_soup().find("table") is not None),

        ("ST03", "Nút Thêm sách tồn tại",
         "Trang load OK", "Tìm nút Thêm", "Có link/nút Thêm",
         "Người dùng có thể thêm sách",
         lambda: get_soup().find("a", string=lambda x: x and "thêm" in x.lower()) is not None),

        ("ST04", "Nút Edit tồn tại trên mỗi dòng",
         "Có danh sách sách", "Tìm link Edit", "Có link edit",
         "Người dùng có thể chỉnh sửa sách",
         lambda: len(get_soup().find_all("a", href=lambda x: x and "edit" in x.lower())) > 0),

        ("ST05", "Nút Delete tồn tại trên mỗi dòng",
         "Có danh sách sách", "Tìm link Delete", "Có link delete",
         "Người dùng có thể xóa sách",
         lambda: len(get_soup().find_all("a", href=lambda x: x and "delete" in x.lower())) > 0),

        ("ST06", "Bảng có dữ liệu",
         "Có bảng", "Đếm số <tr>", "Số dòng > 1",
         "Danh sách sách được hiển thị",
         lambda: len(get_soup().find_all("tr")) > 1),

        ("ST07", "Tiêu đề cột Tên Sách tồn tại",
         "Có bảng", "Tìm <th> chứa 'Tên'", "Có <th> Tên Sách",
         "Cột tên sách hiển thị đúng",
         lambda: get_soup().find("th", string=lambda x: x and "tên" in x.lower()) is not None),

        ("ST08", "Ô tìm kiếm hoạt động",
         "Trang load OK", "Tìm <input type=text>", "Có input tìm kiếm",
         "Người dùng có thể tìm kiếm sách",
         lambda: get_soup().find("input", {"type": "text"}) is not None),

        ("ST09", "Liên kết quay về trang index",
         "Trang load OK", "Tìm <a href=index>", "Có liên kết index",
         "Người dùng có thể quay về trang chính",
         lambda: get_soup().find("a", href=lambda x: x and "index" in x.lower()) is not None),

        ("ST10", "Trang không báo lỗi PHP",
         "Server chạy bình thường", "Đọc HTML source", "Không có warning/fatal/notice",
         "Trang an toàn",
         lambda: all(err not in get_soup().text.lower() for err in ["warning", "fatal", "notice"])),
    ]

    row = 2
    for tc_id, desc, pre, steps, expected, post, func in system_tests:
        try:
            passed = func()
            result = "Passed" if passed else "Failed"
        except Exception as e:
            result = "Failed"
            expected += f" (Error: {e})"

        print(f"{tc_id} - {desc}: {result}")

        ws.append([
            tc_id, desc, pre, steps, expected, post,
            result, datetime.now().strftime("%d/%m/%Y"), ""
        ])

        ws[f"G{row}"].fill = green_fill if result == "Passed" else red_fill
        row += 1

    file_path = r"C:\Users\Public\system_test_qlysanpham.xlsx"
    wb.save(file_path)

    print("\n✔ Xuất file Excel thành công!")
    print("📁 File lưu tại:", file_path)
    print("\n=== HOÀN TẤT SYSTEM TEST ===\n")


if __name__ == "__main__":
    run_system_test()
