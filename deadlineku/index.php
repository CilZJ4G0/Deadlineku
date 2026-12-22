<?php
require __DIR__ . '/includes/fungsi.php';
header('Location: ' . (login_user() ? 'dashboard.php' : 'login.php'));
