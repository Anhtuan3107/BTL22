import requests
from bs4 import BeautifulSoup
import openpyxl
from openpyxl.styles import PatternFill
from datetime import datetime

# -------------------------------
# CONFIG
# -------------------------------
BASE = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/"
LOGIN_URL = BASE + "login.php"
INDEX_URL = BASE + "index.php"
DETAIL_URL = BASE + "chitiet.php?id=1"
QLTK_URL = BASE + "qltaikhoan.php"
SEARCH_URL = BASE + "search.php"
LOGOUT_URL = BASE + "logout.php"

green_fill = PatternFill(start_color="C6EFCE", end_color="C6EFCE", fill_type="solid")
red_fill = PatternFill(start_color="FFC7CE", end_color="FFC7CE", fill_type="solid")

# -------------------------------
# HELPER FUNCTION
# -------------------------------
def get_soup(url, session):
    r = session.get(url)
    assert r.status_code == 200, f"Lỗi HTTP {r.status_code} khi mở {url}"
    return BeautifulSoup(r.text, "html.parser")

# -------------------------------
# SYSTEM TEST CASES
# -------------------------------
system_tests = [

    ("ST01", "Login thành công → Trang chủ hiển thị", 
     {"username": "admin", "password": "123"},
     "POST login → GET index.php",
     lambda s: (s.post(LOGIN_URL, data={"username": "admin", "password": "123"}),
                "Đăng Xuất" in s.get(INDEX_URL).text)[1]),

    ("ST02", "Trang chủ → Chi tiết sản phẩm",
     None,
     "GET index.php → GET chitiet.php?id=1",
     lambda s: "Chi tiết sản phẩm" in s.get(DETAIL_URL).text),

    ("ST03", "Login → Trang quản lý tài khoản",
     {"username": "admin", "password": "123"},
     "POST login → GET qltaikhoan.php",
     lambda s: (s.post(LOGIN_URL, data={"username": "admin", "password": "123"}),
                "Tài Khoản" in s.get(QLTK_URL).text)[1]),

    ("ST04", "Tìm kiếm sản phẩm",
     None,
     "GET search.php?key=a",
     lambda s: len(get_soup(SEARCH_URL + "?key=a", s).find_all("div", class_="book-card")) > 0),

    ("ST05", "Session vẫn giữ khi chuyển trang",
     {"username": "admin", "password": "123"},
     "POST login → GET index.php → GET qltaikhoan.php",
     lambda s: (s.post(LOGIN_URL, data={"username": "admin", "password": "123"}),
                "Đăng Xuất" in s.get(INDEX_URL).text,
                "Tài Khoản" in s.get(QLTK_URL).text)[2]),

    ("ST06", "Logout → Truy cập trang cần login",
     None,
     "GET logout.php → GET qltaikhoan.php",
     lambda s: (s.get(LOGOUT_URL), "Login" in s.get(QLTK_URL).text)[1]),

    ("ST07", "Kiểm tra nút Cập nhật quyền trên qltaikhoan.php",
     {"username": "admin", "password": "123"},
     "GET qltaikhoan.php",
     lambda s: (s.post(LOGIN_URL, data={"username": "admin", "password": "123"}),
                "Cập nhật" in s.get(QLTK_URL).text)[1]),

    ("ST08", "Kiểm tra bảng tài khoản có dữ liệu",
     {"username": "admin", "password": "123"},
     "GET qltaikhoan.php",
     lambda s: len(get_soup(QLTK_URL, s).find_all("tr")) > 1),

    ("ST09", "Kiểm tra liên kết về trang chủ",
     {"username": "admin", "password": "123"},
     "GET qltaikhoan.php",
     lambda s: get_soup(QLTK_URL, s).find("a", href=lambda x: x and "index" in x.lower()) is not None),

    ("ST10", "Trang qltaikhoan.php không có lỗi PHP",
     None,
     "GET qltaikhoan.php",
     lambda s: all(err not in s.get(QLTK_URL).text.lower() for err in ["warning", "fatal", "notice"]))
]

# -------------------------------
# RUN SYSTEM TEST CASES
# -------------------------------
def run_system_test():
    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "System Test"

    ws.append([
        "ID", "Description", "Input Data", "Test Steps",
        "Expected Output", "Result", "Test Date", "Note"
    ])

    row = 2
    print("\n===== CHẠY SYSTEM TEST 10 CASES =====\n")

    for tc_id, desc, input_data, steps, func in system_tests:
        session = requests.Session()
        try:
            passed = func(session)
            result = "Passed" if passed else "Failed"
        except Exception as e:
            result = f"Failed ({e})"

        print(f"{tc_id}: {desc} → {result}")

        ws.append([
            tc_id,
            desc,
            str(input_data),
            steps,
            "Hoạt động đúng",
            result,
            datetime.now().strftime("%d/%m/%Y"),
            ""
        ])
        ws[f"F{row}"].fill = green_fill if "Passed" in result else red_fill
        row += 1

    file_path = r"C:\Users\Public\system_test_trangchu.xlsx"
    wb.save(file_path)

    print("\n✔ Xuất file báo cáo System Test 10 case thành công!")
    print("📁 File:", file_path)

if __name__ == "__main__":
    run_system_test()
