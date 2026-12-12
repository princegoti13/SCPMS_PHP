<?php
require_once __DIR__ . '/../includes/init.php';
logout_user('company');
set_flash('success', 'You have been logged out successfully.');
redirect(BASE_URL . 'company/login.php');
