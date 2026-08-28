<?php
/**
 * ConfiguracaoContatoModel — dados institucionais de contato (endereço,
 * telefones, e-mails, redes sociais). É um registro único (id = 1),
 * não uma lista — por isso só tem get()/update(), sem create/delete.
 */

require_once __DIR__ . '/Database.php';

class ConfiguracaoContatoModel {

	private static function garantirRegistro(): void {
		$pdo = Database::getConnection();
		$existe = $pdo->query( 'SELECT COUNT(*) AS total FROM configuracoes_contato WHERE id = 1' )->fetch();
		if ( (int) $existe['total'] === 0 ) {
			$pdo->exec( "INSERT INTO configuracoes_contato (id, endereco, telefone, email_diretoria, email_imprensa, instagram_url, facebook_url, whatsapp_url, mapa_url) VALUES (1, '', '', '', '', '', '', '', '')" );
		}
	}

	public static function get(): array {
		self::garantirRegistro();
		$pdo = Database::getConnection();
		return $pdo->query( 'SELECT * FROM configuracoes_contato WHERE id = 1 LIMIT 1' )->fetch();
	}

	public static function update( array $data ): bool {
		self::garantirRegistro();
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare(
			'UPDATE configuracoes_contato SET
				endereco = :endereco,
				telefone = :telefone,
				email_diretoria = :email_diretoria,
				email_imprensa = :email_imprensa,
				instagram_url = :instagram_url,
				facebook_url = :facebook_url,
				whatsapp_url = :whatsapp_url,
				mapa_url = :mapa_url,
				atualizado_em = NOW()
			WHERE id = 1'
		);
		return $stmt->execute( $data );
	}
}
