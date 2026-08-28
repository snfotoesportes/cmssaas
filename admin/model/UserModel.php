<?php
/**
 * UserModel — CRUD da tabela `usuarios`, verificação de credenciais e
 * controles de segurança (bloqueio por tentativas, senha provisória,
 * PIN de recuperação, perfil).
 */

require_once __DIR__ . '/Database.php';

class UserModel {

	private const MAX_TENTATIVAS = 5;
	private const MINUTOS_BLOQUEIO = 15;

	/** Busca um usuário ativo pelo e-mail. Retorna array ou null (inclui senha_hash — uso interno de login). */
	public static function findByEmail( string $email ): ?array {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare( 'SELECT * FROM usuarios WHERE email = :email AND ativo = 1 LIMIT 1' );
		$stmt->execute( array( 'email' => $email ) );
		$user = $stmt->fetch();
		return $user ?: null;
	}

	/**
	 * Busca um usuário ativo pelo nome (comparação exata, sem diferenciar
	 * maiúsculas/minúsculas) — usado no passo 1 da recuperação de senha,
	 * junto com a conferência do PIN.
	 */
	public static function findByNome( string $nome ): ?array {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare( 'SELECT * FROM usuarios WHERE LOWER(nome) = LOWER(:nome) AND ativo = 1 LIMIT 1' );
		$stmt->execute( array( 'nome' => $nome ) );
		$user = $stmt->fetch();
		return $user ?: null;
	}

	/** Busca um usuário pelo ID (sem hash de senha nem de PIN). Retorna array ou null. */
	public static function findById( int $id ): ?array {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare(
			'SELECT id, nome, apelido, nome_usuario, email, telefone, foto_url, senha_provisoria, pin_hash,
			        tentativas_falhas, bloqueado_ate, pin_tentativas_falhas, pin_bloqueado_ate,
			        papel, ativo, criado_em, atualizado_em
			 FROM usuarios WHERE id = :id LIMIT 1'
		);
		$stmt->execute( array( 'id' => $id ) );
		$user = $stmt->fetch();
		return $user ?: null;
	}

	/** true se já existe outro usuário com esse e-mail (exclui o próprio ID, útil em edição). */
	public static function emailEmUso( string $email, ?int $ignorarId = null ): bool {
		$pdo = Database::getConnection();
		if ( $ignorarId ) {
			$stmt = $pdo->prepare( 'SELECT COUNT(*) AS total FROM usuarios WHERE email = :email AND id != :id' );
			$stmt->execute( array( 'email' => $email, 'id' => $ignorarId ) );
		} else {
			$stmt = $pdo->prepare( 'SELECT COUNT(*) AS total FROM usuarios WHERE email = :email' );
			$stmt->execute( array( 'email' => $email ) );
		}
		return (int) $stmt->fetch()['total'] > 0;
	}

	/** true se já existe outro usuário com esse nome de usuário (exclui o próprio ID). */
	public static function nomeUsuarioEmUso( string $nomeUsuario, ?int $ignorarId = null ): bool {
		if ( $nomeUsuario === '' ) {
			return false;
		}
		$pdo = Database::getConnection();
		if ( $ignorarId ) {
			$stmt = $pdo->prepare( 'SELECT COUNT(*) AS total FROM usuarios WHERE nome_usuario = :nu AND id != :id' );
			$stmt->execute( array( 'nu' => $nomeUsuario, 'id' => $ignorarId ) );
		} else {
			$stmt = $pdo->prepare( 'SELECT COUNT(*) AS total FROM usuarios WHERE nome_usuario = :nu' );
			$stmt->execute( array( 'nu' => $nomeUsuario ) );
		}
		return (int) $stmt->fetch()['total'] > 0;
	}

	/** true se o usuário está temporariamente bloqueado por excesso de tentativas de LOGIN. */
	public static function estaBloqueado( array $user ): bool {
		return ! empty( $user['bloqueado_ate'] ) && strtotime( $user['bloqueado_ate'] ) > time();
	}

	/** true se o usuário está temporariamente bloqueado por excesso de tentativas de PIN errado. */
	public static function pinEstaBloqueado( array $user ): bool {
		return ! empty( $user['pin_bloqueado_ate'] ) && strtotime( $user['pin_bloqueado_ate'] ) > time();
	}

	/**
	 * Confere e-mail + senha. NÃO leva em conta bloqueio (isso é
	 * responsabilidade do AuthController, que decide antes de chamar isso).
	 * Retorna os dados do usuário (sem o hash da senha) em caso de sucesso, ou null.
	 */
	public static function verifyCredentials( string $email, string $senha ): ?array {
		$user = self::findByEmail( $email );
		if ( ! $user ) {
			return null;
		}
		if ( ! password_verify( $senha, $user['senha_hash'] ) ) {
			return null;
		}
		if ( password_needs_rehash( $user['senha_hash'], PASSWORD_DEFAULT ) ) {
			self::atualizarHashSemAlterarFlags( (int) $user['id'], $senha );
		}
		unset( $user['senha_hash'] );
		return $user;
	}

	/** Confere o PIN de um usuário (usado na recuperação de senha). */
	public static function verifyPin( array $user, string $pin ): bool {
		if ( empty( $user['pin_hash'] ) ) {
			return false;
		}
		return password_verify( $pin, $user['pin_hash'] );
	}

	private static function atualizarHashSemAlterarFlags( int $id, string $senha ): void {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare( 'UPDATE usuarios SET senha_hash = :senha_hash WHERE id = :id' );
		$stmt->execute( array( 'senha_hash' => password_hash( $senha, PASSWORD_DEFAULT ), 'id' => $id ) );
	}

	/** Registra uma tentativa de LOGIN com senha errada; bloqueia temporariamente após 5 falhas seguidas. */
	public static function registrarTentativaFalha( int $id ): void {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare( 'SELECT tentativas_falhas FROM usuarios WHERE id = :id' );
		$stmt->execute( array( 'id' => $id ) );
		$tentativas = (int) ( $stmt->fetch()['tentativas_falhas'] ?? 0 ) + 1;

		if ( $tentativas >= self::MAX_TENTATIVAS ) {
			$stmt = $pdo->prepare(
				'UPDATE usuarios SET tentativas_falhas = :tentativas, bloqueado_ate = DATE_ADD(NOW(), INTERVAL :minutos MINUTE) WHERE id = :id'
			);
			$stmt->execute( array( 'tentativas' => $tentativas, 'minutos' => self::MINUTOS_BLOQUEIO, 'id' => $id ) );
		} else {
			$stmt = $pdo->prepare( 'UPDATE usuarios SET tentativas_falhas = :tentativas WHERE id = :id' );
			$stmt->execute( array( 'tentativas' => $tentativas, 'id' => $id ) );
		}
	}

	public static function resetarTentativas( int $id ): void {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare( 'UPDATE usuarios SET tentativas_falhas = 0, bloqueado_ate = NULL WHERE id = :id' );
		$stmt->execute( array( 'id' => $id ) );
	}

	public static function registrarTentativaPinFalha( int $id ): void {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare( 'SELECT pin_tentativas_falhas FROM usuarios WHERE id = :id' );
		$stmt->execute( array( 'id' => $id ) );
		$tentativas = (int) ( $stmt->fetch()['pin_tentativas_falhas'] ?? 0 ) + 1;

		if ( $tentativas >= self::MAX_TENTATIVAS ) {
			$stmt = $pdo->prepare(
				'UPDATE usuarios SET pin_tentativas_falhas = :tentativas, pin_bloqueado_ate = DATE_ADD(NOW(), INTERVAL :minutos MINUTE) WHERE id = :id'
			);
			$stmt->execute( array( 'tentativas' => $tentativas, 'minutos' => self::MINUTOS_BLOQUEIO, 'id' => $id ) );
		} else {
			$stmt = $pdo->prepare( 'UPDATE usuarios SET pin_tentativas_falhas = :tentativas WHERE id = :id' );
			$stmt->execute( array( 'tentativas' => $tentativas, 'id' => $id ) );
		}
	}

	public static function resetarTentativasPin( int $id ): void {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare( 'UPDATE usuarios SET pin_tentativas_falhas = 0, pin_bloqueado_ate = NULL WHERE id = :id' );
		$stmt->execute( array( 'id' => $id ) );
	}

	/** Limpa QUALQUER bloqueio automático (login e PIN) — usado pelo administrador. */
	public static function desbloquear( int $id ): void {
		self::resetarTentativas( $id );
		self::resetarTentativasPin( $id );
	}

	/** Define (ou redefine) o PIN de recuperação de um usuário — sempre gravado com hash. Usado tanto pelo próprio usuário quanto pelo administrador. */
	public static function setPin( int $id, string $pin ): bool {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare(
			'UPDATE usuarios SET pin_hash = :pin_hash, pin_tentativas_falhas = 0, pin_bloqueado_ate = NULL WHERE id = :id'
		);
		return $stmt->execute( array( 'pin_hash' => password_hash( $pin, PASSWORD_DEFAULT ), 'id' => $id ) );
	}

	/** Lista todos os usuários (sem hash de senha nem de PIN). */
	public static function listAll(): array {
		$pdo = Database::getConnection();
		$stmt = $pdo->query(
			'SELECT id, nome, apelido, nome_usuario, email, telefone, foto_url, senha_provisoria, pin_hash,
			        bloqueado_ate, pin_bloqueado_ate, papel, ativo, criado_em
			 FROM usuarios ORDER BY nome ASC'
		);
		return $stmt->fetchAll();
	}

	/** Cria um novo usuário (feito pelo administrador). Sempre nasce com senha_provisoria = 1. Retorna o ID inserido. */
	public static function create( string $nome, ?string $apelido, string $email, string $senha, string $papel ): int {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare(
			'INSERT INTO usuarios (nome, apelido, email, senha_hash, senha_provisoria, papel, ativo, criado_em)
			 VALUES (:nome, :apelido, :email, :senha_hash, 1, :papel, 1, NOW())'
		);
		$stmt->execute( array(
			'nome'       => $nome,
			'apelido'    => ( $apelido !== '' ? $apelido : null ),
			'email'      => $email,
			'senha_hash' => password_hash( $senha, PASSWORD_DEFAULT ),
			'papel'      => $papel,
		) );
		return (int) $pdo->lastInsertId();
	}

	/**
	 * Atualização COMPLETA feita pelo ADMINISTRADOR sobre outro usuário —
	 * inclui papel, o que nunca é permitido na edição do próprio perfil.
	 */
	public static function updateComoAdmin( int $id, array $dados ): bool {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare(
			'UPDATE usuarios SET nome = :nome, apelido = :apelido, nome_usuario = :nome_usuario, email = :email,
			        telefone = :telefone, papel = :papel, atualizado_em = NOW()
			 WHERE id = :id'
		);
		return $stmt->execute( array(
			'nome'         => $dados['nome'],
			'apelido'      => ( $dados['apelido'] !== '' ? $dados['apelido'] : null ),
			'nome_usuario' => ( $dados['nome_usuario'] !== '' ? $dados['nome_usuario'] : null ),
			'email'        => $dados['email'],
			'telefone'     => ( $dados['telefone'] !== '' ? $dados['telefone'] : null ),
			'papel'        => $dados['papel'],
			'id'           => $id,
		) );
	}

	/**
	 * Atualização do PRÓPRIO perfil — nunca mexe em papel, ativo,
	 * permissões ou senha.
	 */
	public static function updatePerfilProprio( int $id, array $dados ): bool {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare(
			'UPDATE usuarios SET nome = :nome, apelido = :apelido, nome_usuario = :nome_usuario, email = :email,
			        telefone = :telefone, atualizado_em = NOW()
			 WHERE id = :id'
		);
		return $stmt->execute( array(
			'nome'         => $dados['nome'],
			'apelido'      => ( $dados['apelido'] !== '' ? $dados['apelido'] : null ),
			'nome_usuario' => ( $dados['nome_usuario'] !== '' ? $dados['nome_usuario'] : null ),
			'email'        => $dados['email'],
			'telefone'     => ( $dados['telefone'] !== '' ? $dados['telefone'] : null ),
			'id'           => $id,
		) );
	}

	/** Atualiza só a foto de perfil (caminho relativo — nunca a imagem em si). */
	public static function updateFoto( int $id, string $caminhoRelativo ): bool {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare( 'UPDATE usuarios SET foto_url = :foto_url, atualizado_em = NOW() WHERE id = :id' );
		return $stmt->execute( array( 'foto_url' => $caminhoRelativo, 'id' => $id ) );
	}

	/**
	 * Troca de senha feita por OUTRA pessoa (o administrador redefinindo
	 * a senha de alguém pela tela de Usuários). Marca senha_provisoria = 1
	 * de novo — a pessoa é obrigada a trocar essa senha no próximo login.
	 */
	public static function updatePassword( int $id, string $novaSenha ): bool {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare(
			'UPDATE usuarios SET senha_hash = :senha_hash, senha_provisoria = 1, tentativas_falhas = 0, bloqueado_ate = NULL, atualizado_em = NOW() WHERE id = :id'
		);
		return $stmt->execute( array(
			'senha_hash' => password_hash( $novaSenha, PASSWORD_DEFAULT ),
			'id'         => $id,
		) );
	}

	/**
	 * Troca de senha feita pela PRÓPRIA pessoa (troca obrigatória do
	 * primeiro acesso, ou recuperação por PIN). Marca senha_provisoria
	 * = 0 — já pode usar o sistema normalmente.
	 */
	public static function updatePasswordPropria( int $id, string $novaSenha ): bool {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare(
			'UPDATE usuarios SET senha_hash = :senha_hash, senha_provisoria = 0, tentativas_falhas = 0, bloqueado_ate = NULL, atualizado_em = NOW() WHERE id = :id'
		);
		return $stmt->execute( array(
			'senha_hash' => password_hash( $novaSenha, PASSWORD_DEFAULT ),
			'id'         => $id,
		) );
	}

	/** Alterna ativo/inativo — bloqueio manual de acesso, feito pelo administrador. */
	public static function toggleAtivo( int $id ): bool {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare( 'UPDATE usuarios SET ativo = NOT ativo, atualizado_em = NOW() WHERE id = :id' );
		return $stmt->execute( array( 'id' => $id ) );
	}

	/** Exclui um usuário definitivamente. */
	public static function delete( int $id ): bool {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare( 'DELETE FROM usuarios WHERE id = :id' );
		return $stmt->execute( array( 'id' => $id ) );
	}
}
