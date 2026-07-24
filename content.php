<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

// Redirect based on role
if ($_SESSION['role'] === 'teacher') {
    redirect('teacher/manage_content.php');
} else {
    redirect('student/my_content.php');
}