<?php
/**
 * UsuarioController — intermediário entre as views do admin e o
 * UserModel (CRUD de usuários) + PermissaoModel (atribuição de
 * permissões por usuário). Uso exclusivo do administrador.
 */

require_once __DIR__ . '/../model/UserModel.php';
require_once __DIR__ . '/../model/PermissaoModel.php';
require_once __DIR__ . '/../model/UploadHelper.php';
require_once __DIR__ . '/../model/helpers.php';

class UsuarioController {

	public static function getListData(): array {
		return UserModel::listAll();
	}

	public static function getForEdit( int $id ): ?array {
		$usuario = UserModel::findById( $id );
		if ( ! $usuario ) {
			return null;
		}
		$usuario['permissoes'] = PermissaoModel::chavesDoUsuario( $id );
		return $usuario;
	}

	/**
	 * Lê e valida o POST do formulário de usuário (feito pelo administrador).
	 * Senha e PIN só são alterados se um novo valor for informado —
	 * o administrador pode redefinir os dois de qualquer usuário.
	 */
	public static function salvar( ?int $id ): array {
		$erros = array();

		$nome        = trim( $_POST['nome'] ?? '' );
		$apelido     = trim( $_POST['apelido'] ?? '' );
		$nomeUsuario = trim( $_POST['nome_usuario'] ?? '' );
		$email       = trim( $_POST['email'] ?? '' );
		$telefone    = trim( $_POST['telefone'] ?? '' );
		$papel       = trim( $_POST['papel'] ?? '' );
		$senha       = (string) ( $_POST['senha'] ?? '' );
		$pin         = trim( (string) ( $_POST['pin'] ?? '' ) );

		if ( $nome === '' ) { $erros[] = 'Nome é obrigatório.'; }
		if ( $email === '' || ! filter_var( $email, FILTER_VALIDATE_EMAIL ) ) { $erros[] = 'Informe um e-mail válido.'; }
		if ( UserModel::emailEmUso( $email, $id ) ) { $erros[] = 'Já existe outro usuário com esse e-mail.'; }
		if ( $nomeUsuario !== '' && UserModel::nomeUsuarioEmUso( $nomeUsuario, $id ) ) { $erros[] = 'Já existe outro usuário com esse nome de usuário.'; }
		if ( ! in_array( $papel, array( ROLE_ADMIN, ROLE_EDITOR ), true ) ) { $erros[] = 'Papel inválido.'; }
		if ( ! $id && $senha === '' ) { $erros[] = 'Defina uma senha para o novo usuário.'; }
		if ( $senha !== '' ) { $erros = array_merge( $erros, cms_senha_forte( $senha ) ); }
		if ( $pin !== '' ) { $erros = array_merge( $erros, cms_pin_valido( $pin ) ); }

		if ( ! empty( $erros ) ) {
			return array( 'sucesso' => false, 'erros' => $erros );
		}

		if ( $id ) {
			UserModel::updateComoAdmin( $id, array(
				'nome' => $nome, 'apelido' => $apelido, 'nome_usuario' => $nomeUsuario,
				'email' => $email, 'telefone' => $telefone, 'papel' => $papel,
			) );
			if ( $senha !== '' ) {
				UserModel::updatePassword( $id, $senha );
			}
			if ( $pin !== '' ) {
				UserModel::setPin( $id, $pin );
			}
		} else {
			$id = UserModel::create( $nome, $apelido, $email, $senha, $papel );
			if ( $pin !== '' ) {
				UserModel::setPin( $id, $pin );
			}
		}

		// Permissões só fazem sentido pra papel 'editor' — administrador
		// tem acesso total fixo, nunca controlado por esta tabela.
		if ( $papel === ROLE_EDITOR ) {
			$chaves = $_POST['permissoes'] ?? array();
			PermissaoModel::definirPermissoesDoUsuario( $id, is_array( $chaves ) ? $chaves : array() );
		} else {
			PermissaoModel::definirPermissoesDoUsuario( $id, array() );
		}

		return array( 'sucesso' => true, 'erros' => array() );
	}

	/** Bloqueio manual (ativo/inativo) — impede login enquanto estiver inativo. */
	public static function alternarAtivo( int $id ): void {
		UserModel::toggleAtivo( $id );
	}

	/** Limpa bloqueio automático (por tentativas erradas de senha ou de PIN) antes do prazo expirar. */
	public static function desbloquear( int $id ): void {
		UserModel::desbloquear( $id );
	}

	/** Impede o próprio usuário logado de se excluir. */
	public static function excluir( int $id, int $usuarioLogadoId ): array {
		if ( $id === $usuarioLogadoId ) {
			return array( 'sucesso' => false, 'erro' => 'Você não pode excluir seu próprio usuário.' );
		}
		UserModel::delete( $id );
		return array( 'sucesso' => true );
	}
}
