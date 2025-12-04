import requests
from bs4 import BeautifulSoup
import openpyxl
from openpyxl.styles import PatternFill
from datetime import datetime

BASE_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/themsach.php"
LIST_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/danhsach.php"

green_fill = PatternFill(start_color="C6EFCE", end_color="C6EFCE", fill_type="solid")
red_fill = PatternFill(start_color="FFC7CE", end_color="FFC7CE", fill_type="solid")


def get_html(url):
    r = requests.get(url)
    return r.text if r.status_code == 200 else None


def post_data(data):
    r = requests.post(BASE_URL, data=data)
    return r.text if r.status_code == 200 else None


def check_in_list(name):
    """Kiểm tra sách có trong danh sách hay không"""
    html = get_html(LIST_URL)
    return name.lower() in html.lower()


def run_tests():

    print("\n=== CHẠY INTEGRATION TEST ===\n")

    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "IntegrationTests"

    ws.append([
        "ID TestCase", "Description", "Pre-condition", "Test Steps",
        "Expected", "Post-condition", "Result", "Test Date", "Note"
    ])

    test_cases = [

        ("IT01", "GET form themsach.php",
         "Server chạy", "Gửi GET",
         "HTTP 200 & có <form>",
         "Trang hiển thị OK",
         lambda: "<form" in get_html(BASE_URL).lower()),

        ("IT02", "POST dữ liệu hợp lệ",
         "Form hoạt động", "POST đầy đủ trường",
         "Thông báo thành công",
         "Sách xuất hiện trong danh sách",
         lambda: (
             post_data({
                 "ten_sach": "Sach_Integration_OK",
                 "gia": "50000",
                 "mo_ta_ngan": "Mo ta ngan",
                 "ma_tls": "1",
                 "ma_nxb": "1",
                 "link_sach": "http://example.com/img.jpg"
             })
             and check_in_list("Sach_Integration_OK")
         )),

        ("IT03", "POST thiếu tên sách",
         "Form hoạt động", "POST ten_sach=''",
         "Bị báo lỗi",
         "Không thêm vào DB",
         lambda: "error" in post_data({
             "ten_sach": "",
             "gia": "50000",
             "mo_ta_ngan": "test",
             "ma_tls": "1",
             "ma_nxb": "1",
             "link_sach": "http://example.com/a.jpg"
         }).lower()
         or "không được" in post_data({
             "ten_sach": "",
             "gia": "50000",
             "mo_ta_ngan": "test",
             "ma_tls": "1",
             "ma_nxb": "1",
             "link_sach": "http://example.com/a.jpg"
         }).lower()),

        ("IT04", "POST giá không phải số",
         "Form hoạt động", "POST gia='abc'",
         "Báo lỗi validate",
         "Không thêm vào DB",
         lambda: "error" in post_data({
             "ten_sach": "SachGiaLoi",
             "gia": "abc",
             "mo_ta_ngan": "test",
             "ma_tls": "1",
             "ma_nxb": "1",
             "link_sach": "http://example.com/a.jpg"
         }).lower()),

        ("IT05", "POST tên quá dài",
         "Form hoạt động", "POST 300 ký tự",
         "Báo lỗi hoặc từ chối",
         "Không thêm vào DB",
         lambda: "error" in post_data({
             "ten_sach": "A" * 300,
             "gia": "50000",
             "mo_ta_ngan": "test",
             "ma_tls": "1",
             "ma_nxb": "1",
             "link_sach": "http://example.com/a.jpg"
         }).lower()),

        ("IT06", "Thêm sách → kiểm tra trong danh sách",
         "Danh sách hoạt động", "POST rồi GET danh sách",
         "Sách xuất hiện",
         "Dữ liệu hợp lệ",
         lambda: (
             post_data({
                 "ten_sach": "Sach_Check_List",
                 "gia": "90000",
                 "mo_ta_ngan": "test",
                 "ma_tls": "1",
                 "ma_nxb": "1",
                 "link_sach": "http://example.com/b.jpg"
             })
             and check_in_list("Sach_Check_List")
         )),

        ("IT07", "POST mã thể loại không tồn tại",
         "Form hoạt động", "POST ma_tls=9999",
         "Bị từ chối",
         "Không thêm vào DB",
         lambda: "error" in post_data({
             "ten_sach": "SachTLSLoi",
             "gia": "60000",
             "mo_ta_ngan": "test",
             "ma_tls": "9999",
             "ma_nxb": "1",
             "link_sach": "http://example.com/a.jpg"
         }).lower()),

        ("IT08", "POST link ảnh không hợp lệ",
         "Form hoạt động", "POST link='abcxyz'",
         "Bị báo lỗi URL",
         "Không thêm vào DB",
         lambda: "http" not in post_data({
             "ten_sach": "SachLinkLoi",
             "gia": "60000",
             "mo_ta_ngan": "test",
             "ma_tls": "1",
             "ma_nxb": "1",
             "link_sach": "abcxyz"
         }).lower()),

        ("IT09", "POST trùng tên sách",
         "Đã có sách", "POST 2 lần tên giống nhau",
         "Báo trùng hoặc từ chối",
         "Không tạo bản ghi thứ 2",
         lambda: (
             post_data({
                 "ten_sach": "Sach_Trung_Ten",
                 "gia": "20000",
                 "mo_ta_ngan": "test",
                 "ma_tls": "1",
                 "ma_nxb": "1",
                 "link_sach": "http://example.com/a.jpg"
             })
             and "error" in post_data({
                 "ten_sach": "Sach_Trung_Ten",
                 "gia": "20000",
                 "mo_ta_ngan": "test",
                 "ma_tls": "1",
                 "ma_nxb": "1",
                 "link_sach": "http://example.com/a.jpg"
             }).lower()
         )),

        ("IT10", "Kiểm tra không có lỗi PHP",
         "Server chạy", "GET HTML",
         "Không có Fatal/Warning/Notice",
         "Trang ổn định",
         lambda: all(err not in get_html(BASE_URL).lower() for err in ["fatal", "warning", "notice"]))
    ]

    row = 2
    for tc_id, desc, pre, steps, expected, post, func in test_cases:
        try:
            ok = func()
            result = "Passed" if ok else "Failed"
        except Exception:
            result = "Failed"

        print(f"{tc_id} - {desc}: {result}")

        ws.append([
            tc_id, desc, pre, steps, expected, post,
            result, datetime.now().strftime("%d/%m/%Y"), ""
        ])

        ws[f"G{row}"].fill = green_fill if result == "Passed" else red_fill
        row += 1

    file_path = r"C:\Users\Public\integration_test_themsach.xlsx"
    wb.save(file_path)

    print("\n✔ Xuất file Excel thành công!")
    print("📁 File lưu tại:", file_path)
    print("\n=== KẾT THÚC INTEGRATION TEST ===\n")


if __name__ == "__main__":
    run_tests()
