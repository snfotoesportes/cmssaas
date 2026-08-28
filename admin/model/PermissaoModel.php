<?php
/**
 * PermissaoModel — catálogo de permissões (tabela `permissoes`) e o
 * vínculo usuário <-> permissão (tabela `usuario_permissoes`).
 *
 * Importante: o papel 'administrador' NUNCA é verificado contra esta
 * tabela — tem acesso total sempre, de forma fixa no AuthController.
 * Esta tabela só é relevante para usuários com papel 'editor'.
 */

require_once __DIR__ . '/Database.php';

class PermissaoModel {

	/** Lista todo o catálogo de permissões disponíveis. */
	public static function listAll(): array {
		$pdo = Database::getConnection();
		return $pdo->query( 'SELECT * FROM permissoes ORDER BY rotulo ASC' )->fetchAll();
	}

	public static function find( int $id ): ?array {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare( 'SELECT * FROM permissoes WHERE id = :id LIMIT 1' );
		$stmt->execute( array( 'id' => $id ) );
		$row = $stmt->fetch();
		return $row ?: null;
	}

	public static function create( string $chave, string $rotulo, ?string $descricao ): int {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare( 'INSERT INTO permissoes (chave, rotulo, descricao) VALUES (:chave, :rotulo, :descricao)' );
		$stmt->execute( array( 'chave' => $chave, 'rotulo' => $rotulo, 'descricao' => $descricao ) );
		return (int) $pdo->lastInsertId();
	}

	public static function update( int $id, string $chave, string $rotulo, ?string $descricao ): bool {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare( 'UPDATE permissoes SET chave = :chave, rotulo = :rotulo, descricao = :descricao WHERE id = :id' );
		return $stmt->execute( array( 'chave' => $chave, 'rotulo' => $rotulo, 'descricao' => $descricao, 'id' => $id ) );
	}

	public static function delete( int $id ): bool {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare( 'DELETE FROM permissoes WHERE id = :id' );
		return $stmt->execute( array( 'id' => $id ) );
	}

	/** Chaves de permissão concedidas a um usuário (ex.: ['modulo-x', 'modulo-y']). */
	public static function chavesDoUsuario( int $usuarioId ): array {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare(
			'SELECT p.chave FROM usuario_permissoes up
			 JOIN permissoes p ON p.id = up.permissao_id
			 WHERE up.usuario_id = :usuario_id'
		);
		$stmt->execute( array( 'usuario_id' => $usuarioId ) );
		return array_column( $stmt->fetchAll(), 'chave' );
	}

	/**
	 * Substitui de uma vez todas as permissões de um usuário pelo
	 * conjunto informado (ex.: ['modulo-x', 'modulo-y']).
	 */
	public static function definirPermissoesDoUsuario( int $usuarioId, array $chaves ): void {
		$pdo = Database::getConnection();
		$pdo->beginTransaction();
		try {
			$stmt = $pdo->prepare( 'DELETE FROM usuario_permissoes WHERE usuario_id = :usuario_id' );
			$stmt->execute( array( 'usuario_id' => $usuarioId ) );

			if ( ! empty( $chaves ) ) {
				$placeholders = implode( ',', array_fill( 0, count( $chaves ), '?' ) );
				$stmt = $pdo->prepare( "SELECT id FROM permissoes WHERE chave IN ($placeholders)" );
				$stmt->execute( array_values( $chaves ) );
				$idsPermissao = array_column( $stmt->fetchAll(), 'id' );

				$insert = $pdo->prepare( 'INSERT INTO usuario_permissoes (usuario_id, permissao_id) VALUES (:usuario_id, :permissao_id)' );
				foreach ( $idsPermissao as $permissaoId ) {
					$insert->execute( array( 'usuario_id' => $usuarioId, 'permissao_id' => $permissaoId ) );
				}
			}
			$pdo->commit();
		} catch ( Throwable $e ) {
			$pdo->rollBack();
			throw $e;
		}
	}
}
