<?php
// app/config/google.php — Google OAuth 2.0 Credentials
//
// How to set up Google Login:
// 1. Go to Google Cloud Console: https://console.cloud.google.com/apis/credentials
// 2. Create a project and configure the "OAuth consent screen".
// 3. Create Credentials > "OAuth client ID" (Application type: Web application).
// 4. Set "Authorized redirect URIs" to:
//    http://localhost/Syncora/public/auth/google/callback
// 5. Replace the placeholder values below with your credentials.

return [
    'client_id'     => getenv('GOOGLE_CLIENT_ID') ?: 'YOUR_GOOGLE_CLIENT_ID',
    'client_secret' => getenv('GOOGLE_CLIENT_SECRET') ?: 'YOUR_GOOGLE_CLIENT_SECRET',
];

