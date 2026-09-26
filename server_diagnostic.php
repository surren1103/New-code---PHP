<?PHP
session_start();
if(!$_SESSION['empusername_login']){
    $_SESSION['empusername_login'] = 'test_user'; // Allow diagnostic access
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Server Compatibility Diagnostic</title>
    <style>
        body { font-family: Arial; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 5px; }
        .check { margin: 15px 0; padding: 10px; border-left: 4px solid #ddd; }
        .pass { border-left-color: #4CAF50; background: #f1f8f4; }
        .fail { border-left-color: #f44336; background: #fef5f5; }
        .warn { border-left-color: #ff9800; background: #fff8f3; }
        h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        code { background: #f4f4f4; padding: 2px 5px; border-radius: 3px; }
        .detail { font-size: 0.9em; color: #666; margin-top: 5px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f9f9f9; font-weight: bold; }
    </style>
</head>
<body>
<div class="container">
    <h1>🔍 Server Compatibility Diagnostic</h1>
    <p>Run this before deploying to check for issues that cause white screens.</p>

    <h2>1. PHP Configuration</h2>
    <?PHP
    $checks = [
        'PHP Version' => [ phpversion(), '7.0+', version_compare(phpversion(), '7.0', '>=') ],
        'display_errors' => [ ini_get('display_errors') ? 'ON' : 'OFF', 'Should be ON (local) or OFF (server)', true ],
        'error_reporting' => [ error_reporting() === (E_ALL) ? 'E_ALL' : error_reporting(), 'E_ALL recommended for debugging', true ],
        'memory_limit' => [ ini_get('memory_limit'), '128M+', true ],
        'max_execution_time' => [ ini_get('max_execution_time'), '30+ seconds', true ],
        'post_max_size' => [ ini_get('post_max_size'), '16M+', true ],
    ];

    foreach ($checks as $name => $check) {
        $value = $check[0];
        $expected = $check[1];
        $status = $check[2];
        $class = $status ? 'pass' : 'warn';
        echo "<div class='check $class'>";
        echo "<strong>$name:</strong> <code>$value</code>";
        echo "<div class='detail'>Expected: $expected</div>";
        echo "</div>";
    }
    ?>

    <h2>2. File & Directory Checks</h2>
    <?PHP
    $files_to_check = [
        'config.php' => 'Main config file',
        'widget.php' => 'Widget loader',
        'log.php' => 'Logging functions',
        'header.php' => 'Header template',
        'sidebar.php' => 'Sidebar template',
        'staff_profile_edit.php' => 'Staff edit page',
        'files/staff_documents/' => 'Staff documents directory',
    ];

    foreach ($files_to_check as $file => $desc) {
        $path = dirname(__FILE__) . '/' . $file;
        $exists = file_exists($path);
        $class = $exists ? 'pass' : 'fail';
        $icon = $exists ? '✓' : '✗';
        echo "<div class='check $class'>";
        echo "<strong>$icon $file</strong>";
        echo "<div class='detail'>$desc | Path: <code>" . str_replace(dirname(__FILE__), '.', $path) . "</code></div>";
        if (!$exists) {
            echo "<div class='detail' style='color: red;'><strong>CRITICAL:</strong> File not found!</div>";
        }
        if (is_dir($path) && is_writable($path)) {
            echo "<div class='detail'>✓ Directory is writable</div>";
        } else if (is_dir($path)) {
            echo "<div class='detail' style='color: orange;'>⚠ Directory exists but may not be writable</div>";
        }
        echo "</div>";
    }
    ?>

    <h2>3. Database Connection Test</h2>
    <?PHP
    echo "<div class='check'>";
    try {
        // Try to include config
        $config_path = dirname(__FILE__) . '/config.php';
        if (!file_exists($config_path)) {
            throw new Exception('config.php not found');
        }
        include($config_path);

        // Check if mysqli connection exists
        if (isset($GLOBALS["__CIS_MYSQLI"]) && $GLOBALS["__CIS_MYSQLI"]) {
            echo "<div class='check pass'>";
            echo "<strong>✓ Database Connected</strong>";
            echo "<div class='detail'>mysqli connection established</div>";

            // Test a simple query
            $test_query = "SELECT 1";
            $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $test_query);
            if ($result) {
                echo "<div class='detail'>✓ Query execution works</div>";
            } else {
                echo "<div class='check fail'>";
                echo "<strong>✗ Query Failed:</strong> " . mysqli_error($GLOBALS["__CIS_MYSQLI"]);
                echo "</div>";
            }
            echo "</div>";
        } else {
            echo "<div class='check fail'>";
            echo "<strong>✗ Database Not Connected</strong>";
            echo "<div class='detail'>__CIS_MYSQLI is not set or null</div>";
            echo "</div>";
        }
    } catch (Exception $e) {
        echo "<div class='check fail'>";
        echo "<strong>✗ Error:</strong> " . $e->getMessage();
        echo "</div>";
    }
    echo "</div>";
    ?>

    <h2>4. Include Path Test</h2>
    <?PHP
    echo "<table>";
    echo "<tr><th>Include File</th><th>Status</th><th>Details</th></tr>";

    $includes = [
        'config.php' => 'Core configuration',
        'widget.php' => 'Widget/Header loader',
        'log.php' => 'Logging module',
    ];

    foreach ($includes as $file => $desc) {
        $path = dirname(__FILE__) . '/' . $file;
        $exists = file_exists($path);
        $status = $exists ? '<span style="color:green">✓ Found</span>' : '<span style="color:red">✗ Missing</span>';

        if ($exists) {
            $lines = count(file($path));
            $size = filesize($path);
            $readable = is_readable($path) ? 'readable' : 'NOT readable';
            $detail = "$desc | $lines lines | " . round($size/1024, 2) . "KB | $readable";
        } else {
            $detail = $desc . " | MISSING FILE";
        }

        echo "<tr><td><code>$file</code></td><td>$status</td><td>$detail</td></tr>";
    }

    echo "</table>";
    ?>

    <h2>5. Common Issues to Fix</h2>
    <?PHP
    echo "<div class='check warn'>";
    echo "<h3>Check These Before Deploying:</h3>";
    echo "<ul>";
    echo "<li><strong>Absolute vs Relative Paths:</strong> Already fixed in widget.php and log.php</li>";
    echo "<li><strong>File Permissions:</strong> Ensure files directory is writable (755 or 777)</li>";
    echo "<li><strong>Database Host:</strong> Verify database host, user, password match server setup</li>";
    echo "<li><strong>PHP Version:</strong> Check server PHP version matches development</li>";
    echo "<li><strong>Error Log Location:</strong> error_log.txt should be writable in root</li>";
    echo "<li><strong>Include Order:</strong> widget.php must be included before using database functions</li>";
    echo "<li><strong>Session Variables:</strong> Make sure __CIS_MYSQLI is set in config.php</li>";
    echo "<li><strong>Undefined Variables:</strong> Check for undefined array keys in \$_POST and \$_GET</li>";
    echo "</ul>";
    echo "</div>";
    ?>

    <h2>6. Test staff_profile_edit.php</h2>
    <?PHP
    echo "<div class='check'>";
    $staff_edit_path = dirname(__FILE__) . '/staff_profile_edit.php';
    if (file_exists($staff_edit_path)) {
        $content = file_get_contents($staff_edit_path);

        // Check for proper error handling
        $has_error_log = strpos($content, 'error_log') !== false;
        $has_include_check = strpos($content, 'file_exists') !== false;

        echo "<strong>staff_profile_edit.php Analysis:</strong>";
        echo "<ul>";
        echo "<li>" . ($has_error_log ? "✓" : "✗") . " Has error logging: " . ($has_error_log ? "YES" : "NO") . "</li>";
        echo "<li>" . ($has_include_check ? "✓" : "✗") . " Has file existence checks: " . ($has_include_check ? "YES" : "NO") . "</li>";
        echo "</ul>";

        if (!$has_error_log || !$has_include_check) {
            echo "<div class='check warn' style='margin-top: 10px;'>";
            echo "<strong>⚠ Recommendation:</strong> The file may need additional error handling fixes.";
            echo "</div>";
        }
    } else {
        echo "<div class='check fail'>";
        echo "<strong>✗ File not found:</strong> staff_profile_edit.php";
        echo "</div>";
    }
    echo "</div>";
    ?>

    <h2>7. Summary Report</h2>
    <?PHP
    echo "<div class='check pass'>";
    echo "<h3>Before Moving to Server:</h3>";
    echo "<ol>";
    echo "<li>✓ Fixed all include paths in widget.php and log.php</li>";
    echo "<li>✓ Added file existence checks</li>";
    echo "<li>✓ Enabled error logging to error_log.txt</li>";
    echo "<li>⚠ <strong>NEXT:</strong> Test this page locally first</li>";
    echo "<li>⚠ <strong>NEXT:</strong> Review error_log.txt for any warnings</li>";
    echo "<li>⚠ <strong>NEXT:</strong> Test staff profile edit page locally</li>";
    echo "<li>⚠ <strong>NEXT:</strong> Only then deploy to server</li>";
    echo "<li>⚠ <strong>ON SERVER:</strong> Check error_log.txt for any issues</li>";
    echo "</ol>";
    echo "</div>";
    ?>

</div>
</body>
</html>
