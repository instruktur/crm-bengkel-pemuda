@echo off
REM Runs the monthly RFM/NBA-NBO calculation (php spark rfm:calculate) with no arguments,
REM so it always operates on the current month/date. Triggered by a Windows Scheduled Task
REM on the 1st, 10th, and 20th of each month -- see docs/DATA_MODEL.md section 19.

setlocal
set "PROJECT_DIR=C:\claude\new\new-crm-pemuda"
set "PHP_EXE=C:\xampp\php\php.exe"
set "LOG_FILE=%PROJECT_DIR%\writable\logs\rfm-scheduler.log"

cd /d "%PROJECT_DIR%"

echo ---------------------------------------------- >> "%LOG_FILE%"
echo [%date% %time%] Starting rfm:calculate >> "%LOG_FILE%"

"%PHP_EXE%" spark rfm:calculate >> "%LOG_FILE%" 2>&1

echo [%date% %time%] Finished with exit code %ERRORLEVEL% >> "%LOG_FILE%"

endlocal
exit /b %ERRORLEVEL%
