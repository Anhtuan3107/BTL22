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

def get_soup():
    """Lấy HTML dạng BeautifulSoup"""
    response = requests.get(BASE_URL)
    assert response.status_code == 200, f"Lỗi HTTP {response.status_code}"
    return BeautifulSoup(response.text, "html.parser")

# ------------ SYSTEM TEST CASE -------------
def run_system_test():

    print("\n=== CHẠY SYSTEM TEST cho dangky.php ===\n")

    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "SystemTest"

    ws.append([
        "ID", "Description", "Input Data", "Expected Output",
        "Actual Result", "Result", "Test Date", "Note"
    ])

    system_tests = [

        ("ST01", "Đăng ký thành công",
         {"username": "user_test_sys01", "password": "123456", "email": "user01@a.com"},
         ["thành công", "success"]),

        ("ST02", "Username đã tồn tại",
         {"username": "admin", "password": "123456", "email": "admin@a.com"},
         ["tồn tại", "đã tồn tại", "username exists"]),

        ("ST03", "Email sai định dạng",
         {"username": "user03", "password": "123456", "email": "abcdef"},
         ["email không hợp lệ", "invalid email"]),

        ("ST04", "Thiếu password",
         {"username": "user04", "password": "", "email": "a@a.com"},
         ["vui lòng nhập mật khẩu", "password required"]),

        ("ST05", "Thiếu toàn bộ dữ liệu",
         {"username": "", "password": "", "email": ""},
         ["không được để trống", "required", "thiếu"]),

        ("ST06", "Gửi POST trực tiếp không hợp lệ",
         {"username": "", "password": "", "email": ""},
         ["không được để trống", "required"]),

        ("ST07", "SQL Injection",
         {"username": "' OR 1=1 --", "password": "123456", "email": "a@a.com"},
         ["không hợp lệ", "invalid", "error"]),

        ("ST08", "Kiểm tra modal thông báo",
         {"username": "user_modal_sys01", "password": "123456", "email": "modal@a.com"},
         ["modal", "thành công"]),

        ("ST09", "Redirect sau đăng ký",
         {"username": "user_redirect_sys01", "password": "123456", "email": "redirect@a.com"},
         ["login", "redirect"]),

        ("ST10", "Form POST nhận đúng dữ liệu",
         {"username": "user_post_sys01", "password": "123456", "email": "post@a.com"},
         ["thành công", "success"]),
    ]

    row = 2
    for tc_id, desc, input_data, expected_keywords in system_tests:

        try:
            html = send_post(input_data)
            passed = contains(html, expected_keywords)
            result = "Passed" if passed else "Failed"
            actual_result = " | ".join([k for k in expected_keywords if k.lower() in html.lower()])
        except Exception as e:
            result = "Failed"
            actual_result = f"Error: {e}"

        print(f"{tc_id} - {desc}: {result}")

        ws.append([
            tc_id,
            desc,
            str(input_data),
            ", ".join(expected_keywords),
            actual_result,
            result,
            datetime.now().strftime("%d/%m/%Y"),
            ""
        ])

        ws[f"F{row}"].fill = GREEN if result == "Passed" else RED
        row += 1

    # Lưu file Excel
    file_path = r"C:\Users\Public\system_test_dangky.xlsx"
    wb.save(file_path)

    print("\n✔ Xuất file Excel System Test thành công!")
    print("📁 File lưu tại:", file_path)
    print("\n=== KẾT THÚC SYSTEM TEST ===\n")


if __name__ == "__main__":
    run_system_test()
