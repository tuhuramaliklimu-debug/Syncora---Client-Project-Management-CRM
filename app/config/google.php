<?php
// app/config/google.php — Google OAuth 2.0 Credentials
//
// Credentials are loaded from the ROOT/.env file (never hardcoded here).
// See .env.example for setup instructions.
//
// How to set up Google Login:
// 1. Go to Google Cloud Console: https://console.cloud.google.com/apis/credentials
// 2. Create a project and configure the "OAuth consent screen".
// 3. Create Credentials > "OAuth client ID" (Application type: Web application).
// 4. Set "Authorized redirect URIs" to:
//    http://localhost/Syncora/public/auth/google/callback
// 5. Add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET to your .env file.

return [
    'client_id'     => getenv('GOOGLE_CLIENT_ID')     ?: '',
    'client_secret' => getenv('GOOGLE_CLIENT_SECRET') ?: '',
];

