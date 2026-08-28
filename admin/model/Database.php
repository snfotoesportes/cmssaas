<?php
/**
 * Database — conexão PDO única, compartilhada por todos os models.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/base_url.php';

class Database {

	private static ?PDO $instance = null;

	public static function getConnection(): PDO {
		if ( self::$instance === null ) {
			$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
			$options = array(
				PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
				PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
				PDO::ATTR_EMULATE_PREPARES   => false,
			);
			// Propositalmente sem try/catch aqui: quem chamar decide o que
			// fazer com a falha. Páginas do admin podem deixar o erro
			// aparecer (área protegida); páginas públicas do site devem
			// envolver a chamada em try/catch e cair para uma lista vazia,
			// para nunca quebrar a página inteira por causa do banco.
			self::$instance = new PDO( $dsn, DB_USER, DB_PASS, $options );
		}
		return self::$instance;
	}
}
