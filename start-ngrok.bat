@echo off
echo ========================================
echo Pelham Clinic - Public Access Setup
echo ========================================
echo.
echo Starting ngrok tunnel...
echo.
echo Once started, you'll see a URL like:
echo https://abc123.ngrok-free.app
echo.
echo Share this URL to access from anywhere!
echo.
echo Press Ctrl+C to stop the tunnel.
echo ========================================
echo.

REM Check if ngrok exists
if not exist ngrok.exe (
    echo ERROR: ngrok.exe not found!
    echo.
    echo Please download ngrok from: https://ngrok.com/download
    echo Extract ngrok.exe to this folder: %CD%
    echo.
    pause
    exit
)

REM Start ngrok
ngrok.exe http 80
