import requests
import openpyxl
from openpyxl.styles import PatternFill
from datetime import datetime
from bs4 import BeautifulSoup

BASE_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/dangky.php"

GREEN = PatternFill(start_color="C6EFCE", end_color="C6EFCE", fill_type="solid")
RED = PatternFill(start_color="FFC7CE", end_color="FFC7CE", fill_type="solid")


# ------------ HÀM HỖ TRỢ -------------
def send_post(data):
    """Gửi POST đăng ký"""
    response = requests.post(BASE_URL, data=data)
    return response.text


def contains(text, keywords):
    """Kiểm tra message có chứa từ khóa không"""
    text = text.lower()
    return any(k.lower() in text for k in keywords)


# ------------ CHẠY INTEGRATION TEST -------------
def run_integration_test():

    print("\n=== CHẠY INTEGRATION TEST cho dangky.php ===\n")

    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "IntegrationTest"

    ws.append([
        "ID", "Description", "Input", "Expected", "Result", "Test Date", "Note"
    ])

    test_cases = [

        # ITC01 - Đăng ký thành công
        ("ITC01", "Đăng ký thành công",
         {"username": "user_test_01", "password": "123456", "email": "a@a.com"},
         ["thành công", "success"]),

        # ITC02 - Username đã tồn tại
        ("ITC02", "Username tồn tại",
         {"username": "admin", "password": "123456", "email": "admin@a.com"},
         ["tồn tại", "đã tồn tại", "username exists"]),

        # ITC03 - Email sai format
        ("ITC03", "Email sai định dạng",
         {"username": "user03", "password": "123456", "email": "abcdef"},
         ["email không hợp lệ", "invalid email"]),

        # ITC04 - Thiếu password
        ("ITC04", "Thiếu password",
         {"username": "user04", "password": "", "email": "a@a.com"},
         ["vui lòng nhập mật khẩu", "password required"]),

        # ITC05 - Thiếu toàn bộ dữ liệu
        ("ITC05", "Thiếu toàn bộ input",
         {"username": "", "password": "", "email": ""},
         ["không được để trống", "required", "thiếu"]),

        # ITC06 - Gửi POST trực tiếp
        ("ITC06", "POST trực tiếp",
         {"username": "", "password": "", "email": ""},
         ["không được để trống", "required"]),

        # ITC07 - SQL Injection
        ("ITC07", "SQL Injection",
         {"username": "' OR 1=1 --", "password": "123456", "email": "a@a.com"},
         ["không hợp lệ", "invalid", "error"]),

        # ITC08 - Kiểm tra modal
        ("ITC08", "Modal thông báo",
         {"username": "user_modal_01", "password": "123456", "email": "a@a.com"},
         ["modal", "thành công"]),

        # ITC09 - Kiểm tra redirect login
        ("ITC09", "Redirect sau đăng ký",
         {"username": "user_redirect_01", "password": "123456", "email": "a@a.com"},
         ["login", "redirect"]),

        # ITC10 - Kiểm tra form POST nhận đúng dữ liệu
        ("ITC10", "Form POST nhận đúng dữ liệu",
         {"username": "user_post_01", "password": "123456", "email": "a@a.com"},
         ["thành công", "success"]),
    ]

    row = 2

    # chạy từng test case
    for tc_id, desc, input_data, expected_keywords in test_cases:

        html = send_post(input_data)
        passed = contains(html, expected_keywords)

        result = "Passed" if passed else "Failed"
        print(f"{tc_id} - {desc}: {result}")

        ws.append([
            tc_id,
            desc,
            str(input_data),
            ", ".join(expected_keywords),
            result,
            datetime.now().strftime("%d/%m/%Y"),
            ""
        ])

        ws[f"E{row}"].fill = GREEN if result == "Passed" else RED
        row += 1

    # Lưu file Excel
    file_path = r"C:\Users\Public\integration_test_dangky.xlsx"
    wb.save(file_path)

    print("\n✔ Xuất file Excel thành công!")
    print("📁 File lưu tại:", file_path)
    print("\n=== KẾT THÚC INTEGRATION TEST ===\n")


if __name__ == "__main__":
    run_integration_test()
