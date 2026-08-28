<?php
/**
 * Entry-point da tela de token de recuperação de senha.
 * GET  -> valida o token e mostra o formulário com contagem regressiva.
 * POST -> valida de novo (token pode ter expirado nesse meio tempo) e,
 *         se tudo certo, grava a nova senha.
 */

require_once __DIR__ . '/controllers/SenhaController.php';

$token = trim( $_GET['token'] ?? $_POST['token'] ?? '' );

if ( $token === '' ) {
	header( 'Location: ' . BASE_URL . '/admin/recuperar-senha' );
	exit;
}

$erros = array();

if ( $_SERVER['REQUEST_METHOD'] === 'POST' ) {
	$novaSenha = (string) ( $_POST['nova_senha'] ?? '' );
	$confirmar = (string) ( $_POST['confirmar_senha'] ?? '' );

	$resultado = SenhaController::redefinirComToken( $token, $novaSenha, $confirmar );
	if ( $resultado['sucesso'] ) {
		header( 'Location: ' . BASE_URL . '/admin/entrar?senha_redefinida=1' );
		exit;
	}
	$erros = $resultado['erros'];
}

$dadosToken = SenhaController::validarToken( $token );

if ( ! $dadosToken ) {
	require __DIR__ . '/views/senha/recuperar-invalido.php';
	exit;
}

$segundosRestantes = $dadosToken['segundos_restantes'];

require __DIR__ . '/views/senha/recuperar-token.php';
