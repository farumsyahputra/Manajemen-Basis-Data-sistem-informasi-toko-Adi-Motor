<?php
define('AUTH_SKIP_LOGIN_CHECK', true);
require_once __DIR__ . '/config/auth.php';

auth_destroy_session();
redirect('login.php');
