<?php
/**
 * UploadHelper — trata o upload de uma imagem enviada por formulário,
 * salva o arquivo em assets/uploads/{subpasta}/ e devolve o caminho
 * RELATIVO (nunca o conteúdo binário) para ser guardado no banco.
 */

class UploadHelper {

	private const TIPOS_PERMITIDOS = array(
		'image/jpeg' => 'jpg',
		'image/png'  => 'png',
		'image/webp' => 'webp',
	);
	private const TAMANHO_MAXIMO = 5 * 1024 * 1024; // 5 MB

	/**
	 * @param string $campo     Nome do campo do formulário (input type="file").
	 * @param string $subpasta  Ex.: 'usuarios', 'site', 'seo'.
	 * @return string|null Caminho relativo salvo (ex.: 'assets/uploads/usuarios/xyz.jpg'),
	 *                      null se nenhum arquivo foi enviado, ou lança Exception se inválido.
	 */
	public static function salvar( string $campo, string $subpasta ): ?string {
		if ( empty( $_FILES[ $campo ] ) || $_FILES[ $campo ]['error'] === UPLOAD_ERR_NO_FILE ) {
			return null; // nenhum arquivo novo enviado
		}

		$arquivo = $_FILES[ $campo ];

		if ( $arquivo['error'] !== UPLOAD_ERR_OK ) {
			throw new RuntimeException( 'Falha no envio do arquivo (código ' . $arquivo['error'] . ').' );
		}
		if ( $arquivo['size'] > self::TAMANHO_MAXIMO ) {
			throw new RuntimeException( 'Imagem maior que 5 MB.' );
		}

		$mime = mime_content_type( $arquivo['tmp_name'] );
		if ( ! isset( self::TIPOS_PERMITIDOS[ $mime ] ) ) {
			throw new RuntimeException( 'Formato de imagem não permitido. Use JPG, PNG ou WEBP.' );
		}
		$extensao = self::TIPOS_PERMITIDOS[ $mime ];

		$pastaDestino = __DIR__ . '/../../assets/uploads/' . $subpasta;
		if ( ! is_dir( $pastaDestino ) ) {
			mkdir( $pastaDestino, 0755, true );
		}

		// Prefixo do nome do arquivo não pode ter "/" (uma $subpasta aninhada
		// quebraria o caminho final) — só o caminho da pasta de destino usa
		// $subpasta inteira.
		$prefixo = str_replace( '/', '-', $subpasta );
		$nomeArquivo = uniqid( $prefixo . '_', true ) . '.' . $extensao;
		$caminhoAbsoluto = $pastaDestino . '/' . $nomeArquivo;

		if ( ! move_uploaded_file( $arquivo['tmp_name'], $caminhoAbsoluto ) ) {
			throw new RuntimeException( 'Não foi possível salvar o arquivo no servidor.' );
		}

		return 'assets/uploads/' . $subpasta . '/' . $nomeArquivo;
	}

}
