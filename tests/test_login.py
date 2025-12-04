import os
import requests
from bs4 import BeautifulSoup

BASE_URL = os.environ.get(
    "TEST_LOGIN_URL",
    "http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/login.php",
)


def get_soup(url: str = BASE_URL) -> BeautifulSoup:
    resp = requests.get(url, timeout=10)
    resp.raise_for_status()
    return BeautifulSoup(resp.text, "html.parser")


def test_login_page_loads():
    resp = requests.get(BASE_URL, timeout=10)
    assert resp.status_code == 200


def test_login_inputs_exist():
    soup = get_soup()
    assert soup.find("input", {"id": "username"}) is not None
    assert soup.find("input", {"id": "password"}) is not None


def test_login_button_exists():
    soup = get_soup()
    btn = soup.find("button", string=lambda x: x and "đăng nhập" in x.lower())
    assert btn is not None


def test_register_link_exists():
    soup = get_soup()
    assert soup.find("a", href=lambda x: x and "dangky" in x.lower()) is not None


def test_form_method_post():
    soup = get_soup()
    form = soup.find("form")
    assert form is not None and form.get("method", "").lower() == "post"


def test_no_php_warnings_in_page_text():
    soup = get_soup()
    page_text = soup.get_text().lower()
    assert all(k not in page_text for k in ("warning", "fatal", "notice"))
