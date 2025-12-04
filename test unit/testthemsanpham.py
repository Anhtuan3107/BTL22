import requests
from bs4 import BeautifulSoup
import openpyxl
from openpyxl.styles import PatternFill
from datetime import datetime

BASE_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/themsach.php"

green_fill = PatternFill(start_color="C6EFCE", end_color="C6EFCE", fill_type="solid")
red_fill = PatternFill(start_color="FFC7CE", end_color="FFC7CE", fill_type="solid")


def get_soup():
    response = requests.get(BASE_URL)
    assert response.status_code == 200, f"Lỗi HTTP {response.status_code}"
    return BeautifulSoup(response.text, "html.parser")


def run_tests():

    print("\n=== CHẠY KIỂM THỬ themsach.php ===\n")

    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "TestCases"

    ws.append([
        "ID TestCase", "Description", "Pre-condition", "Test Steps",
        "Expected", "Post-condition", "Result", "Test Date", "Note"
    ])

    test_cases = [

        ("TC01", "Kiểm tra truy cập trang themsach.php",
         "Server chạy", "Mở URL", "HTTP 200",
         "Trang load OK",
         lambda: get_soup() is not None),

        ("TC02", "Kiểm tra tồn tại form thêm sách",
         "Đã truy cập", "Tìm thẻ form", "Có 1 form",
         "Form hoạt động",
         lambda: get_soup().find("form") is not None),

        ("TC03", "Kiểm tra input Tên Sản Phẩm",
         "Trang load OK", "Tìm input#ten_sach", "Có input",
         "Cho phép nhập tên",
         lambda: get_soup().find("input", {"id": "ten_sach"}) is not None),

        ("TC04", "Kiểm tra input Giá",
         "Trang load OK", "Tìm input#gia", "Có input số",
         "Nhập giá hợp lệ",
         lambda: get_soup().find("input", {"id": "gia"}) is not None),

        ("TC05", "Kiểm tra textarea mô tả ngắn",
         "Trang load OK", "Tìm textarea#mo_ta_ngan", "Có textarea",
         "Nhập mô tả",
         lambda: get_soup().find("textarea", {"id": "mo_ta_ngan"}) is not None),

        ("TC06", "Kiểm tra select Xuất Xứ (ma_tls)",
         "Trang load OK", "Tìm select#ma_tls", "Có select",
         "Có danh sách thể loại",
         lambda: get_soup().find("select", {"id": "ma_tls"}) is not None),

        ("TC07", "Kiểm tra select Nhà xuất bản",
         "Trang load OK", "Tìm select#ma_nxb", "Có select",
         "Có danh sách NXB",
         lambda: get_soup().find("select", {"id": "ma_nxb"}) is not None),

        ("TC08", "Kiểm tra input link_sach",
         "Trang load OK", "Tìm input link ảnh", "Có input URL",
         "Cho phép xem preview",
         lambda: get_soup().find("input", {"id": "link_sach"}) is not None),

        ("TC09", "Kiểm tra nút Thêm Sản Phẩm",
         "Trang load OK", "Tìm button submit", "Có nút",
         "Cho phép thêm sách",
         lambda: get_soup().find("button", string=lambda x: x and "thêm" in x.lower()) is not None),

        ("TC10", "Kiểm tra lỗi PHP",
         "Trang chạy bình thường", "Đọc HTML", "Không lỗi",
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

    file_path = r"C:\Users\Public\testcase_themsach.xlsx"
    wb.save(file_path)

    print("\n✔ Xuất file Excel thành công!")
    print("📁 File lưu tại:", file_path)
    print("\n=== KẾT THÚC KIỂM THỬ ===\n")


if __name__ == "__main__":
    run_tests()
