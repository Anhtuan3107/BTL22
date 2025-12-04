import requests
import openpyxl
from openpyxl.styles import PatternFill
from datetime import datetime

BASE_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/login.php"

# Màu tô kết quả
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

# ----------------- System Test Cases -----------------
def run_system_test():
    print("\n=== CHẠY SYSTEM TEST login.php ===\n")

    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "SystemTest"

    ws.append([
        "ID TestCase", "Description", "Input Data",
        "Expected (keywords)", "Result", "Test Date", "Note"
    ])

    # ----------------- Danh sách System Test -----------------
    system_tests = [

        # STC01 – Đăng nhập thành công
        ("STC01", "Đăng nhập với user admin", 
         {"username": "admin", "password": "123"},
         ["đăng nhập thành công", "redirect", "index.php"]),

        # STC02 – Sai mật khẩu
        ("STC02", "Nhập mật khẩu sai", 
         {"username": "admin", "password": "wrongpass"},
         ["sai", "incorrect", "invalid"]),

        # STC03 – Username không tồn tại
        ("STC03", "Username không tồn tại", 
         {"username": "unknown_user", "password": "123"},
         ["không tồn tại", "not found", "invalid"]),

        # STC04 – Thiếu username
        ("STC04", "Không nhập username", 
         {"username": "", "password": "123"},
         ["không được để trống", "required", "thiếu"]),

        # STC05 – Thiếu password
        ("STC05", "Không nhập password", 
         {"username": "admin", "password": ""},
         ["không được để trống", "required", "thiếu"]),

        # STC06 – Thiếu cả username + password
        ("STC06", "Không nhập cả username và password", 
         {"username": "", "password": ""},
         ["không được để trống", "required", "thiếu"]),

        # STC07 – SQL Injection
        ("STC07", "Thử SQL Injection", 
         {"username": "' OR 1=1 -- ", "password": "abc"},
         ["lỗi", "invalid", "không hợp lệ", "error"]),

        # STC08 – Kiểm tra session sau login
        ("STC08", "Session được tạo khi login thành công",
         {"username": "admin", "password": "123"},
         ["session", "redirect", "thành công"]),

        # STC09 – Chuyển hướng sau login
        ("STC09", "Redirect sang index.php", 
         {"username": "admin", "password": "123"},
         ["index.php", "redirect"]),

        # STC10 – Form POST nhận đúng dữ liệu
        ("STC10", "Form POST hoạt động đúng", 
         {"username": "test_post", "password": "123"},
         ["đăng nhập", "xử lý", "handling"]),
    ]

    row = 2
    for tc_id, desc, data, expected in system_tests:
        try:
            html = send_post(data)
            passed = check_expected(html, expected)
            result = "Passed" if passed else "Failed"
        except Exception as e:
            result = "Failed"
            expected.append(str(e))  # ghi lỗi nếu có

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
    file_path = r"C:\Users\Public\system_test_login.xlsx"
    wb.save(file_path)

    print("\n✔ Xuất file Excel thành công!")
    print("📁 File lưu tại:", file_path)
    print("\n=== KẾT THÚC SYSTEM TEST ===\n")

if __name__ == "__main__":
    run_system_test()
