<?php
/**
 * Entry-point de login.
 * GET  -> mostra o formulário (view).
 * POST -> tenta autenticar via AuthController; sucesso redireciona ao painel
 *         (ou à troca obrigatória de senha, se ainda for provisória),
 *         falha reexibe o formulário com mensagem de erro.
 */
//ini_set('display_errors', 1);
//error_reporting(E_ALL);
require_once __DIR__ . '/controllers/AuthController.php';

// Já logado? Não faz sentido ver o formulário de novo.
if ( AuthController::isLoggedIn() ) {
	header( 'Location: ' . ( AuthController::precisaTrocarSenha() ? BASE_URL . '/admin/trocar-senha-inicial' : BASE_URL . '/admin/painel' ) );
	exit;
}

$erro = '';

if ( $_SERVER['REQUEST_METHOD'] === 'POST' ) {
	$email = trim( $_POST['email'] ?? '' );
	$senha = (string) ( $_POST['senha'] ?? '' );

	if ( $email === '' || $senha === '' ) {
		$erro = 'Preencha e-mail e senha.';
	} else {
		$resultado = AuthController::attemptLogin( $email, $senha );
		if ( $resultado['sucesso'] ) {
			header( 'Location: ' . ( AuthController::precisaTrocarSenha() ? BASE_URL . '/admin/trocar-senha-inicial' : BASE_URL . '/admin/painel' ) );
			exit;
		}
		$erro = $resultado['erro'];
	}
}

require __DIR__ . '/views/login.php';
