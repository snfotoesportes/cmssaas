<?php
/**
 * ConfiguracaoSiteController — intermediário entre a view do admin e o
 * ConfiguracaoSiteModel (configurações gerais do site, registro único).
 * Dois formulários independentes na mesma tela: Identidade do Site e
 * Página Temporária — por isso dois métodos de salvar, cada um validando
 * e gravando só os campos da sua própria seção.
 */

require_once __DIR__ . '/../model/ConfiguracaoSiteModel.php';
require_once __DIR__ . '/../model/UploadHelper.php';

class ConfiguracaoSiteController {

	public static function getConfig(): array {
		return ConfiguracaoSiteModel::get();
	}

	/**
	 * Lê e valida o POST do formulário "Identidade do Site". Nome é
	 * obrigatório; logo e favicon são opcionais — se nenhum arquivo novo
	 * for enviado, preserva o que já estava salvo.
	 */
	public static function salvarIdentidade(): array {
		$erros = array();
		$atual = ConfiguracaoSiteModel::get();

		$data = array(
			'nome_site'   => trim( $_POST['nome_site'] ?? '' ),
			'slogan'      => trim( $_POST['slogan'] ?? '' ),
			'descricao'   => trim( $_POST['descricao'] ?? '' ),
			'logo_url'    => $atual['logo_url'] ?? '',
			'favicon_url' => $atual['favicon_url'] ?? '',
		);

		if ( $data['nome_site'] === '' ) {
			$erros[] = 'Nome do site é obrigatório.';
		}

		// Remover o logo/favicon atual é feito por AJAX à parte (ver
		// admin/remover-imagem-ajax.php), não por este formulário — aqui
		// só entra um arquivo novo, se houver ($data já parte do valor
		// atual, lido de $atual logo acima).
		try {
			$logo = UploadHelper::salvar( 'logo', 'site' );
			if ( $logo !== null ) {
				$data['logo_url'] = $logo;
			}
			$favicon = UploadHelper::salvar( 'favicon', 'site' );
			if ( $favicon !== null ) {
				$data['favicon_url'] = $favicon;
			}
		} catch ( RuntimeException $e ) {
			$erros[] = $e->getMessage();
		}

		if ( ! empty( $erros ) ) {
			return array( 'sucesso' => false, 'erros' => $erros );
		}

		ConfiguracaoSiteModel::updateIdentidade( $data );
		return array( 'sucesso' => true, 'erros' => array() );
	}

	/**
	 * Lê e valida o POST do formulário "Página Temporária". Exige título e
	 * texto preenchidos só quando a página temporária está sendo ativada —
	 * desativada, pode ficar em branco sem problema.
	 */
	public static function salvarPaginaTemporaria(): array {
		$erros = array();

		$data = array(
			'pagina_temporaria_ativa'  => isset( $_POST['pagina_temporaria_ativa'] ) ? 1 : 0,
			'pagina_temporaria_titulo' => trim( $_POST['pagina_temporaria_titulo'] ?? '' ),
			'pagina_temporaria_texto'  => trim( $_POST['pagina_temporaria_texto'] ?? '' ),
		);

		if ( $data['pagina_temporaria_ativa'] ) {
			if ( $data['pagina_temporaria_titulo'] === '' ) {
				$erros[] = 'Título da página temporária é obrigatório para ativá-la.';
			}
			if ( $data['pagina_temporaria_texto'] === '' ) {
				$erros[] = 'Texto da página temporária é obrigatório para ativá-la.';
			}
		}

		if ( ! empty( $erros ) ) {
			return array( 'sucesso' => false, 'erros' => $erros );
		}

		ConfiguracaoSiteModel::updatePaginaTemporaria( $data );
		return array( 'sucesso' => true, 'erros' => array() );
	}
}
