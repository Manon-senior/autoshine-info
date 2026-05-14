<?php
require_once 'includes/auth.php';
header('Location: ' . (isLoggedIn() ? '/products' : '/login'));
exit;
