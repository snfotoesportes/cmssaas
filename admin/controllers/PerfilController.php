<?php
/**
 * PerfilController — autoedição do próprio perfil. Qualquer usuário
 * logado (administrador ou editor) pode editar o próprio registro por
 * aqui. NUNCA mexe em papel, ativo ou permissões — isso é exclusivo
 * da tela de Usuários, administrador apenas. Também NUNCA altera a
 * senha — só a tela de troca obrigatória ou o administrador podem.
 */

require_once __DIR__ . '/../model/UserModel.php';
require_once __DIR__ . '/../model/UploadHelper.php';
require_once __DIR__ . '/../model/helpers.php';

class PerfilController {

	public static function getPerfil( int $usuarioId ): ?array {
		return UserModel::findById( $usuarioId );
	}

	/**
	 * Salva os dados de perfil (nome, nome público, nome de usuário,
	 * e-mail, telefone, foto) e, opcionalmente, um novo PIN de
	 * recuperação — mas nunca a senha.
	 */
	public static function salvar( int $usuarioId ): array {
		$erros = array();

		$nome        = trim( $_POST['nome'] ?? '' );
		$apelido     = trim( $_POST['apelido'] ?? '' );
		$nomeUsuario = trim( $_POST['nome_usuario'] ?? '' );
		$email       = trim( $_POST['email'] ?? '' );
		$telefone    = trim( $_POST['telefone'] ?? '' );
		$pin         = trim( (string) ( $_POST['pin'] ?? '' ) );
		$confirmarPin = trim( (string) ( $_POST['confirmar_pin'] ?? '' ) );

		if ( $nome === '' ) { $erros[] = 'Nome é obrigatório.'; }
		if ( $email === '' || ! filter_var( $email, FILTER_VALIDATE_EMAIL ) ) { $erros[] = 'Informe um e-mail válido.'; }
		if ( UserModel::emailEmUso( $email, $usuarioId ) ) { $erros[] = 'Já existe outro usuário com esse e-mail.'; }
		if ( $nomeUsuario !== '' && UserModel::nomeUsuarioEmUso( $nomeUsuario, $usuarioId ) ) { $erros[] = 'Já existe outro usuário com esse nome de usuário.'; }

		// PIN é opcional aqui: só valida se a pessoa preencheu algo
		// (trocar o PIN pelo perfil é opcional, diferente da 1ª troca).
		if ( $pin !== '' || $confirmarPin !== '' ) {
			$erros = array_merge( $erros, cms_pin_valido( $pin ) );
			if ( $pin !== $confirmarPin ) {
				$erros[] = 'Os PINs digitados não são iguais.';
			}
		}

		if ( ! empty( $erros ) ) {
			return array( 'sucesso' => false, 'erros' => $erros );
		}

		UserModel::updatePerfilProprio( $usuarioId, array(
			'nome' => $nome, 'apelido' => $apelido, 'nome_usuario' => $nomeUsuario,
			'email' => $email, 'telefone' => $telefone,
		) );

		if ( $pin !== '' ) {
			UserModel::setPin( $usuarioId, $pin );
		}

		try {
			// Remover a foto atual é feito por AJAX à parte (ver
			// admin/remover-imagem-ajax.php), não por este formulário —
			// aqui só entra um arquivo novo, se houver.
			$caminho = UploadHelper::salvar( 'foto', 'usuarios' );
			if ( $caminho !== null ) {
				UserModel::updateFoto( $usuarioId, $caminho );
			}
		} catch ( RuntimeException $e ) {
			// Falha só na foto não deve derrubar o resto do perfil já salvo —
			// avisa mas não desfaz o que já foi gravado.
			return array( 'sucesso' => true, 'erros' => array(), 'aviso_foto' => $e->getMessage() );
		}

		return array( 'sucesso' => true, 'erros' => array() );
	}
}
