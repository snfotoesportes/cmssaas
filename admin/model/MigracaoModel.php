<?php
/**
 * MigracaoModel — executa um arquivo de migration SQL enviado por upload
 * direto contra o banco do ambiente atual (local ou produção — o mesmo
 * código serve pros dois, via Database::getConnection()), e apaga o arquivo
 * em caso de sucesso total.
 *
 * Por quê upload avulso em vez de escanear .database/migrations/ com uma
 * flag de status no arquivo: qualquer estado gravado dentro de um arquivo
 * versionado é reenviado por FTP a cada deploy, então um envio seguinte da
 * pasta sobrescreve, no servidor, um arquivo que já tinha rodado lá — a
 * execução seguinte tenta rodar de novo e quebra (coluna/tabela já existe).
 * Isso já aconteceu neste projeto. Como uma migration só precisa existir em
 * produção até rodar com sucesso uma vez, o upload avulso elimina o
 * problema pela raiz: o arquivo nunca é reenviado por deploy, só sobe uma
 * vez, manualmente, através desta tela, e some do servidor logo depois de
 * aplicado. `.database/migrations/` (git) continua só como histórico/backup
 * — não é lida por nenhum código aqui.
 *
 * O único registro que sobra depois de uma execução é uma linha na tabela
 * migracoes_log — apenas para consulta ("o que já rodei neste banco"), não
 * para decidir o que pode ou não ser reenviado.
 *
 * IMPORTANTE: MySQL faz commit implícito em comandos DDL (CREATE/ALTER
 * TABLE) — não há como desfazer automaticamente um comando DDL que já rodou
 * dentro de um arquivo se um comando seguinte do MESMO arquivo falhar. Por
 * isso a execução para imediatamente no primeiro erro, e o arquivo só é
 * apagado (e logado) se TODOS os comandos dele rodarem sem erro — em caso
 * de erro, o arquivo fica na pasta de estágio para inspeção/nova tentativa.
 */

require_once __DIR__ . '/Database.php';

class MigracaoModel {

	private const PASTA_UPLOAD    = __DIR__ . '/../../.database/uploads_pendentes';
	private const TAMANHO_MAXIMO  = 2 * 1024 * 1024; // 2 MB — script de texto, não precisa de mais que isso.

	/**
	 * Recebe o upload do campo $_FILES['migration_sql'], valida e move para
	 * a pasta de estágio preservando o nome original (sem sufixo aleatório
	 * — é esse nome que aparece no histórico depois).
	 *
	 * @return array{caminho:string, nome:string}
	 * @throws RuntimeException Em qualquer falha de validação.
	 */
	public static function receberUpload(): array {
		if ( empty( $_FILES['migration_sql'] ) || $_FILES['migration_sql']['error'] === UPLOAD_ERR_NO_FILE ) {
			throw new RuntimeException( 'Selecione um arquivo .sql para enviar.' );
		}

		$arquivo = $_FILES['migration_sql'];

		if ( $arquivo['error'] !== UPLOAD_ERR_OK ) {
			throw new RuntimeException( 'Falha no envio do arquivo (código ' . $arquivo['error'] . ').' );
		}
		if ( $arquivo['size'] > self::TAMANHO_MAXIMO ) {
			throw new RuntimeException( 'Arquivo maior que 2 MB — não parece ser uma migration válida.' );
		}
		if ( ! is_uploaded_file( $arquivo['tmp_name'] ) ) {
			throw new RuntimeException( 'Envio inválido.' );
		}
		if ( strtolower( pathinfo( $arquivo['name'], PATHINFO_EXTENSION ) ) !== 'sql' ) {
			throw new RuntimeException( 'Envie um arquivo com extensão .sql.' );
		}

		$nomeOriginal = basename( $arquivo['name'] );
		$nomeSeguro   = preg_replace( '/[^A-Za-z0-9._-]/', '_', $nomeOriginal );

		if ( ! is_dir( self::PASTA_UPLOAD ) ) {
			mkdir( self::PASTA_UPLOAD, 0755, true );
		}

		$caminhoDestino = self::PASTA_UPLOAD . '/' . $nomeSeguro;
		if ( ! move_uploaded_file( $arquivo['tmp_name'], $caminhoDestino ) ) {
			throw new RuntimeException( 'Não foi possível salvar o arquivo no servidor.' );
		}

		return array( 'caminho' => $caminhoDestino, 'nome' => $nomeSeguro );
	}

	/**
	 * Executa o arquivo já em estágio. Em sucesso, grava no histórico e
	 * apaga o arquivo. Em erro, deixa o arquivo intacto e propaga a exceção
	 * (o comando que falhou não roda os seguintes; os anteriores do mesmo
	 * arquivo, se DDL, já foram commitados e não são desfeitos).
	 *
	 * @throws PDOException
	 */
	public static function executar( string $caminho, string $nomeOriginal ): void {
		$sql = file_get_contents( $caminho );
		$pdo = Database::getConnection();
		foreach ( self::dividirComandos( $sql ) as $comando ) {
			if ( trim( $comando ) === '' ) {
				continue;
			}
			$pdo->exec( $comando );
		}

		self::garantirTabelaLog();
		$stmt = $pdo->prepare( 'INSERT INTO migracoes_log (arquivo, executado_em) VALUES (:arquivo, NOW())' );
		$stmt->execute( array( 'arquivo' => $nomeOriginal ) );

		unlink( $caminho );
	}

	/**
	 * Orquestra receberUpload() + executar() e normaliza o resultado pro
	 * controller — nunca lança, sempre devolve o que aconteceu.
	 *
	 * @return array{sucesso:bool, arquivo:?string, erro:?string}
	 */
	public static function receberEExecutar(): array {
		try {
			$upload = self::receberUpload();
		} catch ( RuntimeException $e ) {
			return array( 'sucesso' => false, 'arquivo' => null, 'erro' => $e->getMessage() );
		}

		try {
			self::executar( $upload['caminho'], $upload['nome'] );
		} catch ( PDOException $e ) {
			return array(
				'sucesso' => false,
				'arquivo' => $upload['nome'],
				'erro'    => $e->getMessage(),
			);
		}

		return array( 'sucesso' => true, 'arquivo' => $upload['nome'], 'erro' => null );
	}

	/** Últimas migrations executadas neste banco, mais recente primeiro. */
	public static function historico( int $limite = 20 ): array {
		self::garantirTabelaLog();
		$pdo  = Database::getConnection();
		$stmt = $pdo->prepare( 'SELECT arquivo, executado_em FROM migracoes_log ORDER BY executado_em DESC LIMIT :limite' );
		$stmt->bindValue( ':limite', $limite, PDO::PARAM_INT );
		$stmt->execute();
		return $stmt->fetchAll();
	}

	private static function garantirTabelaLog(): void {
		Database::getConnection()->exec(
			'CREATE TABLE IF NOT EXISTS migracoes_log (
				id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
				arquivo       VARCHAR(255) NOT NULL,
				executado_em  DATETIME     NOT NULL
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
		);
	}

	/**
	 * Quebra um script SQL em comandos individuais por ";", ignorando
	 * linhas de comentário ("-- ...") e sem quebrar em ";" que esteja
	 * dentro de uma string entre aspas simples.
	 */
	private static function dividirComandos( string $sql ): array {
		$semComentarios = array();
		foreach ( explode( "\n", $sql ) as $linha ) {
			if ( preg_match( '/^\s*--/', $linha ) ) {
				continue;
			}
			$semComentarios[] = $linha;
		}
		$sqlLimpo = implode( "\n", $semComentarios );

		$comandos = array();
		$atual = '';
		$dentroString = false;
		$tamanho = strlen( $sqlLimpo );
		for ( $i = 0; $i < $tamanho; $i++ ) {
			$char = $sqlLimpo[ $i ];
			if ( $char === "'" && ( $i === 0 || $sqlLimpo[ $i - 1 ] !== '\\' ) ) {
				$dentroString = ! $dentroString;
			}
			if ( $char === ';' && ! $dentroString ) {
				$comandos[] = $atual;
				$atual = '';
				continue;
			}
			$atual .= $char;
		}
		if ( trim( $atual ) !== '' ) {
			$comandos[] = $atual;
		}
		return $comandos;
	}
}
