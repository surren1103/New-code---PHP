@echo off
REM Test script to verify the dashboard fix
REM This script will help test if the Clock In/Clock Out now display correctly

echo ============================================
echo CIS Dashboard Fix Verification Test
echo ============================================
echo.

REM Get current date in YYYYMMDD format
for /f "tokens=2-4 delims=/ " %%a in ('date /t') do (set mydate=%%c%%a%%b)

echo Current Date: %mydate%
echo Test Date: 20260916 (2026-09-16)
echo.

echo ============================================
echo Step 1: Stopping and Starting Apache/MySQL
echo ============================================
echo.
echo If Apache is running, the fix won't be loaded until restart.
echo You can do this manually via XAMPP Control Panel, or continue testing.
echo.

echo ============================================
echo Step 2: Testing Database Connection
echo ============================================
echo.

mysql -h 127.0.0.1 -u root -P 3309 cisapp -e "SELECT COUNT(*) as 'Active Staff' FROM staff_profile_tb WHERE del=1" 2>nul

if %ERRORLEVEL% EQU 0 (
    echo ✓ Database connection OK
) else (
    echo ✗ Database connection FAILED
    echo Check that MySQL is running on port 3309
    pause
    exit /b 1
)

echo.
echo ============================================
echo Step 3: Verifying Punch Records Exist
echo ============================================
echo.

mysql -h 127.0.0.1 -u root -P 3309 cisapp -e "SELECT COUNT(*) as 'Punch Records (2026-09-16)' FROM punchtimedetails_20263 WHERE p_date LIKE '2026-09-16%%'" 2>nul

echo.
echo ============================================
echo Step 4: Testing Biometric ID Mapping
echo ============================================
echo.

mysql -h 127.0.0.1 -u root -P 3309 cisapp -e "SELECT COUNT(DISTINCT sp.id) as 'Staff with Bio IDs matching punch records' FROM staff_profile_tb sp INNER JOIN punchtimedetails_20263 p ON (p.tktno = sp.staff_bio_id OR p.tktno = CONCAT('0', sp.staff_bio_id)) WHERE p.p_date LIKE '2026-09-16%%' AND sp.del=1" 2>nul

echo.
echo ============================================
echo Step 5: BROWSER TEST REQUIRED
echo ============================================
echo.
echo The actual dashboard fix can only be verified by opening it in a browser.
echo.
echo To test:
echo   1. Open XAMPP Control Panel
echo   2. Make sure both Apache and MySQL are running
echo   3. Open your web browser
echo   4. Navigate to: http://localhost/cis/dashboard.php
echo   5. Select date: 16-09-2026 (or leave blank for today if today is 2026-09-16)
echo   6. Check the displayed values:
echo      - Clock In should be a positive number (not 0)
echo      - Clock Out should be a positive number (not 0)
echo      - These should match the punch records count above
echo.

echo ============================================
echo Step 6: Optional - Clear Browser Cache
echo ============================================
echo.
echo If values still show 0:
echo   1. Press Ctrl+Shift+Delete in your browser
echo   2. Clear "All time" cache
echo   3. Refresh the dashboard page
echo.

echo ============================================
echo Fix Applied To:
echo ============================================
echo.
echo File 1: D:\xampp\htdocs\cis\staff_attendance.php
echo - Added biometric ID lookup from staff_profile_tb
echo - Removed hardcoded text flag filters
echo - Updated punch queries to use staff_bio_id
echo.
echo File 2: D:\xampp\htdocs\cis\widget\staff_attendance.php
echo - Same fixes applied for consistency
echo.

echo ============================================
echo Status: READY FOR BROWSER TEST
echo ============================================
echo.
pause
