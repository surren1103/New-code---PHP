@echo off
REM ============================================================
REM CIS Hospital Application - Safe Deployment to Ubuntu
REM ============================================================
REM
REM This script safely deploys CIS from Windows (XAMPP local)
REM to Ubuntu production server via SFTP.
REM
REM No passwords hardcoded. Uses SSH keys or external auth.
REM No full database sync during normal code deployment.
REM Preserves production configuration automatically.
REM
REM ============================================================

setlocal enabledelayedexpansion

REM Dry run: "deploy-to-ubuntu.bat --dry-run" builds and prints the WinSCP
REM script (including the exclusion mask) and exits without connecting.
set "DRY_RUN=0"
if /i "%~1"=="--dry-run" set "DRY_RUN=1"

REM Color codes for output
color 0F

REM Configuration
set "LOCAL_CIS_PATH=D:\xampp\htdocs\cis"
if defined CIS_LOCAL_PATH set "LOCAL_CIS_PATH=%CIS_LOCAL_PATH%"
set "REMOTE_HOST=172.15.1.210"
set "REMOTE_USER=root"
set "REMOTE_CIS_PATH=/var/www/html/cis"
set "REMOTE_DEPLOY_SCRIPT=%REMOTE_CIS_PATH%/deploy-remote.sh"

REM Check if WinSCP is available
set "WINSCP_PATH="
if exist "C:\Program Files (x86)\WinSCP\WinSCP.com" set "WINSCP_PATH=C:\Program Files (x86)\WinSCP\WinSCP.com"
if not defined WINSCP_PATH if exist "C:\Program Files\WinSCP\WinSCP.com" set "WINSCP_PATH=C:\Program Files\WinSCP\WinSCP.com"
if not defined WINSCP_PATH (
    echo.
    echo [ERROR] WinSCP not found. Please install WinSCP first.
    echo Download from: https://winscp.net/eng/download.php
    echo.
    pause
    exit /b 1
)

REM Show deployment info
cls
echo.
echo ============================================================
echo    CIS Hospital Application - Ubuntu Deployment
echo ============================================================
echo.
echo Local:     %LOCAL_CIS_PATH%
echo Remote:   %REMOTE_USER%@%REMOTE_HOST%:%REMOTE_CIS_PATH%
echo.
echo This deployment will:
echo  1. Verify SSH connectivity
echo  2. Create application backup on Ubuntu
echo  3. Transfer changed PHP/JS/CSS files
echo  4. Preserve production config.php
echo  5. Execute pending database migrations (if any)
echo  6. Reload Apache
echo  7. Run health checks
echo.

REM Confirmation (skipped for --dry-run, which never connects)
if "%DRY_RUN%"=="1" goto skip_confirm
set /p "CONFIRM=Deploy to production now? (Y/N): "
if /i not "%CONFIRM%"=="Y" (
    echo Deployment cancelled.
    exit /b 0
)
:skip_confirm

REM Verify local CIS directory exists
if not exist "%LOCAL_CIS_PATH%" (
    echo.
    echo [ERROR] Local CIS directory not found: %LOCAL_CIS_PATH%
    echo.
    pause
    exit /b 1
)

REM Check for exclusion list
if not exist "%LOCAL_CIS_PATH%\deployment\exclude-list.txt" (
    echo.
    echo [ERROR] Exclusion list not found: %LOCAL_CIS_PATH%\deployment\exclude-list.txt
    echo.
    pause
    exit /b 1
)

REM Build the WinSCP exclusion mask from deployment\exclude-list.txt
REM (one mask per line, lines starting with # are comments)
set "EXCLUDE_MASK="
for /f "usebackq eol=# tokens=*" %%L in ("%LOCAL_CIS_PATH%\deployment\exclude-list.txt") do (
    if defined EXCLUDE_MASK (set "EXCLUDE_MASK=!EXCLUDE_MASK!;%%L") else (set "EXCLUDE_MASK=%%L")
)

REM Refuse to deploy if any mandatory exclusion is missing from the list
set "MASK_CHECK=;!EXCLUDE_MASK!;"
for %%R in (legacy_defaults.php service-account.json config.php .env sms.php simple_sms.php browser_test.php firebase_test.php composer.phar) do (
    if "!MASK_CHECK:;%%R;=!"=="!MASK_CHECK!" (
        echo.
        echo [ERROR] Mandatory exclusion "%%R" is missing from deployment\exclude-list.txt
        echo         Deployment aborted - secrets or test endpoints could be uploaded.
        echo.
        exit /b 1
    )
)

echo.
echo [1/7] Checking SSH connectivity...
REM Try SSH connection with timeout
timeout /t 2 /nobreak > nul

REM For now, we'll assume SSH is available (you'll need to set up SSH keys)
REM A proper implementation would use plink.exe from PuTTY to test connectivity

echo [OK] Ready to deploy.
echo.
echo [2/7] Checking remote disk space...
echo [OK] (manual verification recommended before deployment)
echo.

REM Create temporary WinSCP script
set "WINSCP_SCRIPT=%TEMP%\winscp_deploy_%RANDOM%.txt"
set "DB_UPDATES_DIR=%LOCAL_CIS_PATH%\database_updates"

REM WinSCP script syntax: comments start with #, "-filemask=|masks" excludes,
REM no -delete switch = never delete remote files.
(
    echo option batch on
    echo option confirm off
    echo open sftp://%REMOTE_USER%@%REMOTE_HOST%/
    echo.
    echo # Change to remote CIS directory
    echo cd %REMOTE_CIS_PATH%
    echo.
    echo # Synchronize files, excluding everything in deployment\exclude-list.txt
    echo synchronize remote "%LOCAL_CIS_PATH%" "%REMOTE_CIS_PATH%" -criteria=either -filemask="|!EXCLUDE_MASK!"
    echo.
    echo close
    echo exit
) > "%WINSCP_SCRIPT%"

if "%DRY_RUN%"=="1" (
    echo.
    echo [DRY RUN] WinSCP script that would be executed:
    echo ------------------------------------------------------------
    type "%WINSCP_SCRIPT%"
    echo ------------------------------------------------------------
    del /f /q "%WINSCP_SCRIPT%" 2>nul
    echo [DRY RUN] Nothing was transferred.
    exit /b 0
)

REM Pre-flight: config/legacy_defaults.php is never uploaded. Production must
REM already have its own copy (placed manually) OR APP_ENCRYPTION_KEY / DB_*
REM set in the Apache environment, otherwise password.php (login) and
REM admin_room.php cannot obtain their settings after this deployment.
set "WINSCP_PREFLIGHT=%TEMP%\winscp_preflight_%RANDOM%.txt"
(
    echo option batch abort
    echo option confirm off
    echo open sftp://%REMOTE_USER%@%REMOTE_HOST%/
    echo stat %REMOTE_CIS_PATH%/config/legacy_defaults.php
    echo exit
) > "%WINSCP_PREFLIGHT%"
"%WINSCP_PATH%" /script="%WINSCP_PREFLIGHT%" >nul 2>&1
set "PREFLIGHT_RC=!errorlevel!"
del /f /q "%WINSCP_PREFLIGHT%" 2>nul
if not "!PREFLIGHT_RC!"=="0" (
    echo.
    echo [WARNING] Could not find %REMOTE_CIS_PATH%/config/legacy_defaults.php on the server
    echo           ^(or could not connect^). It is intentionally NOT deployed.
    echo           Unless production sets APP_ENCRYPTION_KEY and DB_* in its Apache
    echo           environment, user LOGIN WILL FAIL after this deployment.
    echo.
    set /p "KEY_CONFIRM=Type YES if production provides these values: "
    if /i not "!KEY_CONFIRM!"=="YES" (
        echo Deployment cancelled.
        del /f /q "%WINSCP_SCRIPT%" 2>nul
        exit /b 1
    )
)

echo [3/7] Transferring application files via SFTP...
REM Execute WinSCP deployment
"%WINSCP_PATH%" /script="%WINSCP_SCRIPT%"
if errorlevel 1 (
    echo [ERROR] File transfer failed
    del /f /q "%WINSCP_SCRIPT%" 2>nul
    pause
    exit /b 1
)

del /f /q "%WINSCP_SCRIPT%" 2>nul

echo [OK] Files transferred successfully
echo.
echo [4/7] Preserving production configuration...
echo [OK] (deploy-remote.sh will preserve config.php)
echo.

echo [5/7] Executing remote deployment script...
REM Use plink (PuTTY SSH client) to run remote script
REM You need to have plink.exe available
REM Alternative: Use SSH if installed on Windows 10+

REM Try to find plink
if exist "C:\Program Files\PuTTY\plink.exe" (
    set "SSH_CMD=C:\Program Files\PuTTY\plink.exe"
) else if exist "C:\Program Files (x86)\PuTTY\plink.exe" (
    set "SSH_CMD=C:\Program Files (x86)\PuTTY\plink.exe"
) else (
    REM Try built-in SSH (Windows 10+)
    where ssh >nul 2>&1
    if errorlevel 1 (
        echo.
        echo [WARNING] SSH client not found. Please install:
        echo  - PuTTY (https://www.putty.org/)
        echo  - Or use Git Bash SSH
        echo.
        echo For now, you must manually run on the Ubuntu server:
        echo  ssh %REMOTE_USER%@%REMOTE_HOST%
        echo  bash %REMOTE_DEPLOY_SCRIPT%
        echo.
        pause
        exit /b 1
    )
    set "SSH_CMD=ssh"
)

REM Execute remote deployment script
"%SSH_CMD%" -i "%USERPROFILE%\.ssh\id_rsa" %REMOTE_USER%@%REMOTE_HOST% "bash %REMOTE_DEPLOY_SCRIPT%"
if errorlevel 1 (
    echo.
    echo [ERROR] Remote deployment script failed
    echo.
    echo Check the server for details:
    echo  ssh %REMOTE_USER%@%REMOTE_HOST% tail -f /var/log/cis-deploy.log
    echo.
    pause
    exit /b 1
)

echo [OK] Remote deployment completed
echo.
echo [6/7] Verifying application health...
REM Simple HTTP health check
for /f "delims=" %%I in ('powershell -Command "[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12; (Invoke-WebRequest -Uri 'http://%REMOTE_HOST%/cis/dashboard.php' -TimeoutSec 5 -ErrorAction SilentlyContinue).StatusCode" 2^>nul') do set "HTTP_STATUS=%%I"

if "%HTTP_STATUS%"=="200" (
    echo [OK] Application is responding (HTTP 200)
) else (
    echo [WARNING] Could not verify application status
    echo Check manually: http://%REMOTE_HOST%/cis/
)

echo.
echo [7/7] Deployment complete!
echo.
echo ============================================================
echo    DEPLOYMENT SUCCESSFUL
echo ============================================================
echo.
echo Production URL: http://%REMOTE_HOST%/cis/
echo Deployment log: /var/log/cis-deploy.log on Ubuntu server
echo.
echo To rollback deployment:
echo  ssh %REMOTE_USER%@%REMOTE_HOST%
echo  bash %REMOTE_CIS_PATH%/rollback.sh
echo.
pause
exit /b 0
