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
    'client_id'     => getenv('GOOGLE_CLIENT_ID') ?: '933873087753-sbegv7103n7cs5fuedk3vlj72c9e486c.apps.googleusercontent.com',
    'client_secret' => getenv('GOOGLE_CLIENT_SECRET') ?: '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',
];

