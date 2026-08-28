<?php
/**
 * Entry-point de listagem de Usuários.
 */

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UsuarioController.php';
require_once __DIR__ . '/model/helpers.php';

AuthController::requireRole( array( ROLE_ADMIN ) ); // tela exclusiva do administrador, nunca controlada por permissão

$action = $_GET['action'] ?? '';
$id     = cms_obter_id_da_url() ?? 0;
$erroExclusao = '';

if ( $action !== '' && $id ) {
	AuthController::requireCsrfPost();
}

if ( $action === 'toggle' && $id ) {
	UsuarioController::alternarAtivo( $id );
	cms_flash_definir( 'success', 'Situação atualizada.' );
	header( 'Location: ' . BASE_URL . '/admin/usuarios' );
	exit;
}

if ( $action === 'desbloquear' && $id ) {
	UsuarioController::desbloquear( $id );
	cms_flash_definir( 'success', 'Usuário desbloqueado com sucesso.' );
	header( 'Location: ' . BASE_URL . '/admin/usuarios' );
	exit;
}

if ( $action === 'delete' && $id ) {
	$usuarioLogadoId = (int) ( AuthController::currentUser()['id'] ?? 0 );
	$resultado = UsuarioController::excluir( $id, $usuarioLogadoId );
	if ( $resultado['sucesso'] ) {
		cms_flash_definir( 'success', 'Usuário excluído com sucesso.' );
		header( 'Location: ' . BASE_URL . '/admin/usuarios' );
		exit;
	}
	$erroExclusao = $resultado['erro'];
}

$itens = UsuarioController::getListData();

require __DIR__ . '/views/usuarios/list.php';
