<?php
require_once '../includes/session.php';

unset($_SESSION['admin_id']);
session_destroy();

header('Location: login.php');
exit;
