<?php
// logout.php
session_start();
require_once 'config/database.php';
require_once 'classes/Auth.php';

Auth::logout();
header('Location: login.php');
exit;
