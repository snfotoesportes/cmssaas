<?php
/**
 * Entry-point de "Meu Perfil" — qualquer usuário logado (administrador
 * ou editor) pode editar os próprios dados de contato, foto, nome
 * público e PIN por aqui. Nunca papel, ativo, permissões ou senha.
 */

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/PerfilController.php';

AuthController::requireLogin();

$usuarioId = (int) AuthController::currentUser()['id'];
$erros = array();
$sucesso = false;

if ( $_SERVER['REQUEST_METHOD'] === 'POST' ) {
	$resultado = PerfilController::salvar( $usuarioId );
	if ( $resultado['sucesso'] ) {
		// Nome/apelido/e-mail podem ter mudado — atualiza a sessão pra
		// refletir na hora, sem precisar logar de novo.
		$_SESSION['user_nome']    = trim( $_POST['nome'] ?? $_SESSION['user_nome'] );
		$_SESSION['user_apelido'] = trim( $_POST['apelido'] ?? '' ) ?: null;
		$_SESSION['user_email']   = trim( $_POST['email'] ?? $_SESSION['user_email'] );
		$sucesso = true;
	} else {
		$erros = $resultado['erros'];
	}
}

$item = PerfilController::getPerfil( $usuarioId );

require __DIR__ . '/views/perfil/form.php';
