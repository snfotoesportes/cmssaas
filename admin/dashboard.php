<?php
/**
 * Painel pós-login. Acesso: administrador ou editor (o conteúdo dentro da
 * view muda conforme o papel). Páginas de CRUD de um futuro módulo
 * exclusivo de editor devem usar AuthController::requirePermission('chave')
 * sozinho quando não forem exclusivas de administrador.
 */

require_once __DIR__ . '/controllers/AuthController.php';

AuthController::requireRole( array( ROLE_ADMIN, ROLE_EDITOR ) );

$usuario = AuthController::currentUser();

require __DIR__ . '/views/dashboard.php';
