<?php
// Phase 4C regression probe: spot-check the 9 HR/recruitment root files for
// parse errors via a simulated GET + session. Read-only rendering only.
// Each file is included in its own child process (via php -r) so that one
// file's fatal error cannot abort the check of the others.
chdir('/var/www/html');

$files = [
    'hr_interview.php', 'job_dashboard.php', 'offer_accept.php', 'offer_letter.php',
    'resume_confirm.php', 'resume_temp.php', 'technical_schedule.php',
    'technical_selection.php', 'written_report.php',
];

$failed = [];
foreach ($files as $f) {
    $script = 'session_start(); $_SESSION["empusername_login"]="regress"; $_SERVER["REQUEST_METHOD"]="GET"; include "' . $f . '";';
    $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = proc_open(['php', '-r', $script], $descriptors, $pipes, '/var/www/html');
    $out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);
    if (stripos($out, 'parse error') !== false) {
        $failed[] = $f;
    }
}

if (empty($failed)) {
    echo 'OK';
} else {
    echo 'FAIL:' . implode(',', $failed);
}
