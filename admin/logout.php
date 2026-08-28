<?php
require_once __DIR__ . '/controllers/AuthController.php';
AuthController::logout();
header( 'Location: ' . BASE_URL . '/admin/entrar' );
exit;
