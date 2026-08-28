<?php
/**
 * ConfiguracaoContatoController — intermediário entre a view do admin e o
 * ConfiguracaoContatoModel (dados institucionais de contato: endereço,
 * telefones, e-mails, redes sociais — registro único).
 *
 * No tpmfc essa configuração vem misturada, no mesmo controller, com o
 * inbox de mensagens do formulário público de contato (ContatoController
 * + MensagemContatoModel) — aqui só a parte de configuração institucional
 * foi trazida; o inbox de mensagens continua fora de escopo deste projeto
 * (o formulário de "Fale Conosco" é client-side, via WhatsApp).
 */

require_once __DIR__ . '/../model/ConfiguracaoContatoModel.php';

class ConfiguracaoContatoController {

	public static function getConfig(): array {
		return ConfiguracaoContatoModel::get();
	}

	/**
	 * Lê e valida o POST do formulário de contato institucional. Todos os
	 * campos são opcionais (registro único, sem campo obrigatório) — só os
	 * dois e-mails têm formato validado quando preenchidos.
	 */
	public static function salvarConfig(): array {
		$erros = array();

		$data = array(
			'endereco'        => trim( $_POST['endereco'] ?? '' ),
			'telefone'        => trim( $_POST['telefone'] ?? '' ),
			'email_diretoria' => trim( $_POST['email_diretoria'] ?? '' ),
			'email_imprensa'  => trim( $_POST['email_imprensa'] ?? '' ),
			'instagram_url'   => trim( $_POST['instagram_url'] ?? '' ),
			'facebook_url'    => trim( $_POST['facebook_url'] ?? '' ),
			'whatsapp_url'    => trim( $_POST['whatsapp_url'] ?? '' ),
			'mapa_url'        => trim( $_POST['mapa_url'] ?? '' ),
		);

		if ( $data['email_diretoria'] !== '' && ! filter_var( $data['email_diretoria'], FILTER_VALIDATE_EMAIL ) ) {
			$erros[] = 'E-mail principal inválido.';
		}
		if ( $data['email_imprensa'] !== '' && ! filter_var( $data['email_imprensa'], FILTER_VALIDATE_EMAIL ) ) {
			$erros[] = 'E-mail de imprensa inválido.';
		}

		if ( ! empty( $erros ) ) {
			return array( 'sucesso' => false, 'erros' => $erros );
		}

		ConfiguracaoContatoModel::update( $data );
		return array( 'sucesso' => true, 'erros' => array() );
	}
}
