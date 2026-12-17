@echo off
cd /d "%~dp0\.."
.venv\Scripts\python.exe -m pip install -r requirements-dev.txt || exit /b 1
.venv\Scripts\pyinstaller.exe --noconfirm --clean --onedir --name FirmaAgent --add-data "web;web" --collect-all pyhanko --collect-all pkcs11 run.py
echo Controlla dist\FirmaAgent\ e testa su Windows pulito.
