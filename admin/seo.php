<?php
/**
 * Entry-point da tela "SEO do Site" — acordeão com dois painéis:
 * "Padrões de SEO & Analytics" (formulário único, registro id=1) e
 * "SEO por Página" (lista das 8 páginas fixas — edição em
 * admin/seo-paginas-form.php). Tela exclusiva do administrador.
 */

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/ConfiguracaoSeoController.php';
require_once __DIR__ . '/controllers/SeoPaginaController.php';
require_once __DIR__ . '/model/helpers.php';

AuthController::requireRole( array( ROLE_ADMIN ) );

$erros = array();
$salvo = false;

if ( $_SERVER['REQUEST_METHOD'] === 'POST' ) {
	$resultado = ConfiguracaoSeoController::salvarPadroes();
	$salvo = $resultado['sucesso'];
	$erros = $resultado['erros'];
}

$config = ConfiguracaoSeoController::getConfig();
if ( ! empty( $erros ) ) {
	// Reexibe o que a pessoa digitou (menos os arquivos), não o que já estava salvo.
	$config = array_merge( $config, $_POST );
}

$paginas = SeoPaginaController::getListData();

require __DIR__ . '/views/seo/form.php';
