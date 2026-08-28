<?php
/**
 * Entry-point de criação/edição do catálogo de Permissões.
 */

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/PermissaoController.php';
require_once __DIR__ . '/model/helpers.php';

AuthController::requireRole( array( ROLE_ADMIN ) ); // tela exclusiva do administrador, nunca controlada por permissão

$id   = cms_obter_id_da_url();
$item = $id ? PermissaoController::getForEdit( $id ) : null;
$erros = array();

if ( $_SERVER['REQUEST_METHOD'] === 'POST' ) {
	$resultado = PermissaoController::salvar( $id );
	if ( $resultado['sucesso'] ) {
		cms_flash_definir( 'success', $id ? 'Permissão atualizada com sucesso.' : 'Permissão criada com sucesso.' );
		header( 'Location: ' . BASE_URL . '/admin/permissoes' );
		exit;
	}
	$erros = $resultado['erros'];
	$item = $_POST;
	if ( $id ) {
		$item['id'] = $id;
	}
}

require __DIR__ . '/views/permissoes/form.php';
