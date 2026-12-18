@echo off
cd /d "%~dp0"
echo Verificando puerto 8001...
netstat -ano | findstr ":8001 " | findstr "LISTENING" >nul
if %errorlevel%==0 (
    echo El servicio Python de Machine Learning ya se encuentra ejecutandose en http://127.0.0.1:8001.
    pause
    exit /b 0
)

echo Iniciando servicio Python de Machine Learning (FastAPI + Isolation Forest) en http://127.0.0.1:8001 ...
if exist "%~dp0.venv\Scripts\python.exe" (
    "%~dp0.venv\Scripts\python.exe" -m uvicorn api.main:app --host 127.0.0.1 --port 8001
) else if exist "%~dp0venv\Scripts\python.exe" (
    "%~dp0venv\Scripts\python.exe" -m uvicorn api.main:app --host 127.0.0.1 --port 8001
) else if exist "C:\Users\MaiMi\AppData\Local\Programs\Python\Python314\python.exe" (
    "C:\Users\MaiMi\AppData\Local\Programs\Python\Python314\python.exe" -m uvicorn api.main:app --host 127.0.0.1 --port 8001
) else (
    python -m uvicorn api.main:app --host 127.0.0.1 --port 8001
)
pause
