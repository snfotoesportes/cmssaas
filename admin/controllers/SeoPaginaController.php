<?php
/**
 * SeoPaginaController — intermediário entre as views do admin e o
 * SeoPaginaModel (edição de SEO das 8 páginas fixas do site).
 */

require_once __DIR__ . '/../model/SeoPaginaModel.php';
require_once __DIR__ . '/../model/UploadHelper.php';

class SeoPaginaController {

	public static function getListData(): array {
		return SeoPaginaModel::listAll();
	}

	public static function getForEdit( int $id ): ?array {
		return SeoPaginaModel::find( $id );
	}

	/**
	 * Lê e valida o POST do formulário (+ upload de imagem, se enviado).
	 * Retorna array com 'sucesso' (bool) e 'erros' (string[]).
	 */
	public static function salvar( int $id ): array {
		$erros = array();
		$data = array();

		$data['seo_titulo']    = trim( $_POST['seo_titulo'] ?? '' );
		$data['seo_descricao'] = trim( $_POST['seo_descricao'] ?? '' );
		$data['seo_noindex']   = isset( $_POST['seo_noindex'] ) ? 1 : 0;

		if ( mb_strlen( $data['seo_titulo'] ) > 70 ) { $erros[] = 'Título para buscadores deve ter no máximo 70 caracteres.'; }
		if ( mb_strlen( $data['seo_descricao'] ) > 200 ) { $erros[] = 'Descrição para buscadores deve ter no máximo 200 caracteres.'; }

		try {
			$caminho = UploadHelper::salvar( 'seo_imagem', 'seo' );
			if ( $caminho !== null ) {
				$data['seo_imagem'] = $caminho;
			} else {
				$atual = SeoPaginaModel::find( $id );
				$data['seo_imagem'] = $atual['seo_imagem'] ?? '';
			}
		} catch ( RuntimeException $e ) {
			$erros[] = $e->getMessage();
		}

		if ( ! empty( $erros ) ) {
			return array( 'sucesso' => false, 'erros' => $erros );
		}

		SeoPaginaModel::update( $id, $data );

		return array( 'sucesso' => true, 'erros' => array() );
	}
}
