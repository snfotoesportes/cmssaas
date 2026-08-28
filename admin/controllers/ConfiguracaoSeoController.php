<?php
/**
 * ConfiguracaoSeoController — intermediário entre a view do admin e o
 * ConfiguracaoSeoModel (painel "Padrões de SEO & Analytics").
 */

require_once __DIR__ . '/../model/ConfiguracaoSeoModel.php';
require_once __DIR__ . '/../model/UploadHelper.php';

class ConfiguracaoSeoController {

	public static function getConfig(): array {
		return ConfiguracaoSeoModel::get();
	}

	/**
	 * Lê e valida o POST do formulário (+ upload da imagem padrão, se
	 * enviada). Retorna array com 'sucesso' (bool) e 'erros' (string[]).
	 */
	public static function salvarPadroes(): array {
		$erros = array();
		$data = array();

		$data['meta_descricao_padrao']          = trim( $_POST['meta_descricao_padrao'] ?? '' );
		$data['twitter_usuario']                = trim( $_POST['twitter_usuario'] ?? '' );
		$data['google_site_verification']       = trim( $_POST['google_site_verification'] ?? '' );
		$data['facebook_domain_verification']   = trim( $_POST['facebook_domain_verification'] ?? '' );
		$data['facebook_app_id']                = trim( $_POST['facebook_app_id'] ?? '' );
		$data['google_analytics_id']            = trim( $_POST['google_analytics_id'] ?? '' );

		if ( mb_strlen( $data['meta_descricao_padrao'] ) > 200 ) { $erros[] = 'Descrição padrão deve ter no máximo 200 caracteres.'; }
		if ( $data['google_analytics_id'] !== '' && ! preg_match( '/^(G|GTM)-[A-Z0-9]+$/i', $data['google_analytics_id'] ) ) {
			$erros[] = 'ID do Google Analytics/GTM inválido — use o formato "G-XXXXXXX" (GA4) ou "GTM-XXXXXXX" (Tag Manager).';
		}
		if ( $data['facebook_app_id'] !== '' && ! preg_match( '/^[0-9]+$/', $data['facebook_app_id'] ) ) {
			$erros[] = 'ID do Facebook App inválido — deve conter só números (encontrado em developers.facebook.com, nas configurações do app).';
		}

		try {
			$caminho = UploadHelper::salvar( 'og_imagem_padrao', 'seo' );
			if ( $caminho !== null ) {
				$data['og_imagem_padrao'] = $caminho;
			} else {
				$atual = ConfiguracaoSeoModel::get();
				$data['og_imagem_padrao'] = $atual['og_imagem_padrao'] ?? '';
			}
		} catch ( RuntimeException $e ) {
			$erros[] = $e->getMessage();
		}

		if ( ! empty( $erros ) ) {
			return array( 'sucesso' => false, 'erros' => $erros );
		}

		ConfiguracaoSeoModel::updatePadroes( $data );

		return array( 'sucesso' => true, 'erros' => array() );
	}
}
