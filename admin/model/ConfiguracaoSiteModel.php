<?php
/**
 * ConfiguracaoSiteModel — configurações gerais do site: identidade (nome,
 * logotipo, favicon) e a página temporária/manutenção que pode substituir
 * a home. Registro único (id = 1) — só get()/update, sem create/delete.
 */

require_once __DIR__ . '/Database.php';

class ConfiguracaoSiteModel {

	private static function garantirRegistro(): void {
		$pdo = Database::getConnection();
		$existe = $pdo->query( 'SELECT COUNT(*) AS total FROM configuracoes_site WHERE id = 1' )->fetch();
		if ( (int) $existe['total'] === 0 ) {
			$pdo->exec( "INSERT INTO configuracoes_site (id, nome_site, slogan, descricao, pagina_temporaria_ativa, pagina_temporaria_titulo, pagina_temporaria_texto) VALUES (1, 'cmssaas', '', '', 0, '', '')" );
		}
	}

	public static function get(): array {
		self::garantirRegistro();
		$pdo = Database::getConnection();
		return $pdo->query( 'SELECT * FROM configuracoes_site WHERE id = 1 LIMIT 1' )->fetch();
	}

	/** true se a página temporária estiver ativa — usado pelo index.php pra decidir se redireciona a home. */
	public static function paginaTemporariaAtiva(): bool {
		return ! empty( self::get()['pagina_temporaria_ativa'] );
	}

	/** @param array{nome_site:string, slogan:string, descricao:string, logo_url:?string, favicon_url:?string} $data */
	public static function updateIdentidade( array $data ): bool {
		self::garantirRegistro();
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare(
			'UPDATE configuracoes_site SET
				nome_site    = :nome_site,
				slogan       = :slogan,
				descricao    = :descricao,
				logo_url     = :logo_url,
				favicon_url  = :favicon_url,
				atualizado_em = NOW()
			WHERE id = 1'
		);
		return $stmt->execute( $data );
	}

	/** @param array{pagina_temporaria_ativa:int, pagina_temporaria_titulo:string, pagina_temporaria_texto:string} $data */
	public static function updatePaginaTemporaria( array $data ): bool {
		self::garantirRegistro();
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare(
			'UPDATE configuracoes_site SET
				pagina_temporaria_ativa  = :pagina_temporaria_ativa,
				pagina_temporaria_titulo = :pagina_temporaria_titulo,
				pagina_temporaria_texto  = :pagina_temporaria_texto,
				atualizado_em = NOW()
			WHERE id = 1'
		);
		return $stmt->execute( $data );
	}
}
