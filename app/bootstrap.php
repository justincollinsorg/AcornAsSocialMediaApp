<?php
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/lib/Storage.php';
require_once __DIR__ . '/lib/Auth.php';
require_once __DIR__ . '/lib/Post.php';
require_once __DIR__ . '/lib/Signal.php';
require_once __DIR__ . '/lib/Collections.php';
