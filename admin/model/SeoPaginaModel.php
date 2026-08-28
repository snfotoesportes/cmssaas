<?php
/**
 * SeoPaginaModel — overrides de SEO (título/descrição/imagem/noindex) das
 * páginas públicas fixas do site (Home, Quem Somos, Serviços, Cases,
 * Fale Conosco — ver $paginasFixas em sitemap.php). Linhas fixas,
 * seedadas por migration — sem create()/delete(), só listagem e edição.
 */

require_once __DIR__ . '/Database.php';

class SeoPaginaModel {

	public static function listAll(): array {
		$pdo = Database::getConnection();
		return $pdo->query( 'SELECT * FROM seo_paginas ORDER BY id ASC' )->fetchAll();
	}

	public static function find( int $id ): ?array {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare( 'SELECT * FROM seo_paginas WHERE id = :id LIMIT 1' );
		$stmt->execute( array( 'id' => $id ) );
		$row = $stmt->fetch();
		return $row ?: null;
	}

	/** Usada pelas páginas públicas — busca o override pela chave fixa da página (ex.: 'home', 'contato'). */
	public static function findByChave( string $chave ): ?array {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare( 'SELECT * FROM seo_paginas WHERE chave = :chave LIMIT 1' );
		$stmt->execute( array( 'chave' => $chave ) );
		$row = $stmt->fetch();
		return $row ?: null;
	}

	public static function update( int $id, array $data ): bool {
		$pdo = Database::getConnection();
		$stmt = $pdo->prepare(
			'UPDATE seo_paginas SET seo_titulo = :seo_titulo, seo_descricao = :seo_descricao, seo_imagem = :seo_imagem, seo_noindex = :seo_noindex, atualizado_em = NOW() WHERE id = :id'
		);
		$data['id'] = $id;
		return $stmt->execute( $data );
	}
}
