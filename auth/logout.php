<?php
require __DIR__ . '/../includes/init.php';

// Logout hanya lewat POST + CSRF supaya tidak bisa dipicu dari link luar
if (is_post()) {
    verify_csrf();
    logout_user();
    flash('success', __('logout_success'));
}
redirect('auth/login.php');
