<?php

include('widget.php');

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/vendor/autoload.php';

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;


// =====================================================
// FIREBASE SERVICE ACCOUNT
// =====================================================

$serviceAccountFile = __DIR__ . '/service-account.json';


// =====================================================
// CHECK SERVICE ACCOUNT FILE
// =====================================================

if (!file_exists($serviceAccountFile)) {

    die(
        '<h3 style="color:red;">❌ service-account.json not found</h3>'
    );
}


// =====================================================
// CREATE FIREBASE CONNECTION
// =====================================================

try {

    $factory = (new Factory)
        ->withServiceAccount($serviceAccountFile);

    $messaging = $factory->createMessaging();

}
catch (Throwable $e) {

    die(
        '<h3 style="color:red;">❌ Firebase connection failed</h3>' .
        '<pre>' .
        htmlspecialchars($e->getMessage()) .
        '</pre>'
    );
}


// =====================================================
// GET LATEST FCM TOKEN FROM DATABASE
// =====================================================

$query = "
    SELECT fcm_token
    FROM staff_fcm_tokens
    WHERE fcm_token IS NOT NULL
    AND fcm_token != ''
    ORDER BY id DESC
    LIMIT 1
";


$result = mysqli_query(
    $GLOBALS["__CIS_MYSQLI"],
    $query
);


if (!$result) {

    die(
        '<h3 style="color:red;">❌ Database query failed</h3>' .
        '<pre>' .
        htmlspecialchars(
            mysqli_error($GLOBALS["__CIS_MYSQLI"])
        ) .
        '</pre>'
    );
}


$row = mysqli_fetch_assoc($result);


if (!$row || empty($row['fcm_token'])) {

    die(
        '<h3 style="color:red;">❌ No FCM token found</h3>' .
        '<p>Please enable notifications from browser_test.php first.</p>'
    );
}


$fcmToken = $row['fcm_token'];


// =====================================================
// CREATE NOTIFICATION
// =====================================================

$notification = Notification::create(
    'CIS Test Notification',
    'Firebase notification is working successfully!'
);


// =====================================================
// CREATE CLOUD MESSAGE
// =====================================================

$message = CloudMessage::withTarget(
    'token',
    $fcmToken
)->withNotification(
    $notification
);


// =====================================================
// SEND NOTIFICATION
// =====================================================

try {

    $messaging->send($message);


    echo '<!DOCTYPE html>';

    echo '<html>';

    echo '<head>';

    echo '<meta charset="UTF-8">';

    echo '<title>CIS Firebase Notification Test</title>';

    echo '</head>';

    echo '<body>';


    echo '<h2 style="color:green;">';

    echo '✅ Notification sent successfully!';

    echo '</h2>';


    echo '<p>';

    echo 'Firebase has accepted the notification.';

    echo '</p>';


    echo '<p>';

    echo 'Now check the staff Chrome browser.';

    echo '</p>';


    echo '</body>';

    echo '</html>';

}
catch (Throwable $e) {

    echo '<!DOCTYPE html>';

    echo '<html>';

    echo '<head>';

    echo '<meta charset="UTF-8">';

    echo '<title>CIS Firebase Notification Test</title>';

    echo '</head>';

    echo '<body>';


    echo '<h2 style="color:red;">';

    echo '❌ Notification failed';

    echo '</h2>';


    echo '<pre>';

    echo htmlspecialchars(
        $e->getMessage()
    );

    echo '</pre>';


    echo '</body>';

    echo '</html>';
}

?>