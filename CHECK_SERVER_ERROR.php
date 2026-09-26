<?PHP
/**
 * SERVER ERROR DETECTOR
 * Run this if you get white screen on server
 * Shows actual PHP errors that are being hidden
 */

// Enable all error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Start output
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Server Error Detector</title>
    <style>
        body { font-family: monospace; background: #1e1e1e; color: #00ff00; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; background: #000; padding: 20px; border: 2px solid #00ff00; }
        h1 { color: #ffff00; border-bottom: 2px solid #00ff00; }
        .error { color: #ff6b6b; background: #330000; padding: 10px; margin: 10px 0; border-left: 4px solid #ff6b6b; }
        .success { color: #00ff00; background: #003300; padding: 10px; margin: 10px 0; border-left: 4px solid #00ff00; }
        .warning { color: #ffaa00; background: #333300; padding: 10px; margin: 10px 0; border-left: 4px solid #ffaa00; }
        code { background: #333; padding: 2px 5px; border-radius: 3px; }
        pre { background: #333; padding: 10px; overflow-x: auto; border-left: 4px solid #00ff00; }
    </style>
</head>
<body>
<div class="container">
    <h1>🔴 SERVER ERROR DETECTOR</h1>
    <p>If you see this page instead of white screen, PHP errors are being displayed.</p>

    <h2>Step 1: Check PHP Configuration</h2>
    <?PHP
    echo "<div class='success'>";
    echo "<strong>✓ Current Settings:</strong><br>";
    echo "display_errors: " . (ini_get('display_errors') ? "ON" : "OFF") . "<br>";
    echo "error_reporting: " . error_reporting() . "<br>";
    echo "PHP Version: " . phpversion() . "<br>";
    echo "</div>";
    ?>

    <h2>Step 2: Check File Existence</h2>
    <?PHP
    $required_files = [
        'config.php',
        'widget.php',
        'log.php',
        'header.php',
        'sidebar.php',
        'staff_profile_edit_more.php'
    ];

    foreach ($required_files as $file) {
        $path = dirname(__FILE__) . '/' . $file;
        $exists = file_exists($path);
        $class = $exists ? 'success' : 'error';
        $icon = $exists ? '✓' : '✗';
        echo "<div class='$class'>";
        echo "$icon <code>$file</code> - " . ($exists ? "FOUND" : "MISSING") . "<br>";
        echo "Path: <code>" . str_replace('\\', '/', $path) . "</code>";
        echo "</div>";
    }
    ?>

    <h2>Step 3: Test Include Chain</h2>
    <?PHP
    echo "<div class='warning'>";
    echo "<strong>Testing include chain...</strong><br>";

    try {
        echo "1. Including config.php... ";
        $config_path = dirname(__FILE__) . '/config.php';
        if (!file_exists($config_path)) {
            throw new Exception("config.php not found at $config_path");
        }
        include($config_path);
        echo "<span style='color: #00ff00;'>✓ OK</span><br>";
    } catch (Exception $e) {
        echo "<span style='color: #ff6b6b;'>✗ ERROR: " . $e->getMessage() . "</span><br>";
    }

    try {
        echo "2. Checking widget.php... ";
        $widget_path = dirname(__FILE__) . '/widget.php';
        if (!file_exists($widget_path)) {
            throw new Exception("widget.php not found");
        }
        echo "<span style='color: #00ff00;'>✓ OK (File found)</span><br>";
        echo "<span style='color: #ffaa00;'>⚠ NOTE: Not including widget.php here to avoid headers</span><br>";
    } catch (Exception $e) {
        echo "<span style='color: #ff6b6b;'>✗ ERROR: " . $e->getMessage() . "</span><br>";
    }

    try {
        echo "3. Checking log.php... ";
        $log_path = dirname(__FILE__) . '/log.php';
        if (!file_exists($log_path)) {
            throw new Exception("log.php not found");
        }
        echo "<span style='color: #00ff00;'>✓ OK (File found)</span><br>";
    } catch (Exception $e) {
        echo "<span style='color: #ff6b6b;'>✗ ERROR: " . $e->getMessage() . "</span><br>";
    }

    echo "</div>";
    ?>

    <h2>Step 4: Database Connection Test</h2>
    <?PHP
    echo "<div class='warning'>";
    try {
        if (!isset($GLOBALS["__CIS_MYSQLI"])) {
            echo "<div class='error'>";
            echo "✗ __CIS_MYSQLI not set in config.php<br>";
            echo "Check that config.php defines this global variable";
            echo "</div>";
        } else {
            if ($GLOBALS["__CIS_MYSQLI"]) {
                echo "<div class='success'>";
                echo "✓ Database connection established<br>";

                // Test basic query
                $test_result = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT 1");
                if ($test_result) {
                    echo "✓ Query execution works";
                } else {
                    echo "✗ Query failed: " . mysqli_error($GLOBALS["__CIS_MYSQLI"]);
                }
                echo "</div>";
            } else {
                echo "<div class='error'>";
                echo "✗ __CIS_MYSQLI is null or false<br>";
                echo "Database connection failed. Check credentials in config.php";
                echo "</div>";
            }
        }
    } catch (Exception $e) {
        echo "<div class='error'>";
        echo "✗ Error: " . $e->getMessage();
        echo "</div>";
    }
    echo "</div>";
    ?>

    <h2>Step 5: staff_profile_edit.php Include Test</h2>
    <?PHP
    echo "<div class='warning'>";
    try {
        $staff_edit_path = dirname(__FILE__) . '/staff_profile_edit.php';
        if (!file_exists($staff_edit_path)) {
            throw new Exception("staff_profile_edit.php not found");
        }

        echo "<div class='success'>";
        echo "✓ staff_profile_edit.php exists<br>";

        // Check file size
        $size = filesize($staff_edit_path);
        echo "File size: " . round($size/1024, 2) . " KB<br>";

        // Check if readable
        if (is_readable($staff_edit_path)) {
            echo "✓ File is readable";
        } else {
            echo "✗ File is NOT readable (permission issue)";
        }
        echo "</div>";
    } catch (Exception $e) {
        echo "<div class='error'>";
        echo "✗ Error: " . $e->getMessage();
        echo "</div>";
    }
    echo "</div>";
    ?>

    <h2>Step 6: Common Server Issues</h2>
    <?PHP
    echo "<div class='warning'>";
    echo "<h3>If you still get white screen:</h3>";
    echo "<pre>";
    echo "1. Check server PHP error logs:
   - cPanel: Error logs in Dashboard
   - Shared hosting: Usually in /var/log/php-errors.log
   - Contact hosting provider for log location

2. Check if display_errors is OFF in php.ini:
   - If OFF: Add to .htaccess:
     php_value display_errors 1
     php_value error_reporting E_ALL

3. Check config.php database settings:
   - Host: Usually 'localhost' or specific IP
   - User: Database username (from hosting provider)
   - Password: Database password (from hosting provider)
   - Database: Database name (from hosting provider)

4. Check file permissions:
   - files/staff_documents/ should be 755 or 777
   - Use FTP to change permissions

5. Check if magic_quotes_gpc is enabled (old servers):
   - Some functions depend on this being OFF

6. Verify PHP version:
   - Our code needs PHP 7.0+
   - Check with hosting provider";
    echo "</pre>";
    echo "</div>";
    ?>

    <h2>Step 7: Next Actions</h2>
    <?PHP
    echo "<div class='success'>";
    echo "<h3>If everything above shows ✓:</h3>";
    echo "<ol>";
    echo "<li>Visit: /cis/staff_profile_edit.php</li>";
    echo "<li>Try editing a staff member</li>";
    echo "<li>If white screen appears, check error_log.txt</li>";
    echo "</ol>";
    echo "</div>";

    echo "<div class='error'>";
    echo "<h3>If you see errors above:</h3>";
    echo "<ol>";
    echo "<li>Note the exact error message</li>";
    echo "<li>Email error to developers</li>";
    echo "<li>DO NOT try to fix on production server</li>";
    echo "</ol>";
    echo "</div>";
    ?>

</div>

<?PHP
// Capture any PHP errors
ob_end_flush();
?>
</body>
</html>
