import requests
from bs4 import BeautifulSoup
import openpyxl
from openpyxl.styles import PatternFill
from datetime import datetime

# -------------------------------
# CONFIG URL
# -------------------------------
BASE = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/"
ADD_URL = BASE + "themsach.php"
LIST_URL = BASE + "danhsach.php"

# Màu Excel
green_fill = PatternFill(start_color="C6EFCE", end_color="C6EFCE", fill_type="solid")
red_fill = PatternFill(start_color="FFC7CE", end_color="FFC7CE", fill_type="solid")

# -------------------------------
# HELPER FUNCTIONS
# -------------------------------
def get_html(url):
    r = requests.get(url)
    return r.text if r.status_code == 200 else None

def post_data(data):
    r = requests.post(ADD_URL, data=data)
    return r.text if r.status_code == 200 else None

def check_in_list(name):
    """Kiểm tra sách có trong danh sách hay không"""
    html = get_html(LIST_URL)
    return name.lower() in html.lower()

def contains_error(text):
    text = text.lower()
    return any(k in text for k in ["error", "không được", "bị từ chối", "invalid"])

# -------------------------------
# SYSTEM TEST CASES
# -------------------------------
system_tests = [
    ("ST01", "GET form themsach.php", "Server chạy", "Gửi GET form",
     lambda: "<form" in get_html(ADD_URL).lower()),

    ("ST02", "POST dữ liệu hợp lệ", "Form hoạt động", "POST đầy đủ trường",
     lambda: post_data({
         "ten_sach": "Sach_System_OK",
         "gia": "50000",
         "mo_ta_ngan": "Mo ta ngan",
         "ma_tls": "1",
         "ma_nxb": "1",
         "link_sach": "http://example.com/img.jpg"
     }) and check_in_list("Sach_System_OK")),

    ("ST03", "POST thiếu tên sách", "Form hoạt động", "ten_sach=''",
     lambda: contains_error(post_data({
         "ten_sach": "",
         "gia": "50000",
         "mo_ta_ngan": "test",
         "ma_tls": "1",
         "ma_nxb": "1",
         "link_sach": "http://example.com/a.jpg"
     }))),

    ("ST04", "POST giá không phải số", "Form hoạt động", "gia='abc'",
     lambda: contains_error(post_data({
         "ten_sach": "SachGiaLoi",
         "gia": "abc",
         "mo_ta_ngan": "test",
         "ma_tls": "1",
         "ma_nxb": "1",
         "link_sach": "http://example.com/a.jpg"
     }))),

    ("ST05", "POST tên quá dài", "Form hoạt động", "300 ký tự",
     lambda: contains_error(post_data({
         "ten_sach": "A"*300,
         "gia": "50000",
         "mo_ta_ngan": "test",
         "ma_tls": "1",
         "ma_nxb": "1",
         "link_sach": "http://example.com/a.jpg"
     }))),

    ("ST06", "Thêm sách → kiểm tra danh sách", "Form hoạt động", "POST rồi GET danh sách",
     lambda: post_data({
         "ten_sach": "Sach_Check_List",
         "gia": "90000",
         "mo_ta_ngan": "test",
         "ma_tls": "1",
         "ma_nxb": "1",
         "link_sach": "http://example.com/b.jpg"
     }) and check_in_list("Sach_Check_List")),

    ("ST07", "POST mã thể loại không tồn tại", "Form hoạt động", "ma_tls=9999",
     lambda: contains_error(post_data({
         "ten_sach": "SachTLSLoi",
         "gia": "60000",
         "mo_ta_ngan": "test",
         "ma_tls": "9999",
         "ma_nxb": "1",
         "link_sach": "http://example.com/a.jpg"
     }))),

    ("ST08", "POST link ảnh không hợp lệ", "Form hoạt động", "link='abcxyz'",
     lambda: contains_error(post_data({
         "ten_sach": "SachLinkLoi",
         "gia": "60000",
         "mo_ta_ngan": "test",
         "ma_tls": "1",
         "ma_nxb": "1",
         "link_sach": "abcxyz"
     }))),

    ("ST09", "POST trùng tên sách", "Đã có sách", "POST 2 lần tên giống nhau",
     lambda: (post_data({
         "ten_sach": "Sach_Trung_Ten",
         "gia": "20000",
         "mo_ta_ngan": "test",
         "ma_tls": "1",
         "ma_nxb": "1",
         "link_sach": "http://example.com/a.jpg"
     }) and contains_error(post_data({
         "ten_sach": "Sach_Trung_Ten",
         "gia": "20000",
         "mo_ta_ngan": "test",
         "ma_tls": "1",
         "ma_nxb": "1",
         "link_sach": "http://example.com/a.jpg"
     })))),
    
    ("ST10", "Kiểm tra không có lỗi PHP", "Server chạy", "GET HTML",
     lambda: all(err not in get_html(ADD_URL).lower() for err in ["fatal", "warning", "notice"]))
]

# -------------------------------
# RUN SYSTEM TEST CASES
# -------------------------------
def run_system_test():
    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "System Test"

    ws.append(["ID", "Description", "Pre-condition", "Test Steps",
               "Result", "Test Date", "Note"])
    row = 2

    print("\n===== CHẠY SYSTEM TEST 10 CASES =====\n")

    for tc_id, desc, pre, steps, func in system_tests:
        try:
            ok = func()
            result = "Passed" if ok else "Failed"
        except Exception as e:
            result = f"Failed ({e})"

        print(f"{tc_id}: {desc} → {result}")

        ws.append([tc_id, desc, pre, steps, result,
                   datetime.now().strftime("%d/%m/%Y"), ""])
        ws[f"E{row}"].fill = green_fill if "Passed" in result else red_fill
        row += 1

    file_path = r"C:\Users\Public\system_test_themsach.xlsx"
    wb.save(file_path)

    print("\n✔ Xuất file báo cáo System Test 10 case thành công!")
    print("📁 File:", file_path)

if __name__ == "__main__":
    run_system_test()
