<?php
/**
 * base_url.php — detecta automaticamente em que pasta a aplicação está
 * instalada (raiz do domínio, ou uma subpasta como /meucms/), sem
 * precisar de nenhuma configuração manual.
 *
 * Define a constante BASE_URL:
 *   - Instalado na raiz do domínio  -> BASE_URL = '' (string vazia)
 *   - Instalado em /meucms/          -> BASE_URL = '/meucms'
 *
 * Todo link interno, formulário e redirecionamento do painel admin deve
 * usar BASE_URL na frente (ex.: BASE_URL . '/admin/painel'), nunca um
 * caminho absoluto fixo como '/admin/painel' sozinho — assim a aplicação
 * funciona em qualquer subpasta, ou na raiz, sem precisar editar nada
 * na hora de mudar de lugar.
 */

if ( ! defined( 'BASE_URL' ) ) {

	$baseUrl = '';

	// Método principal: compara a pasta física deste arquivo com a
	// pasta física que o servidor considera raiz do domínio.
	$raizProjeto  = realpath( __DIR__ . '/../..' ); // pasta raiz do projeto (2 níveis acima de admin/config/)
	$documentRoot = isset( $_SERVER['DOCUMENT_ROOT'] ) ? realpath( $_SERVER['DOCUMENT_ROOT'] ) : false;

	if ( $raizProjeto && $documentRoot && strpos( $raizProjeto, $documentRoot ) === 0 ) {
		$baseUrl = substr( $raizProjeto, strlen( $documentRoot ) );
	}

	// Método alternativo (reforço): se o método acima não achou nada
	// (ex.: DOCUMENT_ROOT vier vazio ou diferente do esperado nessa
	// hospedagem), tenta deduzir a subpasta a partir da URL da própria
	// requisição, comparando com o caminho físico do script atual.
	if ( $baseUrl === '' && ! empty( $_SERVER['SCRIPT_NAME'] ) && ! empty( $_SERVER['SCRIPT_FILENAME'] ) ) {
		$scriptName     = str_replace( '\\', '/', $_SERVER['SCRIPT_NAME'] );          // ex.: /meucms/admin/login.php
		$scriptFilename = str_replace( '\\', '/', $_SERVER['SCRIPT_FILENAME'] );      // ex.: /home/user/public_html/meucms/admin/login.php
		$raizProjetoUrl = str_replace( '\\', '/', $raizProjeto ?: '' );

		if ( $raizProjetoUrl !== '' && strpos( $scriptFilename, $raizProjetoUrl ) === 0 ) {
			$sufixoRelativo = substr( $scriptFilename, strlen( $raizProjetoUrl ) ); // "/admin/login.php"
			if ( $sufixoRelativo !== '' && substr( $scriptName, -strlen( $sufixoRelativo ) ) === $sufixoRelativo ) {
				$baseUrl = substr( $scriptName, 0, strlen( $scriptName ) - strlen( $sufixoRelativo ) );
			}
		}
	}

	$baseUrl = str_replace( '\\', '/', $baseUrl );
	$baseUrl = rtrim( $baseUrl, '/' );

	define( 'BASE_URL', $baseUrl );
}
