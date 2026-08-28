<?php
/**
 * Entry-point de listagem do catálogo de Permissões.
 */

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/PermissaoController.php';
require_once __DIR__ . '/model/helpers.php';

AuthController::requireRole( array( ROLE_ADMIN ) ); // tela exclusiva do administrador, nunca controlada por permissão

$action = $_GET['action'] ?? '';
$id     = cms_obter_id_da_url() ?? 0;

if ( $action !== '' && $id ) {
	AuthController::requireCsrfPost();
}

if ( $action === 'delete' && $id ) {
	PermissaoController::excluir( $id );
	cms_flash_definir( 'success', 'Permissão excluída com sucesso.' );
	header( 'Location: ' . BASE_URL . '/admin/permissoes' );
	exit;
}

$itens = PermissaoController::getListData();

require __DIR__ . '/views/permissoes/list.php';
