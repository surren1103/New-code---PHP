<?php

require __DIR__ . '/vendor/autoload.php';

use Kreait\Firebase\Factory;

echo "<h3>Firebase Connection Test</h3>";

try {

    $factory = (new Factory)
        ->withServiceAccount(__DIR__ . '/firebase/service-account.json');

    $auth = $factory->createAuth();

    echo "<p style='color:green;'>
            ✅ Firebase connection successful!
          </p>";

    echo "<p>Firebase Authentication service is ready.</p>";

} catch (Throwable $e) {

    echo "<p style='color:red;'>
            ❌ Firebase connection failed!
          </p>";

    echo "<pre>";
    echo htmlspecialchars($e->getMessage());
    echo "</pre>";
}