<?php
/**
 * Entry-point de edição de uma linha de "SEO por Página" — as 8 páginas
 * fixas do site, seedadas pela migration 022. Sem criação/exclusão: só
 * edição de um id existente.
 */

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/SeoPaginaController.php';
require_once __DIR__ . '/model/helpers.php';

AuthController::requireRole( array( ROLE_ADMIN ) );

$id   = cms_obter_id_da_url();
$item = $id ? SeoPaginaController::getForEdit( $id ) : null;

if ( ! $item ) {
	cms_flash_definir( 'error', 'Página não encontrada.' );
	header( 'Location: ' . BASE_URL . '/admin/seo' );
	exit;
}

$erros = array();

if ( $_SERVER['REQUEST_METHOD'] === 'POST' ) {
	$resultado = SeoPaginaController::salvar( $id );
	if ( $resultado['sucesso'] ) {
		cms_flash_definir( 'success', 'SEO da página atualizado com sucesso.' );
		header( 'Location: ' . BASE_URL . '/admin/seo' );
		exit;
	}
	$erros = $resultado['erros'];
	// Mantém na tela os valores digitados, mesmo se a validação falhar.
	$item = array_merge( $item, $_POST );
}

require __DIR__ . '/views/seo/pagina-form.php';
