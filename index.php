<?php
require_once __DIR__ . '/includes/auth.php';

if (user_logged_in()) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
