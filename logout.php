<?php
require_once __DIR__ . '/includes/helpers.php';
$_SESSION = [];
session_destroy();
header('Location: ' . BASE_URL . '/login.php');
