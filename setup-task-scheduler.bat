@echo off
REM Automated Report Scheduler Setup for Pelham Clinic
REM This script creates a Windows Task Scheduler task to run reports daily at 6:00 AM

echo ========================================
echo Pelham Clinic - Report Scheduler Setup
echo ========================================
echo.

REM Create the scheduled task
schtasks /create /tn "Pelham Clinic - Daily Reports" /tr "C:\xampp\php\php.exe C:\xampp\htdocs\pelham\cron\send-scheduled-reports.php" /sc daily /st 06:00 /ru SYSTEM /f

if %errorlevel% equ 0 (
    echo.
    echo SUCCESS! Scheduled task created successfully.
    echo.
    echo Task Name: Pelham Clinic - Daily Reports
    echo Schedule: Daily at 6:00 AM
    echo Action: Send scheduled reports via email
    echo.
    echo You can view/modify this task in Windows Task Scheduler.
    echo.
) else (
    echo.
    echo ERROR! Failed to create scheduled task.
    echo Please run this script as Administrator.
    echo.
)

echo Press any key to exit...
pause >nul
