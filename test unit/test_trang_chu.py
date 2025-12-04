import requests
from bs4 import BeautifulSoup
import openpyxl
from openpyxl.styles import PatternFill
from datetime import datetime

BASE_URL = "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/index.php"

# Màu xanh/đỏ cho Passed/Failed
green_fill = PatternFill(start_color="C6EFCE", end_color="C6EFCE", fill_type="solid")
red_fill = PatternFill(start_color="FFC7CE", end_color="FFC7CE", fill_type="solid")

# Danh sách test case: (ID, Description, Pre-condition, Test Steps, Expected Output, Post-condition, lambda function kiểm thử)
test_cases = [
    ("TC01", "Kiểm tra load trang chủ", "Server localhost chạy", "Mở trang index.php", "Trang chủ hiển thị, status 200", "Trang chủ hiển thị bình thường", lambda: requests.get(BASE_URL).status_code == 200),
("TC02", "Kiểm tra danh sách Sản Phẩm Nổi Bật", "Trang chủ đã load", "Xác định phần Sản Phẩm Nổi Bật, đếm số sản phẩm", "Hiển thị từ 1-5 sản phẩm nổi bật", "Phần Sản Phẩm Nổi Bật hiển thị đúng", lambda: len(BeautifulSoup(requests.get(BASE_URL).text, "html.parser").find("h3", string=lambda s: s and "Nổi Bật" in s).find_parent().find_all("div", class_="book-card")) > 0),
("TC03", "Kiểm tra danh sách Bán Chạy Nhất", "Trang chủ đã load", "Xác định phần Bán Chạy Nhất, đếm số sản phẩm", "Hiển thị từ 1-5 sản phẩm bán chạy", "Phần Bán Chạy hiển thị đúng", lambda: len(BeautifulSoup(requests.get(BASE_URL).text, "html.parser").find("h3", string=lambda s: s and "Bán Chạy" in s).find_parent().find_all("div", class_="book-card")) > 0),
("TC04", "Kiểm tra hiển thị khi chưa đăng nhập", "Chưa đăng nhập", "Load trang chủ", "Hiển thị thông báo 'Vui lòng đăng nhập'", "Trang chủ vẫn hiển thị", lambda: len(BeautifulSoup(requests.get(BASE_URL).text, "html.parser").find_all(string=lambda s: s and "Vui lòng" in s)) > 0),
("TC05", "Kiểm tra giá sau giảm hiển thị đúng format", "Có sản phẩm có khuyến mãi", "Kiểm tra các badge giảm giá", "Hiển thị '-xx%'", "Giá hiển thị chuẩn", lambda: all(b.text.strip().startswith("-") and b.text.strip().endswith("%") for b in BeautifulSoup(requests.get(BASE_URL).text, "html.parser").find_all("span", class_="discount-badge"))),
("TC06", "Kiểm tra hiển thị ảnh hoặc placeholder", "Trang chủ đã load", "Kiểm tra ảnh sản phẩm hoặc placeholder", "Mỗi sản phẩm có ảnh hoặc placeholder", "Giao diện không lỗi ảnh", lambda: len(BeautifulSoup(requests.get(BASE_URL).text, "html.parser").find_all("img", class_="book-image")) + len(BeautifulSoup(requests.get(BASE_URL).text, "html.parser").find_all("div", class_="no-image")) > 0),
("TC07", "Kiểm tra liên kết đến trang chi tiết sản phẩm", "Có sản phẩm hiển thị", "Kiểm tra link 'chitiet'", "Link dẫn đến trang chi tiết tồn tại", "Trang chi tiết mở được", lambda: len(BeautifulSoup(requests.get(BASE_URL).text, "html.parser").find_all("a", href=lambda href: href and "chitiet" in href)) > 0),
("TC08", "Kiểm tra tổng số sản phẩm hiển thị > 0", "Trang chủ đã load", "Đếm tất cả sản phẩm hiển thị", "Số sản phẩm > 0", "Giao diện hiển thị đầy đủ", lambda: len(BeautifulSoup(requests.get(BASE_URL).text, "html.parser").find_all("div", class_="book-card")) > 0),
("TC09", "Kiểm tra navbar/header tồn tại", "Trang chủ đã load", "Kiểm tra có nav hoặc header", "Navbar hoặc header hiển thị", "Header hiển thị đúng", lambda: bool(BeautifulSoup(requests.get(BASE_URL).text, "html.parser").find("nav") or BeautifulSoup(requests.get(BASE_URL).text, "html.parser").find("header"))),
("TC10", "Kiểm tra footer tồn tại", "Trang chủ đã load", "Kiểm tra footer", "Footer hiển thị", "Footer hiển thị đúng", lambda: bool(BeautifulSoup(requests.get(BASE_URL).text, "html.parser").find("footer"))),
]

def run_tests():
    results = []
    test_date = datetime.now().strftime("%d/%m/%Y")

    print("===== Bắt đầu chạy các test case =====")
    for ID, desc, pre, steps, expected, post, func in test_cases:
        try:
            passed = func()
            result = "Passed" if passed else "Failed"
        except Exception as e:
            result = f"Failed ({str(e)})"
        results.append((ID, desc, pre, steps, expected, post, result, test_date, ""))
        print(f"{ID}. {desc}: {result}")
    print("===== Kết thúc chạy test case =====\n")

    # Ghi vào Excel
    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "Báo cáo kiểm thử"
    ws.append(["ID TestCase", "Description", "Pre-condition", "Test Steps", "Expected Output", "Post-condition", "Result", "Test Date", "Note"])
    
    for idx, row in enumerate(results, start=2):  # Excel bắt đầu từ dòng 2
        ws.append(row)
        fill = green_fill if "Passed" in row[6] else red_fill
        ws[f"G{idx}"].fill = fill  # Cột Result là cột G

    file_name = r"C:\Users\Public\bao_cao_kiem_thu_day_du.xlsx"
    wb.save(file_name)
    print(f"Đã lưu báo cáo kiểm thử đầy đủ tại: {file_name}")

if __name__ == "__main__":
    run_tests()
