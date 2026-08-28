<?php
/**
 * AuthController — login, logout, checagem de permissão e as regras de
 * segurança de senha (bloqueio por tentativas, troca obrigatória no
 * primeiro acesso).
 *
 * Uso típico no topo de qualquer página protegida do admin:
 *   require_once __DIR__ . '/../controllers/AuthController.php';
 *   AuthController::requirePermission('chave');
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/base_url.php';
require_once __DIR__ . '/../model/UserModel.php';
require_once __DIR__ . '/../model/PermissaoModel.php';

class AuthController {

	/** Garante que existe uma sessão PHP ativa. */
	private static function ensureSession(): void {
		if ( session_status() !== PHP_SESSION_ACTIVE ) {
			session_start();
		}
	}

	/**
	 * Tenta autenticar. Retorna array:
	 *   ['sucesso' => true]  em caso de êxito (sessão já iniciada)
	 *   ['sucesso' => false, 'erro' => string]  em caso de falha
	 *
	 * Aplica bloqueio temporário após 5 tentativas erradas seguidas
	 * (15 minutos), sem revelar se o e-mail existe ou não.
	 */
	public static function attemptLogin( string $email, string $senha ): array {
		self::ensureSession();

		$mensagemGenerica = 'E-mail ou senha inválidos.';

		$userBruto = UserModel::findByEmail( $email );
		if ( $userBruto && UserModel::estaBloqueado( $userBruto ) ) {
			return array(
				'sucesso' => false,
				'erro'    => 'Conta temporariamente bloqueada por excesso de tentativas. Tente novamente em alguns minutos, ou use "Esqueci minha senha".',
			);
		}

		$user = UserModel::verifyCredentials( $email, $senha );
		if ( ! $user ) {
			// Só registra tentativa falha se o e-mail existir de fato,
			// pra não criar bloqueio de conta que não existe.
			if ( $userBruto ) {
				UserModel::registrarTentativaFalha( (int) $userBruto['id'] );
			}
			return array( 'sucesso' => false, 'erro' => $mensagemGenerica );
		}

		UserModel::resetarTentativas( (int) $user['id'] );

		// Regenera o ID de sessão no login — evita fixação de sessão.
		session_regenerate_id( true );

		$_SESSION['user_id']              = $user['id'];
		$_SESSION['user_nome']            = $user['nome'];
		$_SESSION['user_apelido']         = $user['apelido'] ?? null;
		$_SESSION['user_email']           = $user['email'];
		$_SESSION['user_papel']           = $user['papel'];
		$_SESSION['user_senha_provisoria'] = (bool) $user['senha_provisoria'];

		return array( 'sucesso' => true );
	}

	/** Encerra a sessão do usuário. */
	public static function logout(): void {
		self::ensureSession();
		$_SESSION = array();
		if ( ini_get( 'session.use_cookies' ) ) {
			$params = session_get_cookie_params();
			setcookie( session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly'] );
		}
		session_destroy();
	}

	/** true se houver alguém logado. */
	public static function isLoggedIn(): bool {
		self::ensureSession();
		return isset( $_SESSION['user_id'] );
	}

	/** Papel do usuário logado, ou null se ninguém estiver logado. */
	public static function currentRole(): ?string {
		self::ensureSession();
		return $_SESSION['user_papel'] ?? null;
	}

	/** true se o usuário logado ainda está com senha provisória (precisa trocar). */
	public static function precisaTrocarSenha(): bool {
		self::ensureSession();
		return ! empty( $_SESSION['user_senha_provisoria'] );
	}

	/** Marca na sessão atual que a senha provisória já foi trocada (evita redirect antes do próximo request). */
	public static function marcarSenhaTrocada(): void {
		self::ensureSession();
		$_SESSION['user_senha_provisoria'] = false;
	}

	/** Dados do usuário logado (nome, apelido, email, papel), ou null. */
	public static function currentUser(): ?array {
		self::ensureSession();
		if ( ! self::isLoggedIn() ) {
			return null;
		}
		return array(
			'id'      => $_SESSION['user_id'],
			'nome'    => $_SESSION['user_nome'],
			'apelido' => $_SESSION['user_apelido'] ?? null,
			'email'   => $_SESSION['user_email'],
			'papel'   => $_SESSION['user_papel'],
		);
	}

	/**
	 * Barra o acesso à página se não houver login, OU se a senha ainda
	 * for provisória (força a passar pela troca obrigatória primeiro).
	 * Use requireLoginSemForcarTroca() na própria tela de troca de senha
	 * e no logout, pra não criar um loop de redirecionamento.
	 */
	public static function requireLogin(): void {
		self::requireLoginSemForcarTroca();
		if ( self::precisaTrocarSenha() ) {
			header( 'Location: ' . BASE_URL . '/admin/trocar-senha-inicial' );
			exit;
		}
	}

	/** Igual requireLogin(), mas sem forçar a troca de senha provisória. */
	public static function requireLoginSemForcarTroca(): void {
		self::ensureSession();
		if ( ! self::isLoggedIn() ) {
			header( 'Location: ' . BASE_URL . '/admin/entrar' );
			exit;
		}
	}

	/**
	 * Barra o acesso à página se o usuário logado não tiver um dos papéis
	 * permitidos. Sempre exige login (e senha já trocada) primeiro.
	 *
	 * @param string[] $papeisPermitidos Ex.: [ROLE_ADMIN] ou [ROLE_ADMIN, ROLE_EDITOR]
	 */
	public static function requireRole( array $papeisPermitidos ): void {
		self::requireLogin();
		if ( ! in_array( self::currentRole(), $papeisPermitidos, true ) ) {
			header( 'Location: ' . BASE_URL . '/admin/acesso-negado' );
			exit;
		}
	}

	/**
	 * true se o usuário logado pode acessar o módulo identificado por
	 * $chave (ex.: 'usuarios', 'permissoes').
	 *
	 * O papel 'administrador' SEMPRE retorna true aqui — de propósito,
	 * de forma fixa no código. Isso nunca é armazenado ou lido do banco,
	 * então não existe tela no app que consiga tirar essa permissão do
	 * administrador.
	 */
	public static function hasPermission( string $chave ): bool {
		if ( ! self::isLoggedIn() ) {
			return false;
		}
		if ( self::currentRole() === ROLE_ADMIN ) {
			return true;
		}
		$usuarioId = self::currentUser()['id'];
		return in_array( $chave, PermissaoModel::chavesDoUsuario( (int) $usuarioId ), true );
	}

	/**
	 * Barra o acesso à página se o usuário logado não tiver a permissão
	 * $chave. Sempre exige login (e senha já trocada) primeiro. Administrador sempre passa.
	 */
	public static function requirePermission( string $chave ): void {
		self::requireLogin();
		if ( ! self::hasPermission( $chave ) ) {
			header( 'Location: ' . BASE_URL . '/admin/acesso-negado' );
			exit;
		}
	}

	/**
	 * Token CSRF da sessão atual — gera um novo (aleatório, 64 caracteres
	 * hexadecimais) na primeira vez que for pedido nessa sessão, e reusa o
	 * mesmo depois. Todo formulário que executa uma ação com efeito
	 * colateral (excluir, ativar/desativar, marcar como lida, etc.) deve
	 * incluir esse valor num campo oculto <input type="hidden" name="csrf_token">.
	 */
	public static function csrfToken(): string {
		self::ensureSession();
		if ( empty( $_SESSION['csrf_token'] ) ) {
			$_SESSION['csrf_token'] = bin2hex( random_bytes( 32 ) );
		}
		return $_SESSION['csrf_token'];
	}

	/** Confere um token recebido contra o da sessão, com comparação segura (imune a timing attack). */
	public static function csrfValido( ?string $token ): bool {
		self::ensureSession();
		if ( empty( $_SESSION['csrf_token'] ) || empty( $token ) ) {
			return false;
		}
		return hash_equals( $_SESSION['csrf_token'], $token );
	}

	/**
	 * Barra a ação se a requisição não for POST com um token CSRF válido.
	 * Use nos entry-points de listagem, só dentro do bloco que trata uma
	 * ação de verdade (excluir/ativar/etc.) — nunca no carregamento normal
	 * da página (GET simples de visualização), senão a listagem para de abrir.
	 */
	public static function requireCsrfPost(): void {
		if ( $_SERVER['REQUEST_METHOD'] !== 'POST' || ! self::csrfValido( $_POST['csrf_token'] ?? null ) ) {
			header( 'Location: ' . BASE_URL . '/admin/acesso-negado' );
			exit;
		}
	}
}
