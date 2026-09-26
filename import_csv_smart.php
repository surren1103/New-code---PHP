<?php
// Smart CSV Import Tool - Maps original CSV format to database
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'cisapp';

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8");

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    $filename = $_FILES['csv_file']['name'];

    if (pathinfo($filename, PATHINFO_EXTENSION) != 'csv') {
        die("Please upload a CSV file only!");
    }

    if (($handle = fopen($file, 'r')) !== false) {
        $imported = 0;
        $skipped = 0;
        $errors = array();

        while (($data = fgetcsv($handle)) !== false) {
            // Skip empty rows
            if (empty(array_filter($data))) {
                $skipped++;
                continue;
            }

            // Map CSV columns to database fields
            // Original CSV format: staff_id, blank, staff_name, staff_initial, dob, gender, joined_date, category, subject, designation, ...

            $staff_id = isset($data[0]) ? $conn->real_escape_string($data[0]) : '';
            $staff_name = isset($data[2]) ? $conn->real_escape_string($data[2]) : '';
            $staff_initial = isset($data[3]) ? $conn->real_escape_string($data[3]) : '';
            $staff_dob = isset($data[4]) && $data[4] != '' && $data[4] != '00-01-1900' ? date('Y-m-d', strtotime(str_replace('/', '-', $data[4]))) : '0000-00-00';
            $staff_gender = isset($data[5]) ? $conn->real_escape_string($data[5]) : '';
            $joined_date = isset($data[6]) && $data[6] != '' ? date('Y-m-d', strtotime(str_replace('/', '-', $data[6]))) : '0000-00-00';

            $unit_type = isset($data[7]) ? $conn->real_escape_string($data[7]) : '';
            $subject_specialization = isset($data[8]) ? $conn->real_escape_string($data[8]) : '';
            $designation = isset($data[9]) ? $conn->real_escape_string($data[9]) : '';

            // Phone and email
            $mobile_1 = isset($data[10]) ? $conn->real_escape_string($data[10]) : '';
            $mobile_2 = isset($data[11]) ? $conn->real_escape_string($data[11]) : '';
            $email_id = isset($data[12]) ? $conn->real_escape_string($data[12]) : '';

            // Address fields
            $permanent_address = isset($data[13]) ? $conn->real_escape_string($data[13]) : '';
            $taluk = isset($data[14]) ? $conn->real_escape_string($data[14]) : '';
            $district = isset($data[15]) ? $conn->real_escape_string($data[15]) : '';
            $state = isset($data[16]) ? $conn->real_escape_string($data[16]) : '';
            $pincode = isset($data[17]) ? $conn->real_escape_string($data[17]) : '';

            // Bank details
            $b_ac_name = isset($data[18]) ? $conn->real_escape_string($data[18]) : '';
            $b_ifsc = isset($data[19]) ? $conn->real_escape_string($data[19]) : '';
            $pf_uan = isset($data[20]) ? $conn->real_escape_string($data[20]) : '';
            $esi_no = isset($data[21]) ? $conn->real_escape_string($data[21]) : '';

            // Insert into database
            $sql = "INSERT INTO staff_profile_tb (
                staff_id, staff_name, staff_initial, staff_dob, staff_gender, joined_date,
                unit_type, subject_specialization, designation, mobile_1, mobile_2, email_id,
                permanent_address, taluk, district, state, pincode, b_ac_name, b_ifsc, pf_uan, esi_no
            ) VALUES (
                '$staff_id', '$staff_name', '$staff_initial', '$staff_dob', '$staff_gender', '$joined_date',
                '$unit_type', '$subject_specialization', '$designation', '$mobile_1', '$mobile_2', '$email_id',
                '$permanent_address', '$taluk', '$district', '$state', '$pincode', '$b_ac_name', '$b_ifsc', '$pf_uan', '$esi_no'
            )";

            if ($conn->query($sql) === true) {
                $imported++;
            } else {
                $skipped++;
                $errors[] = "Row " . ($imported + $skipped) . ": " . $conn->error;
            }
        }

        fclose($handle);

        $message = "Import completed!<br>";
        $message .= "✓ Imported: <strong>$imported</strong> records<br>";
        $message .= "✗ Skipped: <strong>$skipped</strong> records<br>";
        if (!empty($errors)) {
            $message .= "<br><strong>Errors:</strong><br>";
            foreach (array_slice($errors, 0, 10) as $error) {
                $message .= "• $error<br>";
            }
            if (count($errors) > 10) {
                $message .= "... and " . (count($errors) - 10) . " more errors";
            }
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Smart CSV Import Tool</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        h2 { color: #333; }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }
        input[type="file"] {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            width: 100%;
            box-sizing: border-box;
        }
        button {
            background-color: #4CAF50;
            color: white;
            padding: 12px 30px;
            border: none;
            cursor: pointer;
            border-radius: 4px;
            font-size: 16px;
            width: 100%;
        }
        button:hover {
            background-color: #45a049;
        }
        .message {
            margin-top: 20px;
            padding: 15px;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            border-radius: 4px;
        }
        .message.error {
            background-color: #f8d7da;
            border-color: #f5c6cb;
            color: #721c24;
        }
        .info {
            background-color: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 4px;
        }
        .info strong {
            color: #0c5460;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>📊 Smart CSV Import Tool</h2>

        <div class="info">
            <strong>ℹ️ Note:</strong> This tool automatically maps your original CSV format to the database table.
            It extracts: Staff ID, Name, Initial, DOB, Gender, Joined Date, Department, Designation, Contact Info, and Address.
        </div>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="csv_file">Select Your CSV File:</label>
                <input type="file" name="csv_file" id="csv_file" accept=".csv" required>
            </div>

            <button type="submit">📥 Import CSV</button>
        </form>

        <?php if (isset($message)): ?>
            <div class="message <?php if (!empty($errors)) echo 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <hr style="margin-top: 30px; margin-bottom: 20px;">

        <h3>📋 CSV Format Expected:</h3>
        <p><strong>Your CSV should have columns in this order:</strong></p>
        <ol>
            <li>Staff ID (e.g., 10001)</li>
            <li>Blank column</li>
            <li>Staff Name</li>
            <li>Staff Initial</li>
            <li>Date of Birth (DD-MM-YYYY)</li>
            <li>Gender</li>
            <li>Joined Date (DD-MM-YYYY)</li>
            <li>Unit Type / Category</li>
            <li>Subject / Specialization</li>
            <li>Designation</li>
            <li>Mobile 1</li>
            <li>Mobile 2</li>
            <li>Email ID</li>
            <li>Permanent Address</li>
            <li>Taluk</li>
            <li>District</li>
            <li>State</li>
            <li>Pincode</li>
            <li>Bank Account Name</li>
            <li>Bank IFSC</li>
            <li>PF UAN</li>
            <li>ESI No</li>
        </ol>
    </div>
</body>
</html>
