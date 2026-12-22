<?php
require __DIR__ . '/includes/fungsi.php';
$_SESSION = [];
session_destroy();
header('Location: login.php');
