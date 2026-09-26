importScripts(
    'https://www.gstatic.com/firebasejs/12.17.1/firebase-app-compat.js'
);

importScripts(
    'https://www.gstatic.com/firebasejs/12.17.1/firebase-messaging-compat.js'
);

const firebaseConfig = {
  apiKey: "AIzaSyB_CgLwgPjqlRF_SaXVC6zpC9gh4NNJOsE",
  authDomain: "rit-notification.firebaseapp.com",
  projectId: "rit-notification",
  storageBucket: "rit-notification.firebasestorage.app",
  messagingSenderId: "484012903010",
  appId: "1:484012903010:web:ba10b1e600f02e51249f3b",
  measurementId: "G-22PF54KLFW"
};

firebase.initializeApp(firebaseConfig);

const messaging = firebase.messaging();

messaging.onBackgroundMessage(function(payload) {

    console.log(
        '[firebase-messaging-sw.js] Background message:',
        payload
    );

    const notificationTitle =
        payload.notification?.title || 'CIS Notification';

    const notificationOptions = {
        body: payload.notification?.body || 'New notification'
    };

    self.registration.showNotification(
        notificationTitle,
        notificationOptions
    );
});