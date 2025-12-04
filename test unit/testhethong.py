import requests
from bs4 import BeautifulSoup
import openpyxl
from openpyxl.styles import PatternFill
from datetime import datetime
from tabulate import tabulate

# ==========================
# Cấu hình URL
# ==========================
BASE_URL_ROOT = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/"

URL_DANGKY    = BASE_URL_ROOT + "dangky.php"
URL_LOGIN     = BASE_URL_ROOT + "login.php"
URL_INDEX     = BASE_URL_ROOT + "index.php"
URL_THEMSACH  = BASE_URL_ROOT + "themsach.php"
URL_QLSACH    = BASE_URL_ROOT + "quanlysach.php"
URL_QLTK      = BASE_URL_ROOT + "qltaikhoan.php"
URL_LOGOUT    = BASE_URL_ROOT + "logout.php"

s = requests.Session()

green_fill = PatternFill(start_color="C6EFCE", end_color="C6EFCE", fill_type="solid")
red_fill   = PatternFill(start_color="FFC7CE", end_color="FFC7CE", fill_type="solid")

# ==========================
# Hàm lấy HTML
# ==========================
def soup(url):
    res = s.get(url)
    return BeautifulSoup(res.text, "html.parser")

# ==========================
# Hàm lưu Excel
# ==========================
def save_excel(rows):
    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "System Testing"

    ws.append([
        "ID TestCase", "Description", "Pre-condition", "Test Steps",
        "Expected", "Post-condition", "Result", "Test Date", "Note"
    ])

    r = 2
    for row in rows:
        ws.append(row)
        ws[f"G{r}"].fill = green_fill if row[6] == "Passed" else red_fill
        r += 1

    path = r"C:\Users\Public\test_hethong.xlsx"
    wb.save(path)
    print("\n✔ File báo cáo Excel: ", path)

# ==========================
# Chạy kiểm thử hệ thống
# ==========================
def run_system_test():
    results = []
    terminal_rows = []

    def record(tc_id, desc, pre, steps, expected, post, result, note=""):
        results.append([
            tc_id, desc, pre, steps, expected, post,
            result, datetime.now().strftime("%d/%m/%Y"), note
        ])
        terminal_rows.append([tc_id, desc, result])
        # In ra bảng terminal từng testcase
        print(tabulate([terminal_rows[-1]], headers=["TestCase", "Description", "Result"], tablefmt="grid"))

    # -------------------------
    # TS01 – Đăng ký → Đăng nhập
    # -------------------------
    try:
        payload = {"username": "test_auto", "password": "123456", "email": "auto@test.com"}
        s.post(URL_DANGKY, data=payload)
        login = s.post(URL_LOGIN, data={"username": "test_auto", "password": "123456"})
        ok = "Đăng nhập thành công" in login.text
        record("TS01", "Đăng ký → Đăng nhập", "Chưa có tài khoản", "POST dangky → POST login",
               "Đăng nhập thành công", "Sinh tài khoản mới", "Passed" if ok else "Failed")
    except:
        record("TS01", "Đăng ký → Đăng nhập", "None", "POST", "OK", "None", "Failed")

    # -------------------------
    # TS02 – Login → Quản lý sách
    # -------------------------
    try:
        html = soup(URL_QLSACH)
        ok = html.find("table")
        record("TS02", "Login → QuanLySach", "Đã đăng nhập", "GET qlysach.php",
               "Hiển thị bảng sách", "Load danh sách", "Passed" if ok else "Failed")
    except:
        record("TS02", "Login → QuanLySach", "Đã login", "GET", "Có bảng", "None", "Failed")

    # -------------------------
    # TS03 – Thêm sách mới
    # -------------------------
    try:
        payload = {
            "ten_sach": "Sach Auto Test",
            "gia": "50000",
            "mo_ta_ngan": "Mô tả test",
            "ma_tls": "1",
            "ma_nxb": "1",
            "link_sach": ""
        }
        s.post(URL_THEMSACH, data=payload)
        html = soup(URL_QLSACH)
        ok = "Sach Auto Test" in html.text
        record("TS03", "Thêm sách mới", "Đã login", "POST themsach → GET qlysach",
               "Sách xuất hiện", "Cập nhật danh sách", "Passed" if ok else "Failed")
    except:
        record("TS03", "Thêm sách", "Đã login", "POST", "Có sách mới", "None", "Failed")

    # -------------------------
    # TS04 – Trang chủ → chi tiết sản phẩm
    # -------------------------
    try:
        html = soup(URL_INDEX)
        link = html.find("a", href=lambda x: x and "chitiet" in x)
        record("TS04", "Index → Chi tiết sách", "Có dữ liệu", "GET index → tìm link chitiet",
               "Có link chi tiết", "Truy cập được chi tiết", "Passed" if link else "Failed")
    except:
        record("TS04", "Index → Chi tiết", "Có dữ liệu", "GET", "OK", "None", "Failed")

    # -------------------------
    # TS05 – Quản lý tài khoản
    # -------------------------
    try:
        html = soup(URL_QLTK)
        ok = html.find("table")
        record("TS05", "QLTK hoạt động", "Đã login admin", "GET qltaikhoan.php",
               "Hiển thị bảng", "Load danh sách user", "Passed" if ok else "Failed")
    except:
        record("TS05", "QLTK hoạt động", "Admin", "GET", "OK", "None", "Failed")

    # -------------------------
    # TS06 – Xóa sách
    # -------------------------
    try:
        html = soup(URL_QLSACH)
        delete_link = html.find("a", href=lambda x: x and "delete" in x)
        if delete_link:
            s.get(BASE_URL_ROOT + delete_link["href"])
        html2 = soup(URL_QLSACH)
        ok = "Sach Auto Test" not in html2.text
        record("TS06", "Xóa sách", "Có sách test", "GET delete → reload qlysach",
               "Sách biến mất", "Danh sách cập nhật", "Passed" if ok else "Failed")
    except:
        record("TS06", "Xóa sách", "Có sách test", "GET", "Xóa", "None", "Failed")

    # -------------------------
    # TS07 – Load trang chủ
    # -------------------------
    try:
        html = soup(URL_INDEX)
        ok = html.find("div")
        record("TS07", "Load trang chủ", "Server chạy", "GET index.php",
               "Load UI", "Hiển thị trang", "Passed" if ok else "Failed")
    except:
        record("TS07", "Trang chủ", "Server", "GET", "OK", "None", "Failed")

    # -------------------------
    # TS08 – Tìm kiếm sách
    # -------------------------
    try:
        html = s.get(BASE_URL_ROOT + "search.php?key=test")
        ok = "test" in html.text.lower()
        record("TS08", "Tìm kiếm sách", "Có dữ liệu sách", "GET search.php?key=test",
               "Hiện kết quả", "Hiển thị danh sách", "Passed" if ok else "Failed")
    except:
        record("TS08", "Search", "Có dữ liệu", "GET", "Có kết quả", "None", "Failed")

    # -------------------------
    # TS09 – Lọc theo thể loại
    # -------------------------
    try:
        html = s.get(BASE_URL_ROOT + "loc.php?theloai=1")
        ok = html.status_code == 200
        record("TS09", "Lọc theo thể loại", "Có dữ liệu", "GET loc.php?theloai=1",
               "Load dữ sách", "Danh sách đã lọc", "Passed" if ok else "Failed")
    except:
        record("TS09", "Lọc sách", "Có dữ liệu", "GET", "OK", "None", "Failed")

    # -------------------------
    # TS10 – Logout
    # -------------------------
    try:
        s.get(URL_LOGOUT)
        html = soup(URL_INDEX)
        ok = "Đăng nhập" in html.text
        record("TS10", "Logout", "Đã login", "GET logout.php",
               "Quay về trạng thái chưa login", "Thoát session", "Passed" if ok else "Failed")
    except:
        record("TS10", "Logout", "Đã login", "GET", "OK", "None", "Failed")

    # Xuất Excel
    save_excel(results)

# -------------------------
# Main
# -------------------------
if __name__ == "__main__":
    run_system_test()
