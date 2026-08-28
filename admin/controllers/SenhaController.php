<?php
/**
 * SenhaController — troca de senha obrigatória no primeiro acesso
 * (onde o PIN de recuperação também é definido) e fluxo de
 * recuperação de senha por nome + PIN (sem depender de e-mail).
 */

require_once __DIR__ . '/../model/UserModel.php';
require_once __DIR__ . '/../model/ResetSenhaModel.php';
require_once __DIR__ . '/../model/helpers.php';

class SenhaController {

	/**
	 * Processa a troca obrigatória de senha do usuário logado
	 * (primeiro acesso, ou depois de o administrador redefinir a senha
	 * dele). Também define/redefine o PIN de recuperação nesse mesmo
	 * passo — é o único momento em que o próprio usuário pode gravá-lo.
	 */
	public static function trocarSenhaInicial( int $usuarioId ): array {
		$novaSenha = (string) ( $_POST['nova_senha'] ?? '' );
		$confirmar = (string) ( $_POST['confirmar_senha'] ?? '' );
		$pin       = (string) ( $_POST['pin'] ?? '' );
		$confirmarPin = (string) ( $_POST['confirmar_pin'] ?? '' );

		$erros = cms_senha_forte( $novaSenha );
		if ( $novaSenha !== $confirmar ) {
			$erros[] = 'As senhas digitadas não são iguais.';
		}

		$erros = array_merge( $erros, cms_pin_valido( $pin ) );
		if ( $pin !== $confirmarPin ) {
			$erros[] = 'Os PINs digitados não são iguais.';
		}

		if ( ! empty( $erros ) ) {
			return array( 'sucesso' => false, 'erros' => $erros );
		}

		UserModel::updatePasswordPropria( $usuarioId, $novaSenha );
		UserModel::setPin( $usuarioId, $pin );

		return array( 'sucesso' => true, 'erros' => array() );
	}

	/**
	 * Passo 1 da recuperação: confere nome + PIN (sem e-mail — o PIN é
	 * o segredo que só o próprio usuário sabe). Retorna array com:
	 *   ['status' => 'ok', 'url' => BASE_URL . '/admin/recuperar-senha/{token}']
	 *   ['status' => 'bloqueado']       — muitas tentativas de PIN erradas
	 *   ['status' => 'nao_encontrado']  — nome não existe, ou PIN errado
	 *
	 * O chamador deve mostrar a MESMA mensagem genérica para
	 * 'nao_encontrado' independente do motivo real (nome inexistente,
	 * PIN nunca definido, ou PIN errado) — isso evita que alguém
	 * descubra por tentativa e erro se um nome de usuário existe no sistema.
	 */
	public static function solicitarRecuperacao( string $nome, string $pin ): array {
		$usuario = UserModel::findByNome( $nome );
		if ( ! $usuario ) {
			return array( 'status' => 'nao_encontrado' );
		}

		if ( UserModel::pinEstaBloqueado( $usuario ) ) {
			return array( 'status' => 'bloqueado' );
		}

		if ( ! UserModel::verifyPin( $usuario, $pin ) ) {
			UserModel::registrarTentativaPinFalha( (int) $usuario['id'] );
			return array( 'status' => 'nao_encontrado' );
		}

		UserModel::resetarTentativasPin( (int) $usuario['id'] );
		$token = ResetSenhaModel::gerarToken( (int) $usuario['id'] );
		return array( 'status' => 'ok', 'url' => BASE_URL . '/admin/recuperar-senha/' . $token );
	}

	/** Passo 2: valida o token da URL. Retorna dados do token+usuário, ou null se inválido/expirado/usado. */
	public static function validarToken( string $token ): ?array {
		return ResetSenhaModel::validarToken( $token );
	}

	/** Passo 3: aplica a nova senha, com a mesma política de senha forte usada em todo o sistema. */
	public static function redefinirComToken( string $token, string $novaSenha, string $confirmar ): array {
		$dadosToken = ResetSenhaModel::validarToken( $token );
		if ( ! $dadosToken ) {
			return array( 'sucesso' => false, 'erros' => array( 'Este link de recuperação expirou ou já foi usado. Solicite um novo.' ) );
		}

		$erros = cms_senha_forte( $novaSenha );
		if ( $novaSenha !== $confirmar ) {
			$erros[] = 'As senhas digitadas não são iguais.';
		}

		if ( ! empty( $erros ) ) {
			return array( 'sucesso' => false, 'erros' => $erros );
		}

		UserModel::updatePasswordPropria( (int) $dadosToken['usuario_id'], $novaSenha );
		ResetSenhaModel::marcarUsado( $token );

		return array( 'sucesso' => true, 'erros' => array() );
	}
}
