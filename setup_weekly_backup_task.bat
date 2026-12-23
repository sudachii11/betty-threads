@echo off
REM =====================================================================
REM Windows Task Scheduler Setup for Betty Threads Automated Weekly Backup
REM Runs every Saturday at 7:00 PM (19:00) Philippine Time
REM =====================================================================

set TASK_NAME=BettyThreadsWeeklyBackup
set SCRIPT_PATH=C:\xampp\htdocs\betty-threads\cron\weekly_backup.php
set PHP_BIN=C:\xampp\php\php.exe

if not exist "%PHP_BIN%" (
    echo [ERROR] PHP executable not found at %PHP_BIN%. Please adjust the path in this script.
    pause
    exit /b 1
)

if not exist "%SCRIPT_PATH%" (
    echo [ERROR] Backup script not found at %SCRIPT_PATH%.
    pause
    exit /b 1
)

echo Registering scheduled task: %TASK_NAME%
echo Schedule: Every Saturday at 19:00 (7:00 PM)

schtasks /create /tn "%TASK_NAME%" /tr "\"%PHP_BIN%\" \"%SCRIPT_PATH%\"" /sc weekly /d SAT /st 19:00 /f /ru "SYSTEM"

if %ERRORLEVEL% EQU 0 (
    echo.
    echo [SUCCESS] Weekly backup task "%TASK_NAME%" has been successfully created in Windows Task Scheduler!
    echo It will execute automatically every Saturday at 7:00 PM without requiring any user to be logged in.
) else (
    echo.
    echo [INFO] Standard user permission detected. Re-trying with current user logon...
    schtasks /create /tn "%TASK_NAME%" /tr "\"%PHP_BIN%\" \"%SCRIPT_PATH%\"" /sc weekly /d SAT /st 19:00 /f
)

echo.
echo You can test running the backup immediately by executing:
echo   "%PHP_BIN%" "%SCRIPT_PATH%" --force
echo.
pause
