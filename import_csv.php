<?php
// Database connection
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'cisapp';

$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8");

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    $filename = $_FILES['csv_file']['name'];

    // Validate file type
    if (pathinfo($filename, PATHINFO_EXTENSION) != 'csv') {
        die("Please upload a CSV file only!");
    }

    // Open the CSV file
    if (($handle = fopen($file, 'r')) !== false) {
        $header = fgetcsv($handle);
        $imported = 0;
        $skipped = 0;
        $errors = array();

        while (($data = fgetcsv($handle)) !== false) {
            // Skip empty rows
            if (empty(array_filter($data))) {
                $skipped++;
                continue;
            }

            // Create associative array from header and data
            $row = array_combine($header, $data);

            // Prepare data for insertion
            $id = isset($row['id']) && $row['id'] != '' ? intval($row['id']) : 'NULL';
            $staff_id_temp = isset($row['staff_id_temp']) ? $conn->real_escape_string($row['staff_id_temp']) : '';
            $staff_id = isset($row['staff_id']) ? $conn->real_escape_string($row['staff_id']) : '';
            $joined_date = isset($row['joined_date']) && $row['joined_date'] != '' ? $conn->real_escape_string($row['joined_date']) : '0000-00-00';
            $staff_name = isset($row['staff_name']) ? $conn->real_escape_string($row['staff_name']) : '';
            $staff_initial = isset($row['staff_initial']) ? $conn->real_escape_string($row['staff_initial']) : '';
            $staff_title = isset($row['staff_title']) ? $conn->real_escape_string($row['staff_title']) : '';
            $staff_photo = isset($row['staff_photo']) ? $conn->real_escape_string($row['staff_photo']) : '';
            $staff_gender = isset($row['staff_gender']) ? $conn->real_escape_string($row['staff_gender']) : '';
            $staff_dob = isset($row['staff_dob']) && $row['staff_dob'] != '' ? $conn->real_escape_string($row['staff_dob']) : '0000-00-00';
            $staff_bg = isset($row['staff_bg']) ? $conn->real_escape_string($row['staff_bg']) : '';
            $staff_religion = isset($row['staff_religion']) ? $conn->real_escape_string($row['staff_religion']) : '';
            $atten_auth = isset($row['atten_auth']) ? intval($row['atten_auth']) : 0;
            $staff_community = isset($row['staff_community']) ? $conn->real_escape_string($row['staff_community']) : '';
            $staff_caste = isset($row['staff_caste']) ? $conn->real_escape_string($row['staff_caste']) : '';
            $marital_status = isset($row['marital_status']) ? $conn->real_escape_string($row['marital_status']) : '';
            $father_name = isset($row['father_name']) ? $conn->real_escape_string($row['father_name']) : '';
            $spouse_name = isset($row['spouse_name']) ? $conn->real_escape_string($row['spouse_name']) : '';
            $mobile_1 = isset($row['mobile_1']) ? $conn->real_escape_string($row['mobile_1']) : '';
            $mobile_2 = isset($row['mobile_2']) ? $conn->real_escape_string($row['mobile_2']) : '';
            $landline_no = isset($row['landline_no']) ? $conn->real_escape_string($row['landline_no']) : '';
            $email_id = isset($row['email_id']) ? $conn->real_escape_string($row['email_id']) : '';
            $permanent_address = isset($row['permanent_address']) ? $conn->real_escape_string($row['permanent_address']) : '';
            $door_no = isset($row['door_no']) ? $conn->real_escape_string($row['door_no']) : '';
            $street = isset($row['street']) ? $conn->real_escape_string($row['street']) : '';
            $post = isset($row['post']) ? $conn->real_escape_string($row['post']) : '';
            $taluk = isset($row['taluk']) ? $conn->real_escape_string($row['taluk']) : '';
            $district = isset($row['district']) ? $conn->real_escape_string($row['district']) : '';
            $state = isset($row['state']) ? $conn->real_escape_string($row['state']) : '';
            $country = isset($row['country']) ? $conn->real_escape_string($row['country']) : '';
            $pincode = isset($row['pincode']) ? $conn->real_escape_string($row['pincode']) : '';
            $communication_address = isset($row['communication_address']) ? $conn->real_escape_string($row['communication_address']) : '';
            $quarters_date = isset($row['quarters_date']) && $row['quarters_date'] != '' ? $conn->real_escape_string($row['quarters_date']) : '0000-00-00';
            $c_door_no = isset($row['c_door_no']) ? $conn->real_escape_string($row['c_door_no']) : '';
            $c_street = isset($row['c_street']) ? $conn->real_escape_string($row['c_street']) : '';
            $c_post = isset($row['c_post']) ? $conn->real_escape_string($row['c_post']) : '';
            $c_taluk = isset($row['c_taluk']) ? $conn->real_escape_string($row['c_taluk']) : '';
            $c_district = isset($row['c_district']) ? $conn->real_escape_string($row['c_district']) : '';
            $c_state = isset($row['c_state']) ? $conn->real_escape_string($row['c_state']) : '';
            $c_country = isset($row['c_country']) ? $conn->real_escape_string($row['c_country']) : '';
            $c_pincode = isset($row['c_pincode']) ? $conn->real_escape_string($row['c_pincode']) : '';
            $appoi_order_no = isset($row['appoi_order_no']) ? $conn->real_escape_string($row['appoi_order_no']) : '';
            $appoi_order_date = isset($row['appoi_order_date']) && $row['appoi_order_date'] != '' ? $conn->real_escape_string($row['appoi_order_date']) : '0000-00-00';
            $pre_app_no = isset($row['pre_app_no']) ? $conn->real_escape_string($row['pre_app_no']) : '';
            $pre_reliv_no = isset($row['pre_reliv_no']) ? $conn->real_escape_string($row['pre_reliv_no']) : '';
            $pre_exp_no = isset($row['pre_exp_no']) ? $conn->real_escape_string($row['pre_exp_no']) : '';
            $releaving_date = isset($row['releaving_date']) && $row['releaving_date'] != '' ? $conn->real_escape_string($row['releaving_date']) : '0000-00-00';
            $releaving_info = isset($row['releaving_info']) ? $conn->real_escape_string($row['releaving_info']) : '';
            $releaving_attachment = isset($row['releaving_attachment']) ? $conn->real_escape_string($row['releaving_attachment']) : '';
            $unit_type = isset($row['unit_type']) ? $conn->real_escape_string($row['unit_type']) : '';
            $subject_specialization = isset($row['subject_specialization']) ? $conn->real_escape_string($row['subject_specialization']) : '';
            $experience = isset($row['experience']) ? $conn->real_escape_string($row['experience']) : '';
            $job_category = isset($row['job_category']) ? $conn->real_escape_string($row['job_category']) : '';
            $class_type = isset($row['class_type']) ? $conn->real_escape_string($row['class_type']) : '';
            $designation = isset($row['designation']) ? $conn->real_escape_string($row['designation']) : '';
            $job_type = isset($row['job_type']) ? $conn->real_escape_string($row['job_type']) : '';
            $pf_calculate = isset($row['pf_calculate']) ? intval($row['pf_calculate']) : 0;
            $prof_tax = isset($row['prof_tax']) ? $conn->real_escape_string($row['prof_tax']) : '';
            $salary_1 = isset($row['salary_1']) ? $conn->real_escape_string($row['salary_1']) : '';
            $salary = isset($row['salary']) ? $conn->real_escape_string($row['salary']) : '';
            $b_ac_no = isset($row['b_ac_no']) ? $conn->real_escape_string($row['b_ac_no']) : '';
            $b_ac_name = isset($row['b_ac_name']) ? $conn->real_escape_string($row['b_ac_name']) : '';
            $b_name = isset($row['b_name']) ? $conn->real_escape_string($row['b_name']) : '';
            $b_branch = isset($row['b_branch']) ? $conn->real_escape_string($row['b_branch']) : '';
            $b_ifsc = isset($row['b_ifsc']) ? $conn->real_escape_string($row['b_ifsc']) : '';
            $pan_no = isset($row['pan_no']) ? $conn->real_escape_string($row['pan_no']) : '';
            $pf_ac_no = isset($row['pf_ac_no']) ? $conn->real_escape_string($row['pf_ac_no']) : '';
            $pf_uan = isset($row['pf_uan']) ? $conn->real_escape_string($row['pf_uan']) : '';
            $esi_no = isset($row['esi_no']) ? $conn->real_escape_string($row['esi_no']) : '';
            $ug_reg_no = isset($row['ug_reg_no']) ? $conn->real_escape_string($row['ug_reg_no']) : '';
            $ug_reg_date = isset($row['ug_reg_date']) && $row['ug_reg_date'] != '' ? $conn->real_escape_string($row['ug_reg_date']) : '0000-00-00';
            $ug_dental_council = isset($row['ug_dental_council']) ? $conn->real_escape_string($row['ug_dental_council']) : '';
            $pg_reg_no = isset($row['pg_reg_no']) ? $conn->real_escape_string($row['pg_reg_no']) : '';
            $pg_reg_date = isset($row['pg_reg_date']) && $row['pg_reg_date'] != '' ? $conn->real_escape_string($row['pg_reg_date']) : '0000-00-00';
            $pg_dental_council = isset($row['pg_dental_council']) ? $conn->real_escape_string($row['pg_dental_council']) : '';
            $reg_validity = isset($row['reg_validity']) && $row['reg_validity'] != '' ? $conn->real_escape_string($row['reg_validity']) : '0000-00-00';
            $aadhar_no = isset($row['aadhar_no']) ? $conn->real_escape_string($row['aadhar_no']) : '';
            $passport_no = isset($row['passport_no']) ? $conn->real_escape_string($row['passport_no']) : '';
            $driving_lic = isset($row['driving_lic']) ? $conn->real_escape_string($row['driving_lic']) : '';
            $voter_id = isset($row['voter_id']) ? $conn->real_escape_string($row['voter_id']) : '';
            $eb_proof = isset($row['eb_proof']) ? $conn->real_escape_string($row['eb_proof']) : '';
            $rental_agree = isset($row['rental_agree']) ? $conn->real_escape_string($row['rental_agree']) : '';
            $pan_card = isset($row['pan_card']) ? $conn->real_escape_string($row['pan_card']) : '';
            $pvt_clinic_name = isset($row['pvt_clinic_name']) ? $conn->real_escape_string($row['pvt_clinic_name']) : '';
            $pvt_clinic_city = isset($row['pvt_clinic_city']) ? $conn->real_escape_string($row['pvt_clinic_city']) : '';
            $pvt_clinic_remarks = isset($row['pvt_clinic_remarks']) ? $conn->real_escape_string($row['pvt_clinic_remarks']) : '';
            $student_enable = isset($row['student_enable']) ? intval($row['student_enable']) : 1;
            $payroll_type = isset($row['payroll_type']) ? $conn->real_escape_string($row['payroll_type']) : '';
            $att_category = isset($row['att_category']) ? $conn->real_escape_string($row['att_category']) : '';
            $extra_curricular = isset($row['extra_curricular']) ? $conn->real_escape_string($row['extra_curricular']) : '';
            $extra_skills = isset($row['extra_skills']) ? $conn->real_escape_string($row['extra_skills']) : '';
            $area_interest = isset($row['area_interest']) ? $conn->real_escape_string($row['area_interest']) : '';
            $area_interests = isset($row['area_interests']) ? $conn->real_escape_string($row['area_interests']) : '';
            $language_known = isset($row['language_known']) ? $conn->real_escape_string($row['language_known']) : '';
            $reg_no = isset($row['reg_no']) ? $conn->real_escape_string($row['reg_no']) : '';
            $reg_date = isset($row['reg_date']) && $row['reg_date'] != '' ? $conn->real_escape_string($row['reg_date']) : '0000-00-00';
            $dental_council = isset($row['dental_council']) ? $conn->real_escape_string($row['dental_council']) : '';
            $address_proof = isset($row['address_proof']) ? $conn->real_escape_string($row['address_proof']) : '';
            $address_proof_id = isset($row['address_proof_id']) ? $conn->real_escape_string($row['address_proof_id']) : '';
            $identity_proof = isset($row['identity_proof']) ? $conn->real_escape_string($row['identity_proof']) : '';
            $identity_proof_id = isset($row['identity_proof_id']) ? $conn->real_escape_string($row['identity_proof_id']) : '';
            $a_password = isset($row['a_password']) ? $conn->real_escape_string($row['a_password']) : '';
            $temp_password = isset($row['temp_password']) ? $conn->real_escape_string($row['temp_password']) : '';
            $a_pin = isset($row['a_pin']) ? $conn->real_escape_string($row['a_pin']) : '';
            $staff_profile = isset($row['staff_profile']) ? $conn->real_escape_string($row['staff_profile']) : '';
            $pin_change_date = isset($row['pin_change_date']) && $row['pin_change_date'] != '' ? $conn->real_escape_string($row['pin_change_date']) : current_timestamp();
            $created_dt = isset($row['created_dt']) && $row['created_dt'] != '' ? $conn->real_escape_string($row['created_dt']) : current_timestamp();
            $created_ip = isset($row['created_ip']) ? $conn->real_escape_string($row['created_ip']) : '';
            $created_by = isset($row['created_by']) ? $conn->real_escape_string($row['created_by']) : '';
            $updated_dt = isset($row['updated_dt']) && $row['updated_dt'] != '' ? $conn->real_escape_string($row['updated_dt']) : '0000-00-00 00:00:00';
            $updated_ip = isset($row['updated_ip']) ? $conn->real_escape_string($row['updated_ip']) : '';
            $updated_by = isset($row['updated_by']) ? $conn->real_escape_string($row['updated_by']) : '';
            $del = isset($row['del']) ? intval($row['del']) : 1;

            // Insert into database
            $sql = "INSERT INTO staff_profile_tb VALUES (
                $id, '$staff_id_temp', '$staff_id', '$joined_date', '$staff_name', '$staff_initial', '$staff_title', '$staff_photo',
                '$staff_gender', '$staff_dob', '$staff_bg', '$staff_religion', $atten_auth, '$staff_community', '$staff_caste',
                '$marital_status', '$father_name', '$spouse_name', '$mobile_1', '$mobile_2', '$landline_no', '$email_id',
                '$permanent_address', '$door_no', '$street', '$post', '$taluk', '$district', '$state', '$country', '$pincode',
                '$communication_address', '$quarters_date', '$c_door_no', '$c_street', '$c_post', '$c_taluk', '$c_district',
                '$c_state', '$c_country', '$c_pincode', '$appoi_order_no', '$appoi_order_date', '$pre_app_no', '$pre_reliv_no',
                '$pre_exp_no', '$releaving_date', '$releaving_info', '$releaving_attachment', '$unit_type', '$subject_specialization',
                '$experience', '$job_category', '$class_type', '$designation', '$job_type', $pf_calculate, '$prof_tax', '$salary_1',
                '$salary', '$b_ac_no', '$b_ac_name', '$b_name', '$b_branch', '$b_ifsc', '$pan_no', '$pf_ac_no', '$pf_uan',
                '$esi_no', '$ug_reg_no', '$ug_reg_date', '$ug_dental_council', '$pg_reg_no', '$pg_reg_date', '$pg_dental_council',
                '$reg_validity', '$aadhar_no', '$passport_no', '$driving_lic', '$voter_id', '$eb_proof', '$rental_agree', '$pan_card',
                '$pvt_clinic_name', '$pvt_clinic_city', '$pvt_clinic_remarks', $student_enable, '$payroll_type', '$att_category',
                '$extra_curricular', '$extra_skills', '$area_interest', '$area_interests', '$language_known', '$reg_no', '$reg_date',
                '$dental_council', '$address_proof', '$address_proof_id', '$identity_proof', '$identity_proof_id', '$a_password',
                '$temp_password', '$a_pin', '$staff_profile', '$pin_change_date', '$created_dt', '$created_ip', '$created_by',
                '$updated_dt', '$updated_ip', '$updated_by', $del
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
    <title>CSV Import Tool</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        .container { max-width: 600px; margin: 0 auto; }
        .form-group { margin-bottom: 15px; }
        input[type="file"] { padding: 10px; }
        button { background-color: #4CAF50; color: white; padding: 10px 20px; border: none; cursor: pointer; }
        button:hover { background-color: #45a049; }
        .message { margin-top: 20px; padding: 15px; background-color: #d4edda; border: 1px solid #c3e6cb; color: #155724; border-radius: 4px; }
        .error { background-color: #f8d7da; border-color: #f5c6cb; color: #721c24; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Import CSV to Staff Profile Table</h2>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="csv_file">Select CSV File:</label><br><br>
                <input type="file" name="csv_file" id="csv_file" accept=".csv" required>
            </div>

            <button type="submit">Import CSV</button>
        </form>

        <?php if (isset($message)): ?>
            <div class="message <?php if (!empty($errors)) echo 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <hr>
        <h3>Instructions:</h3>
        <ol>
            <li>Export your CSV file from phpMyAdmin with the correct column structure</li>
            <li>Or use the sample format provided</li>
            <li>Select the CSV file above</li>
            <li>Click "Import CSV"</li>
            <li>Check the results</li>
        </ol>
    </div>
</body>
</html>
