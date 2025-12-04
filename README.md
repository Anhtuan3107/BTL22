# System tests for qlysanphamdat

This repository contains simple Python-based system tests for the PHP application.

Prerequisites
- A working local web server (XAMPP/Apache) hosting the project at the expected URL.
- Python 3.8+ and `pip`.

Quick start (PowerShell)

```powershell
# from project folder
python -m venv .venv
.\.venv\Scripts\Activate.ps1
pip install -r requirements.txt
# ensure Apache/XAMPP is running and the site is reachable
pytest -q
```

If your site is not at the default URL, set environment variables:
- `TEST_BASE_URL` for homepage tests (default: the repository-local index.php path)
- `TEST_LOGIN_URL` for login tests

Example (PowerShell):

```powershell
$env:TEST_BASE_URL = 'http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/index.php'
$env:TEST_LOGIN_URL = 'http://localhost/qlysanphamdat-20251119T033150Z-1-001/qlysanphamdat/login.php'
pytest -q
```

Notes
- Tests use `requests` and `BeautifulSoup` so they perform HTTP GETs and parse HTML.
- The tests assume the server returns stable HTML structure. If the site layout differs, adjust the selectors in `tests/` accordingly.

Next steps I can take (pick one):
- Run the tests here (I can try but I need a running webserver in this environment).
- Add more tests (cart, checkout, profile, admin pages).
- Convert existing Excel-reporting scripts to pytest fixtures if you want Excel output.
- Enable CI integration (GitHub Actions) to run these tests on every push.

