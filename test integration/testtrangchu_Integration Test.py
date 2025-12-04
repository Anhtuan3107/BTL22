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

# Excel màu
green_fill = PatternFill(start_color="C6EFCE", end_color="C6EFCE", fill_type="solid")
red_fill = PatternFill(start_color="FFC7CE", end_color="FFC7CE", fill_type="solid")

# -------------------------------
# HELPER FUNCTION
# -------------------------------
def get_soup(url, session=None):
    s = session if session else requests
    r = s.get(url)
    assert r.status_code == 200, f"Lỗi HTTP {r.status_code} khi mở {url}"
    return BeautifulSoup(r.text, "html.parser")

# -------------------------------
# INTEGRATION TEST CASES
# -------------------------------
integration_tests = [

    ("IT01", "Login thành công → Trang chủ hiển thị", "Tài khoản admin tồn tại",
     "POST login → GET index.php", "Trang chủ hiển thị sau login",
     "Session hoạt động",
     lambda session: (session.post(LOGIN_URL, data={"username": "admin", "password": "123"}), 
                      "Đăng Xuất" in session.get(INDEX_URL).text)[1]),

    ("IT02", "Trang chủ → Chi tiết sản phẩm", "Có sản phẩm",
     "GET index.php → GET chitiet.php?id=1", "Trang chi tiết hiển thị",
     "Dữ liệu sản phẩm đúng",
     lambda session: "Chi tiết sản phẩm" in session.get(DETAIL_URL).text),

    ("IT03", "Login → Trang quản lý tài khoản", "User admin",
     "POST login → GET qltaikhoan.php", "Bảng tài khoản hiển thị",
     "Quyền admin xác nhận",
     lambda session: (session.post(LOGIN_URL, data={"username": "admin", "password": "123"}),
                      "Tài Khoản" in session.get(QLTK_URL).text)[1]),

    ("IT04", "Tìm kiếm sản phẩm", "Có dữ liệu sản phẩm",
     "GET search.php?key=a", "Kết quả tìm kiếm hiển thị > 0",
     "Search hoạt động",
     lambda session: len(get_soup(SEARCH_URL + "?key=a", session).find_all("div", class_="book-card")) > 0),

    ("IT05", "Session vẫn giữ khi chuyển trang", "User login",
     "POST login → GET index.php → GET qltaikhoan.php", "Không bị logout",
     "Session hợp lệ",
     lambda session: (session.post(LOGIN_URL, data={"username": "admin", "password": "123"}),
                      "Đăng Xuất" in session.get(INDEX_URL).text,
                      "Tài Khoản" in session.get(QLTK_URL).text)[2]),

    ("IT06", "Logout → Truy cập trang cần login", "User đã login",
     "GET logout.php → GET qltaikhoan.php", "Chuyển hướng về login",
     "Người dùng bị logout",
     lambda session: (session.get(LOGOUT_URL), "Login" in session.get(QLTK_URL).text)[1]),

    ("IT07", "Kiểm tra nút Cập nhật quyền trên qltaikhoan.php", "Admin login",
     "GET qltaikhoan.php", "Button Cập nhật tồn tại",
     "Có thể đổi quyền user",
     lambda session: "Cập nhật" in session.get(QLTK_URL).text),

    ("IT08", "Kiểm tra bảng tài khoản có dữ liệu", "Admin login",
     "GET qltaikhoan.php", "Có ít nhất 1 dòng dữ liệu",
     "Bảng hiển thị dữ liệu",
     lambda session: len(get_soup(QLTK_URL, session).find_all("tr")) > 1),

    ("IT09", "Kiểm tra liên kết về trang chủ", "Trang qltaikhoan.php",
     "Tìm link index.php", "Người dùng có thể điều hướng về index",
     "Navigation hoạt động",
     lambda session: get_soup(QLTK_URL, session).find("a", href=lambda x: x and "index" in x.lower()) is not None),

    ("IT10", "Trang qltaikhoan.php không có lỗi PHP", "Server chạy bình thường",
     "GET qltaikhoan.php", "Không có Warning/Fatal/Notice",
     "Trang ổn định",
     lambda session: all(err not in session.get(QLTK_URL).text.lower() for err in ["warning", "fatal", "notice"]))
]

# -------------------------------
# RUN ALL INTEGRATION TESTS
# -------------------------------
def run_integration_tests():

    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "Integration Test"

    ws.append([
        "ID", "Description", "Pre-condition", "Test Steps",
        "Expected", "Post-condition", "Result", "Date", "Note"
    ])

    row = 2
    print("\n===== CHẠY INTEGRATION TEST 10 CASES =====\n")

    for tc_id, desc, pre, steps, expected, post, func in integration_tests:

        session = requests.Session()

        try:
            passed = func(session)
            result = "Passed" if passed else "Failed"
        except Exception as e:
            result = f"Failed ({str(e)})"

        print(f"{tc_id}: {desc} → {result}")

        ws.append([tc_id, desc, pre, steps, expected, post,
                   result, datetime.now().strftime("%d/%m/%Y"), ""])

        ws[f"G{row}"].fill = green_fill if "Passed" in result else red_fill
        row += 1

    file_path = r"C:\Users\Public\integration_test_trangchu.xlsx"
    wb.save(file_path)

    print("\n✔ Xuất file báo cáo integration test 10 case thành công!")
    print("📁 File:", file_path)


if __name__ == "__main__":
    run_integration_tests()
