<?php
/**
 * /logout.php
 * Página de Logout
 */

session_start();

require_once 'controllers/con_auth.php';

$authController = new AuthController();
$authController->logout();
?>