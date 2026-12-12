<?php
require_once __DIR__ . '/../includes/init.php';
logout_user('student');
set_flash('success', 'You have been logged out successfully.');
redirect(BASE_URL . 'student/login.php');
