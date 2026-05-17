<?php
// ============================================================
// ParentPal - Google OAuth & Email (Gmail SMTP) Configuration
// ============================================================
//
// HOW TO FILL THIS IN:
// 1. smtp_user  = your Gmail address (e.g. yourname@gmail.com)
// 2. smtp_pass  = your 16-character Gmail App Password
//                 Get it from: myaccount.google.com/apppasswords
//                 Example: 'abcd efgh ijkl mnop'  (spaces are OK)
// 3. smtp_from  = same as smtp_user (your Gmail address)
//
// ============================================================

return [
    // ── Google OAuth ─────────────────────────────────────────
    'google_client_id'     => '73306993000-8scejeqbblo34g5vjrdsll90hghb9j64.apps.googleusercontent.com',
    'google_client_secret' => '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',
    'google_redirect_uri'  => 'http://localhost/ParentPal%20Maternal%20System/auth/google_callback.php',
    'app_url'              => 'http://localhost/ParentPal%20Maternal%20System',

    // ── Gmail SMTP ───────────────────────────────────────────
    'smtp_user'            => 'clarkdc05@gmail.com',
    'smtp_pass'            => 'ittf pssv phar cgjq',
    'smtp_from'            => 'clarkdc05@gmail.com',

    // Leave these as-is
    'smtp_host'            => 'smtp.gmail.com',
    'smtp_port'            => 587,
    'smtp_from_name'       => 'ParentPal',
];
