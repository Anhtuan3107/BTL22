import requests
from bs4 import BeautifulSoup
import openpyxl
from openpyxl.styles import PatternFill
from datetime import datetime

# ==========================
# CẤU HÌNH HỆ THỐNG
# ==========================
BASE_URL_ROOT = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/"

URL_DANGKY    = BASE_URL_ROOT + "dangky.php"
URL_LOGIN     = BASE_URL_ROOT + "login.php"
URL_INDEX     = BASE_URL_ROOT + "index.php"
URL_THEMSACH  = BASE_URL_ROOT + "themsach.php"
URL_QLSACH    = BASE_URL_ROOT + "quanlysach.php"
URL_QLTK      = BASE_URL_ROOT + "qltaikhoan.php"

s = requests.Session()

green_fill = PatternFill(start_color="C6EFCE", end_color="C6EFCE", fill_type="solid")
red_fill   = PatternFill(start_color="FFC7CE", end_color="FFC7CE", fill_type="solid")

# ==========================
# HÀM LẤY HTML
# ==========================
def soup(url):
    res = s.get(url)
    return BeautifulSoup(res.text, "html.parser")

# ==========================
# HÀM GHI EXCEL (9 cột)
# ==========================
def save_excel(rows):
    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "Integration Testing"

    ws.append([
        "ID TestCase", "Description", "Pre-condition", "Test Steps",
        "Expected", "Post-condition", "Result", "Test Date", "Note"
    ])

    r = 2
    for row in rows:
        ws.append(row)
        ws[f"G{r}"].fill = green_fill if row[6] == "Passed" else red_fill
        r += 1

    path = r"C:\Users\Public\test_tich_hop_10_case.xlsx"
    wb.save(path)
    print("\n✔ File báo cáo: ", path)

# ==========================
# KIỂM THỬ TÍCH HỢP 10 TESTCASE
# ==========================
def run_integration_test():
    results = []

    # Format 9 cột:
    # ID, Description, Pre-condition, Steps, Expected, Post-condition, Result, Time, Note
    def record(tc_id, desc, pre, steps, expected, post, result, note=""):
        results.append([
            tc_id, desc, pre, steps, expected, post,
            result, datetime.now().strftime("%d/%m/%Y"), note
        ])
        print(f"{tc_id}: {result}")

    # ---------------------------------------------------
    # TI01 – Đăng ký → Đăng nhập
    # ---------------------------------------------------
    try:
        payload = {"username": "test_auto", "password": "123456", "email": "auto@test.com"}
        s.post(URL_DANGKY, data=payload)

        login = s.post(URL_LOGIN, data=payload)
        ok = "Đăng nhập thành công" in login.text

        record("TI01", "Đăng ký → Đăng nhập", 
               "Chưa có tài khoản", 
               "POST đăng ký → POST login", 
               "Đăng nhập thành công", 
               "Sinh tài khoản mới", 
               "Passed" if ok else "Failed")
    except:
        record("TI01", "Đăng ký → Đăng nhập", "None", "POST", "OK", "None", "Failed")

    # ---------------------------------------------------
    # TI02 – Đăng nhập → Quản lý sách
    # ---------------------------------------------------
    try:
        html = soup(URL_QLSACH)
        ok = html.find("table")

        record("TI02", "Login → QuanLySach", 
               "Đã đăng nhập", 
               "GET qlysach.php",
               "Hiện bảng sách",
               "Load danh sách",
               "Passed" if ok else "Failed")
    except:
        record("TI02", "Login → QuanLySach", "Đã login", "GET", "Có bảng", "None", "Failed")

    # ---------------------------------------------------
    # TI03 – Thêm sách
    # ---------------------------------------------------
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

        record("TI03", "Thêm sách mới",
               "Đã login",
               "POST themsach → GET qlysach",
               "Sách xuất hiện",
               "Dữ liệu cập nhật",
               "Passed" if ok else "Failed")
    except:
        record("TI03", "Thêm sách", "Đã login", "POST", "Có sách mới", "None", "Failed")

    # ---------------------------------------------------
    # TI04 – Trang chủ → Chi tiết sản phẩm
    # ---------------------------------------------------
    try:
        html = soup(URL_INDEX)
        link = html.find("a", href=lambda x: x and "chitiet" in x)

        record("TI04", "Index → Chi tiết sách",
               "Có dữ liệu",
               "GET index → tìm link chitiet",
               "Có link chi tiết",
               "Truy cập xem chi tiết",
               "Passed" if link else "Failed")
    except:
        record("TI04", "Index → Chi tiết", "Có dữ liệu", "GET", "OK", "None", "Failed")

    # ---------------------------------------------------
    # TI05 – Quản lý tài khoản
    # ---------------------------------------------------
    try:
        html = soup(URL_QLTK)
        ok = html.find("table")

        record("TI05", "QLTK hoạt động",
               "Đã login (admin)",
               "GET qltaikhoan.php",
               "Hiển thị bảng",
               "Load danh sách user",
               "Passed" if ok else "Failed")
    except:
        record("TI05", "QLTK hoạt động", "Admin", "GET", "OK", "None", "Failed")

    # ---------------------------------------------------
    # TI06 – Xóa sách
    # ---------------------------------------------------
    try:
        html = soup(URL_QLSACH)
        delete_link = html.find("a", href=lambda x: x and "delete" in x)

        if delete_link:
            s.get(BASE_URL_ROOT + delete_link["href"])

        html2 = soup(URL_QLSACH)
        ok = "Sach Auto Test" not in html2.text

        record("TI06", "Xóa sách",
               "Có sách test",
               "GET delete → reload",
               "Sách biến mất",
               "Danh sách được cập nhật",
               "Passed" if ok else "Failed")
    except:
        record("TI06", "Xóa sách", "Có sách test", "GET", "Xóa", "None", "Failed")

    # ---------------------------------------------------
    # TI07 – Kiểm tra load trang chủ
    # ---------------------------------------------------
    try:
        html = soup(URL_INDEX)
        ok = html.find("div")

        record("TI07", "Load trang chủ",
               "Server chạy",
               "GET index.php",
               "Load UI",
               "Hiển thị trang",
               "Passed" if ok else "Failed")
    except:
        record("TI07", "Trang chủ", "Server", "GET", "OK", "None", "Failed")

    # ---------------------------------------------------
    # TI08 – Kiểm tra tìm kiếm sách
    # ---------------------------------------------------
    try:
        html = s.get(BASE_URL_ROOT + "search.php?key=test")
        ok = "test" in html.text.lower()

        record("TI08", "Tìm kiếm sách",
               "Có dữ liệu sách",
               "GET search.php?key=test",
               "Hiện kết quả",
               "Hiển thị list tìm kiếm",
               "Passed" if ok else "Failed")
    except:
        record("TI08", "Search", "Có dữ liệu", "GET", "Có kết quả", "None", "Failed")

    # ---------------------------------------------------
    # TI09 – Kiểm tra lọc theo thể loại
    # ---------------------------------------------------
    try:
        html = s.get(BASE_URL_ROOT + "loc.php?theloai=1")
        ok = html.status_code == 200

        record("TI09", "Lọc theo thể loại",
               "Có dữ liệu",
               "GET loc.php?theloai=1",
               "Load dữ sách",
               "Danh sách đã lọc",
               "Passed" if ok else "Failed")
    except:
        record("TI09", "Lọc sách", "Có dữ liệu", "GET", "OK", "None", "Failed")

    # ---------------------------------------------------
    # TI10 – Kiểm tra logout
    # ---------------------------------------------------
    try:
        logout = s.get(BASE_URL_ROOT + "logout.php")
        html = soup(URL_INDEX)
        ok = "Đăng nhập" in html.text

        record("TI10", "Logout",
               "Đã đăng nhập",
               "GET logout.php",
               "Quay về trạng thái chưa login",
               "Thoát session",
               "Passed" if ok else "Failed")
    except:
        record("TI10", "Logout", "Đã login", "GET", "OK", "None", "Failed")

    # Xuất file Excel
    save_excel(results)


# MAIN
if __name__ == "__main__":
    run_integration_test()
