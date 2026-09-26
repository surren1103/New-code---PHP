<?php

session_start();

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);

include('widget.php');

?>
<!DOCTYPE html>
<html>
<head>

    <meta charset="UTF-8">

    <title>CIS Firebase Browser Test</title>

</head>

<body>

<h2>CIS Firebase Browser Notification Test</h2>

<button id="enableNotifications">
    Enable Notifications
</button>

<p id="status">Waiting...</p>


<script type="module">

import { initializeApp }
    from "https://www.gstatic.com/firebasejs/12.17.1/firebase-app.js";

import {
    getMessaging,
    getToken,
    onMessage
}
    from "https://www.gstatic.com/firebasejs/12.17.1/firebase-messaging.js";


// =====================================================
// FIREBASE CONFIGURATION
// =====================================================

const firebaseConfig = {
  apiKey: "AIzaSyB_CgLwgPjqlRF_SaXVC6zpC9gh4NNJOsE",
  authDomain: "rit-notification.firebaseapp.com",
  projectId: "rit-notification",
  storageBucket: "rit-notification.firebasestorage.app",
  messagingSenderId: "484012903010",
  appId: "1:484012903010:web:ba10b1e600f02e51249f3b",
  measurementId: "G-22PF54KLFW"
};


// =====================================================
// INITIALIZE FIREBASE
// =====================================================

const app = initializeApp(firebaseConfig);

const messaging = getMessaging(app);


// =====================================================
// ENABLE NOTIFICATION BUTTON
// =====================================================

document
    .getElementById("enableNotifications")
    .addEventListener("click", async function () {

        const status =
            document.getElementById("status");


        try {

            status.innerHTML =
                "Requesting notification permission...";


            // =================================================
            // REQUEST BROWSER NOTIFICATION PERMISSION
            // =================================================

            const permission =
                await Notification.requestPermission();


            if (permission !== "granted") {

                status.innerHTML =
                    "❌ Notification permission was not granted.";

                return;
            }


            // =================================================
            // REGISTER FIREBASE SERVICE WORKER
            // =================================================

            const registration =
                await navigator.serviceWorker.register(
                    "/cis/firebase-messaging-sw.js"
                );


            console.log(
                "Firebase Service Worker registered:",
                registration
            );


            // =================================================
            // GET FCM TOKEN
            // =================================================

            const token =
                await getToken(
                    messaging,
                    {

                        // IMPORTANT:
                        // Put your real VAPID PUBLIC KEY here

                        vapidKey: "BJ-EeVFo5_j8pdN8ZYYMyp9GSm-3lulNu6HT2n9k20qiPm6HAi0bK-hq5dFWcMskn_qfZiVmRuDbv7q7JWuvVjY",

                        serviceWorkerRegistration:
                            registration

                    }
                );


            // =================================================
            // TOKEN GENERATED
            // =================================================

            if (token) {

                console.log("FCM TOKEN:");

                console.log(token);


                // =================================================
                // SEND TOKEN TO CIS PHP
                // =================================================

                const formData =
                    new FormData();


                formData.append(
                    "fcm_token",
                    token
                );


                const response =
                    await fetch(
                        "save_fcm_token.php",
                        {

                            method: "POST",

                            body: formData

                        }
                    );


                const result =
                    await response.json();


                console.log(
                    "PHP RESPONSE:"
                );

                console.log(result);


                // =================================================
                // TOKEN SAVED SUCCESSFULLY
                // =================================================

                if (result.status === true) {

                    status.innerHTML =
                        "✅ Notification enabled!<br><br>" +

                        "FCM token generated.<br>" +

                        "FCM token saved to CIS successfully.";

                }

                else {

                    status.innerHTML =
                        "❌ FCM token generated, " +
                        "but could not be saved.<br><br>" +

                        result.message;

                }

            }

            else {

                status.innerHTML =
                    "❌ FCM token was not generated.";

            }

        }

        catch (error) {

            console.error(error);


            status.innerHTML =
                "❌ Error: " +
                error.message;

        }

    });


// =====================================================
// FOREGROUND MESSAGE
// =====================================================

onMessage(
    messaging,
    function (payload) {

        console.log(
            "Foreground Firebase message:",
            payload
        );

    }
);

</script>

</body>
</html>