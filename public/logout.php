<?php
require __DIR__ . '/../src/bootstrap.php';
require_post_with_csrf();

$_SESSION = [];
session_regenerate_id(true);
flash('You are logged out.');
redirect('login.php');
