<?php
/**
 * Entry-point de criação/edição de Usuários (com atribuição de permissões).
 */

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UsuarioController.php';
require_once __DIR__ . '/controllers/PermissaoController.php';
require_once __DIR__ . '/model/helpers.php';

AuthController::requireRole( array( ROLE_ADMIN ) ); // tela exclusiva do administrador, nunca controlada por permissão

$id   = cms_obter_id_da_url();
$item = $id ? UsuarioController::getForEdit( $id ) : null;
$erros = array();

if ( $_SERVER['REQUEST_METHOD'] === 'POST' ) {
	$resultado = UsuarioController::salvar( $id );
	if ( $resultado['sucesso'] ) {
		cms_flash_definir( 'success', $id ? 'Usuário atualizado com sucesso.' : 'Usuário criado com sucesso.' );
		header( 'Location: ' . BASE_URL . '/admin/usuarios' );
		exit;
	}
	$erros = $resultado['erros'];
	$item = $_POST;
	if ( $id ) {
		$item['id'] = $id;
	}
}

// 'usuarios' fica fora da lista de checkboxes: a tela de Usuários agora
// é exclusiva do administrador, então conceder essa permissão a um
// editor não teria nenhum efeito.
$catalogoPermissoes = array_values( array_filter(
	PermissaoController::getListData(),
	fn( $p ) => $p['chave'] !== 'usuarios'
) );

require __DIR__ . '/views/usuarios/form.php';
