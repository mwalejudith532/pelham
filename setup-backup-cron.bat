@echo off
echo Setting up automated database backup...

:: Create scheduled task for daily backup at 2 AM
schtasks /create /tn "Clinic Database Backup" /tr "php.exe \"%~dp0cron\backup-database.php\"" /sc daily /st 02:00 /f

if %errorlevel% equ 0 (
    echo Backup task created successfully!
    echo The database will be backed up daily at 2:00 AM
) else (
    echo Failed to create backup task. Please run as administrator.
)

pause