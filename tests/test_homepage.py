import os
import requests
from bs4 import BeautifulSoup
import pytest

BASE_URL = os.environ.get(
    "TEST_BASE_URL",
    "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/index.php",
)


def get_soup(url: str = BASE_URL) -> BeautifulSoup:
    resp = requests.get(url, timeout=10)
    resp.raise_for_status()
    return BeautifulSoup(resp.text, "html.parser")


def test_homepage_status_code():
    resp = requests.get(BASE_URL, timeout=10)
    assert resp.status_code == 200


def test_featured_books_present():
    soup = get_soup()
    h3 = soup.find("h3", string=lambda s: s and "Nổi Bật" in s)
    assert h3 is not None, "Không tìm thấy tiêu đề 'Nổi Bật'"
    parent = h3.find_parent()
    cards = parent.find_all("div", class_="book-card") if parent else []
    assert len(cards) > 0, "Không có book-card trong phần Nổi Bật"


def test_bestseller_section_present():
    soup = get_soup()
    h3 = soup.find("h3", string=lambda s: s and "Bán Chạy" in s)
    assert h3 is not None, "Không tìm thấy tiêu đề 'Bán Chạy'"
    parent = h3.find_parent()
    cards = parent.find_all("div", class_="book-card") if parent else []
    assert len(cards) > 0, "Không có book-card trong phần Bán Chạy"


def test_any_product_images_or_placeholders():
    soup = get_soup()
    imgs = soup.find_all("img", class_="book-image")
    placeholders = soup.find_all("div", class_="no-image")
    assert len(imgs) + len(placeholders) > 0, "Không tìm thấy ảnh sản phẩm hoặc placeholder"


def test_product_detail_links_exist():
    soup = get_soup()
    links = soup.find_all("a", href=lambda h: h and "chitiet" in h)
    assert len(links) > 0, "Không tìm thấy link chi tiết sản phẩm"


def test_nav_or_header_exists():
    soup = get_soup()
    assert soup.find("nav") or soup.find("header")


def test_footer_exists():
    soup = get_soup()
    assert soup.find("footer")
