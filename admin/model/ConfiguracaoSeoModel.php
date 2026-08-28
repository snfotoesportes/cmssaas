<?php
/**
 * ConfiguracaoSeoModel — configurações gerais de SEO e Analytics
 * (descrição/imagem padrão de compartilhamento, usuário do Twitter,
 * verificação do Google Search Console, ID do Google Analytics/GTM).
 * Registro único (id = 1), mesmo padrão de ConfiguracaoSiteModel — só
 * get()/update, sem create/delete. Não tem campo de robots.txt de
 * propósito: o conteúdo fica fixo no código (robots.php).
 */

require_once __DIR__ . '/Database.php';

class ConfiguracaoSeoModel {

	private static function garantirRegistro(): void {
		$pdo = Database::getConnection();
		$existe = $pdo->query( 'SELECT COUNT(*) AS total FROM configuracoes_seo WHERE id = 1' )->fetch();
		if ( (int) $existe['total'] === 0 ) {
			$pdo->exec( "INSERT INTO configuracoes_seo (id, meta_descricao_padrao) VALUES (1, '')" );
		}
	}

	public static function get(): array {
		self::garantirRegistro();
		$pdo = Database::getConnection();
		return $pdo->query( 'SELECT * FROM configuracoes_seo WHERE id = 1 LIMIT 1' )->fetch();
	}

	/** @param array{meta_descricao_padrao:string, og_imagem_padrao:?string, twitter_usuario:?string, google_site_verification:?string, facebook_domain_verification:?string, facebook_app_id:?string, google_analytics_id:?string} $data */
	public static function updatePadroes( array $data ): bool {
		self::garantirRegistro();
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare(
			'UPDATE configuracoes_seo SET
				meta_descricao_padrao       = :meta_descricao_padrao,
				og_imagem_padrao            = :og_imagem_padrao,
				twitter_usuario             = :twitter_usuario,
				google_site_verification    = :google_site_verification,
				facebook_domain_verification = :facebook_domain_verification,
				facebook_app_id             = :facebook_app_id,
				google_analytics_id         = :google_analytics_id,
				atualizado_em = NOW()
			WHERE id = 1'
		);
		return $stmt->execute( $data );
	}
}
