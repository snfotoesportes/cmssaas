<?php
/**
 * Entry-point de Configurações de Contato (registro único). Tela exclusiva
 * do administrador — endereço, telefones, e-mails e redes sociais
 * institucionais. Formulário único, sem upload de arquivo.
 */

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/ConfiguracaoContatoController.php';
require_once __DIR__ . '/model/helpers.php';

AuthController::requireRole( array( ROLE_ADMIN ) );

$erros = array();
$salvo = false;

if ( $_SERVER['REQUEST_METHOD'] === 'POST' ) {
	$resultado = ConfiguracaoContatoController::salvarConfig();
	$salvo = $resultado['sucesso'];
	$erros = $resultado['erros'];
}

$config = ConfiguracaoContatoController::getConfig();
if ( ! empty( $erros ) ) {
	// Reexibe o que a pessoa digitou, não o que já estava salvo.
	$config = array_merge( $config, $_POST );
}

require __DIR__ . '/views/configuracoes-contato/form.php';
