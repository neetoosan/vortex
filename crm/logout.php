<?php
require __DIR__ . '/app/bootstrap.php';
start_session();
if (is_post()) {
    check_csrf();
    $_SESSION = [];
    session_destroy();
}
redirect('login.php');
