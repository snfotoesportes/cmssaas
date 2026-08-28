<?php
/**
 * ResetSenhaModel — geração e validação de tokens de recuperação de
 * senha. O token em texto puro só existe na URL enviada à pessoa;
 * no banco só fica gravado o hash SHA-256 dele, então mesmo um
 * vazamento do banco não permite reconstruir tokens válidos.
 */

require_once __DIR__ . '/Database.php';

class ResetSenhaModel {

	private const MINUTOS_VALIDADE = 15;

	/**
	 * Gera um novo token para o usuário e devolve o token em TEXTO PURO
	 * (é a única vez que ele existe assim — guarde/use na hora).
	 * Invalida qualquer token anterior ainda não usado desse usuário.
	 */
	public static function gerarToken( int $usuarioId ): string {
		$pdo = Database::getConnection();

		// Invalida tokens antigos não usados, pra não deixar vários links válidos ao mesmo tempo.
		$stmt = $pdo->prepare( 'UPDATE reset_senha_tokens SET usado = 1 WHERE usuario_id = :usuario_id AND usado = 0' );
		$stmt->execute( array( 'usuario_id' => $usuarioId ) );

		$tokenBruto = bin2hex( random_bytes( 32 ) ); // 64 caracteres hexadecimais
		$hash = hash( 'sha256', $tokenBruto );

		$stmt = $pdo->prepare(
			'INSERT INTO reset_senha_tokens (usuario_id, token_hash, expira_em, usado, criado_em)
			 VALUES (:usuario_id, :token_hash, DATE_ADD(NOW(), INTERVAL :minutos MINUTE), 0, NOW())'
		);
		$stmt->execute( array(
			'usuario_id' => $usuarioId,
			'token_hash' => $hash,
			'minutos'    => self::MINUTOS_VALIDADE,
		) );

		return $tokenBruto;
	}

	/**
	 * Valida um token (em texto puro, vindo da URL). Retorna os dados
	 * do usuário + segundos restantes até expirar, ou null se o token
	 * não existir, já tiver sido usado, ou estiver expirado.
	 */
	public static function validarToken( string $tokenBruto ): ?array {
		$pdo = Database::getConnection();
		$hash = hash( 'sha256', $tokenBruto );

		$stmt = $pdo->prepare(
			'SELECT t.*, u.id AS usuario_id, u.nome, u.email
			 FROM reset_senha_tokens t
			 JOIN usuarios u ON u.id = t.usuario_id
			 WHERE t.token_hash = :hash AND t.usado = 0 AND t.expira_em > NOW() AND u.ativo = 1
			 LIMIT 1'
		);
		$stmt->execute( array( 'hash' => $hash ) );
		$linha = $stmt->fetch();

		if ( ! $linha ) {
			return null;
		}

		$linha['segundos_restantes'] = max( 0, strtotime( $linha['expira_em'] ) - time() );
		return $linha;
	}

	/** Marca um token como usado (impede reaproveitar o mesmo link). */
	public static function marcarUsado( string $tokenBruto ): void {
		$pdo = Database::getConnection();
		$hash = hash( 'sha256', $tokenBruto );
		$stmt = $pdo->prepare( 'UPDATE reset_senha_tokens SET usado = 1 WHERE token_hash = :hash' );
		$stmt->execute( array( 'hash' => $hash ) );
	}
}
