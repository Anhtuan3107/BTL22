import requests
import openpyxl
from openpyxl.styles import PatternFill
from datetime import datetime

BASE_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/login.php"

GREEN = PatternFill(start_color="C6EFCE", end_color="C6EFCE", fill_type="solid")
RED = PatternFill(start_color="FFC7CE", end_color="FFC7CE", fill_type="solid")


# ----------------- Hàm gửi POST -----------------
def send_post(data):
    """Gửi request POST vào login.php"""
    response = requests.post(BASE_URL, data=data)
    return response.text.lower()


# ----------------- Hàm kiểm tra kết quả -----------------
def check_expected(html, keywords):
    """Kiểm tra trong HTML có từ khóa mong muốn không"""
    return any(k.lower() in html for k in keywords)


# ----------------- Chạy Integration Test -----------------
def run_integration_test():

    print("\n=== CHẠY INTEGRATION TEST login.php ===\n")

    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "IntegrationTest"

    ws.append([
        "ID TestCase", "Description", "Input Data",
        "Expected (keywords)", "Result", "Test Date", "Note"
    ])

    test_cases = [

        # ITC01 – Đăng nhập đúng
        ("ITC01", "Đăng nhập thành công",
         {"username": "admin", "password": "123"},
         ["đăng nhập thành công", "success", "redirect"]),

        # ITC02 – Sai mật khẩu
        ("ITC02", "Sai mật khẩu",
         {"username": "admin", "password": "sai_mat_khau"},
         ["sai", "incorrect", "invalid"]),

        # ITC03 – Username không tồn tại
        ("ITC03", "Username không tồn tại",
         {"username": "khong_ton_tai", "password": "123"},
         ["không tồn tại", "not found", "invalid"]),

        # ITC04 – Thiếu username
        ("ITC04", "Thiếu username",
         {"username": "", "password": "123"},
         ["không được để trống", "required", "thiếu"]),

        # ITC05 – Thiếu password
        ("ITC05", "Thiếu password",
         {"username": "admin", "password": ""},
         ["không được để trống", "required", "thiếu"]),

        # ITC06 – Thiếu cả username + password
        ("ITC06", "Thiếu toàn bộ input",
         {"username": "", "password": ""},
         ["không được để trống", "required", "thiếu"]),

        # ITC07 – SQL Injection
        ("ITC07", "Tấn công SQL Injection",
         {"username": "' OR 1=1 -- ", "password": "abc"},
         ["lỗi", "invalid", "không hợp lệ", "error"]),

        # ITC08 – Kiểm tra session tạo sau login
        ("ITC08", "Tạo session sau đăng nhập",
         {"username": "admin", "password": "123"},
         ["session", "redirect", "thành công"]),

        # ITC09 – Kiểm tra chuyển hướng sang trang chủ
        ("ITC09", "Redirect sang index.php",
         {"username": "admin", "password": "123"},
         ["index.php", "redirect"]),

        # ITC10 – Form POST nhận đúng dữ liệu
        ("ITC10", "Form POST hoạt động",
         {"username": "test_post", "password": "123"},
         ["đăng nhập", "xử lý", "handling"]),
    ]

    row = 2

    for tc_id, desc, data, expected in test_cases:
        try:
            html = send_post(data)
            passed = check_expected(html, expected)
            result = "Passed" if passed else "Failed"
        except Exception:
            result = "Failed"

        print(f"{tc_id} - {desc}: {result}")

        ws.append([
            tc_id,
            desc,
            str(data),
            ", ".join(expected),
            result,
            datetime.now().strftime("%d/%m/%Y"),
            ""
        ])

        ws[f"E{row}"].fill = GREEN if result == "Passed" else RED
        row += 1

    # ---- Xuất file Excel ----
    file_path = r"C:\Users\Public\integration_test_login.xlsx"
    wb.save(file_path)

    print("\n✔ Xuất file Excel thành công!")
    print("📁 File lưu tại:", file_path)
    print("\n=== KẾT THÚC INTEGRATION TEST ===\n")


if __name__ == "__main__":
    run_integration_test()
