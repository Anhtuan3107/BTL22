# PowerShell helper to create venv, install deps, and run pytest
python -m venv .venv; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
.\.venv\Scripts\Activate.ps1
pip install -r requirements.txt
pytest -q
