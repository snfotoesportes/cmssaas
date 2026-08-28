<?php
/**
 * Entry-point do passo 1 da recuperação de senha (nome + PIN).
 * Em caso de identidade confirmada, redireciona direto para a URL
 * temporária com o token (gerada na hora — "tela dinâmica").
 */

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/SenhaController.php';

// Se já está logado e com senha em dia, não faz sentido estar aqui.
if ( AuthController::isLoggedIn() && ! AuthController::precisaTrocarSenha() ) {
	header( 'Location: ' . BASE_URL . '/admin/painel' );
	exit;
}

$erro = '';

if ( $_SERVER['REQUEST_METHOD'] === 'POST' ) {
	$nome = trim( $_POST['nome'] ?? '' );
	$pin  = trim( $_POST['pin'] ?? '' );

	if ( $nome === '' || $pin === '' ) {
		$erro = 'Preencha seu nome e o PIN de recuperação.';
	} else {
		$resultado = SenhaController::solicitarRecuperacao( $nome, $pin );
		if ( $resultado['status'] === 'ok' ) {
			header( 'Location: ' . $resultado['url'] );
			exit;
		}
		if ( $resultado['status'] === 'bloqueado' ) {
			$erro = 'Muitas tentativas de PIN incorretas. Aguarde alguns minutos e tente novamente.';
		} else {
			// Mensagem genérica de propósito: não confirma se o nome existe
			// ou se foi só o PIN que errou, para dificultar tentativas de
			// descobrir contas válidas por tentativa e erro.
			$erro = 'Não foi possível confirmar esses dados. Confira seu nome e o PIN e tente novamente.';
		}
	}
}

require __DIR__ . '/views/senha/recuperar-identidade.php';
