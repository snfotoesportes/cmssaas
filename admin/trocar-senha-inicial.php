<?php
/**
 * Entry-point de troca obrigatória de senha (primeiro acesso, ou após
 * o administrador redefinir a senha de alguém). Usa
 * requireLoginSemForcarTroca() de propósito — chamar requireLogin()
 * aqui criaria um loop de redirecionamento infinito.
 */

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/SenhaController.php';

AuthController::requireLoginSemForcarTroca();

// Se a senha já não é mais provisória, não há o que trocar aqui — manda pro painel.
if ( ! AuthController::precisaTrocarSenha() ) {
	header( 'Location: ' . BASE_URL . '/admin/painel' );
	exit;
}

$erros = array();

if ( $_SERVER['REQUEST_METHOD'] === 'POST' ) {
	$usuarioId = (int) AuthController::currentUser()['id'];
	$resultado = SenhaController::trocarSenhaInicial( $usuarioId );
	if ( $resultado['sucesso'] ) {
		AuthController::marcarSenhaTrocada();
		require_once __DIR__ . '/model/helpers.php';
		cms_flash_definir( 'success', 'Senha e PIN definidos com sucesso!' );
		header( 'Location: ' . BASE_URL . '/admin/painel' );
		exit;
	}
	$erros = $resultado['erros'];
}

require __DIR__ . '/views/senha/trocar-inicial.php';
