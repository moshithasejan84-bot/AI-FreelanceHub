@echo off
cd /d "%~dp0"
echo Starting AI FreelanceHub locally on http://localhost:8080 ...
start "" "http://localhost:8080/index.html"
python -m http.server 8080
if errorlevel 1 (
  echo Python not found. Opening index.html directly in your browser...
  start "" "%~dp0index.html"
)
