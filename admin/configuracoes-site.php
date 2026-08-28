<?php
/**
 * Entry-point de Configurações do Site (registro único). Tela exclusiva do
 * administrador — controla identidade visual, comportamento do site
 * público e a execução de migrations pendentes no banco.
 *
 * Três formulários independentes na mesma página (acordeão): Identidade do
 * Site, Página Temporária e Banco de Dados de Produção. Cada um faz seu
 * próprio POST com um campo oculto "formulario" indicando qual seção
 * tratar — só essa seção é processada, as outras ficam intocadas.
 */

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/ConfiguracaoSiteController.php';
require_once __DIR__ . '/controllers/MigracaoController.php';
require_once __DIR__ . '/model/helpers.php';

AuthController::requireRole( array( ROLE_ADMIN ) );

$erros = array();
$salvo = false;
$formularioEnviado = '';
$painelAberto = 'identidade';
$migracoesResultado = null;

if ( $_SERVER['REQUEST_METHOD'] === 'POST' ) {
	$formularioEnviado = $_POST['formulario'] ?? '';

	if ( $formularioEnviado === 'identidade' ) {
		$painelAberto = 'identidade';
		$resultado = ConfiguracaoSiteController::salvarIdentidade();
		$salvo = $resultado['sucesso'];
		$erros = $resultado['erros'];
	} elseif ( $formularioEnviado === 'pagina_temporaria' ) {
		$painelAberto = 'pagina-temporaria';
		$resultado = ConfiguracaoSiteController::salvarPaginaTemporaria();
		$salvo = $resultado['sucesso'];
		$erros = $resultado['erros'];
	} elseif ( $formularioEnviado === 'migrations' ) {
		$painelAberto = 'migrations';
		// Ação sensível (roda SQL enviado direto no banco) — CSRF explícito
		// aqui, mesmo os outros dois formulários desta página não exigindo.
		AuthController::requireCsrfPost();
		$migracoesResultado = MigracaoController::receberEExecutar();
	}
}

$config = ConfiguracaoSiteController::getConfig();
if ( ! empty( $erros ) ) {
	// Reexibe o que a pessoa digitou (menos os arquivos), não o que já estava salvo.
	$config = array_merge( $config, $_POST );
}

$migracoesHistorico = MigracaoController::historico();

require __DIR__ . '/views/configuracoes-site/form.php';
