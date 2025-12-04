import os
import sys
import mysql.connector
import pandas as pd
from datetime import datetime
from sklearn.linear_model import LinearRegression  # AI
import numpy as np

# ============================
# CẤU HÌNH DATABASE
# AI dự đoán doanh thu tháng kế tiếp
#Thuật toán sử dụng: Học máy tuyến tính (Linear Regression)
# ============================
DB_CONFIG = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'bansach',
    'charset': 'utf8mb4'
}

OUTPUT_FILE = f"bao_cao_doanh_thu_{datetime.now().strftime('%Y%m%d_%H%M%S')}.xlsx"


def get_connection():
    try:
        return mysql.connector.connect(**DB_CONFIG)
    except Exception as e:
        print("MYSQL_ERROR:", e)
        sys.exit(1)


def fetch_df(query):
    conn = get_connection()
    try:
        cursor = conn.cursor()
        cursor.execute(query)
        rows = cursor.fetchall()
        cols = [col[0] for col in cursor.description]
        df = pd.DataFrame(rows, columns=cols)
        return df
    except Exception as e:
        print("QUERY_ERROR:", e)
        print("SQL:", query)
        sys.exit(1)
    finally:
        conn.close()


# ===================================
# CÁC QUERY
# ===================================
QUERY_DOANHTHU_NGAY = """
SELECT DATE(dh.ngay_lap_dh) AS ngay,
       SUM(ct.so_luong * ct.don_gia) AS doanh_thu
FROM donhang dh
JOIN chi_tiet_don_hang ct ON dh.ma_dh = ct.ma_dh
GROUP BY ngay
ORDER BY ngay
"""

QUERY_DOANHTHU_THANG = """
SELECT DATE_FORMAT(dh.ngay_lap_dh, '%Y-%m') AS thang,
       SUM(ct.so_luong * ct.don_gia) AS doanh_thu
FROM donhang dh
JOIN chi_tiet_don_hang ct ON dh.ma_dh = ct.ma_dh
GROUP BY thang
ORDER BY thang
"""

QUERY_DOANHTHU_NAM = """
SELECT YEAR(dh.ngay_lap_dh) AS nam,
       SUM(ct.so_luong * ct.don_gia) AS doanh_thu
FROM donhang dh
JOIN chi_tiet_don_hang ct ON dh.ma_dh = ct.ma_dh
GROUP BY nam
ORDER BY nam
"""

QUERY_TONG = """
SELECT SUM(ct.so_luong * ct.don_gia) AS tong_doanhthu,
       COUNT(DISTINCT dh.ma_dh) AS tong_donhang
FROM donhang dh
JOIN chi_tiet_don_hang ct ON dh.ma_dh = ct.ma_dh
"""

QUERY_SACH_BAN_RA = "SELECT SUM(so_luong) AS sach_ban_ra FROM chi_tiet_don_hang"
QUERY_SACH_TON_KHO = "SELECT SUM(so_luong) AS sach_ton_kho FROM sach"

QUERY_TOP_KH = """
SELECT dh.tendangnhap,
       COUNT(dh.ma_dh) AS so_don,
       SUM(ct.so_luong * ct.don_gia) AS tong_chi
FROM donhang dh
JOIN chi_tiet_don_hang ct ON dh.ma_dh = ct.ma_dh
GROUP BY dh.tendangnhap
ORDER BY tong_chi DESC
LIMIT 5
"""


# ===================================
# HÀM AI: Dự đoán doanh thu tháng tiếp theo
# ===================================
def du_doan_doanh_thu(thang_df):
    if len(thang_df) < 3:
        return None, None  # Không đủ dữ liệu

    X = np.arange(len(thang_df)).reshape(-1, 1)  # 0,1,2,...
    y = thang_df["doanh_thu"].astype(float).values

    model = LinearRegression()
    model.fit(X, y)

    next_month_index = [[len(thang_df)]]
    du_doan = model.predict(next_month_index)[0]

    return model, du_doan


# ===================================
# MAIN
# ===================================
def main():
    print("START")

    ngay_df = fetch_df(QUERY_DOANHTHU_NGAY)
    thang_df = fetch_df(QUERY_DOANHTHU_THANG)
    nam_df = fetch_df(QUERY_DOANHTHU_NAM)
    tong_df = fetch_df(QUERY_TONG)
    sach_ban_ra_df = fetch_df(QUERY_SACH_BAN_RA)
    sach_ton_kho_df = fetch_df(QUERY_SACH_TON_KHO)
    top_kh_df = fetch_df(QUERY_TOP_KH)

    sach_ban_ra = int(sach_ban_ra_df.iloc[0, 0] or 0)
    sach_ton_kho = int(sach_ton_kho_df.iloc[0, 0] or 0)

    # ---- AI: dự đoán doanh thu tháng sau ----
    model, du_doan = du_doan_doanh_thu(thang_df)

    with pd.ExcelWriter(OUTPUT_FILE, engine="xlsxwriter") as writer:

        # Sheet tổng quan
        tong_data = {
            "tong_doanhthu": [int(tong_df.iloc[0, 0] or 0)],
            "tong_donhang": [int(tong_df.iloc[0, 1] or 0)],
            "sach_ban_ra": [sach_ban_ra],
            "sach_ton_kho": [sach_ton_kho]
        }
        pd.DataFrame(tong_data).to_excel(writer, sheet_name="TongQuan", index=False)

        # Các sheet dữ liệu
        ngay_df.to_excel(writer, sheet_name="DoanhThu_Ngay", index=False)
        thang_df.to_excel(writer, sheet_name="DoanhThu_Thang", index=False)
        nam_df.to_excel(writer, sheet_name="DoanhThu_Nam", index=False)
        top_kh_df.to_excel(writer, sheet_name="Top_Khach_Hang", index=False)

        # ---- Sheet AI: dự đoán ----
        if du_doan is not None:
            pd.DataFrame({
                "Mo_ta": ["Du doan doanh thu thang sau (AI)"],
                "Gia_tri": [float(f"{du_doan:.2f}")]
            }).to_excel(writer, sheet_name="DuDoan_DoanhThu", index=False)
        else:
            pd.DataFrame({
                "Mo_ta": ["Không đủ dữ liệu để dự đoán"],
                "Gia_tri": [0]
            }).to_excel(writer, sheet_name="DuDoan_DoanhThu", index=False)

    print("DONE")


if __name__ == "__main__":
    main()
