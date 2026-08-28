<?php
/**
 * MigracaoController — intermediário entre a view do admin e o
 * MigracaoModel (upload avulso + execução de uma migration contra o banco
 * do ambiente atual, e histórico do que já rodou).
 */

require_once __DIR__ . '/../model/MigracaoModel.php';

class MigracaoController {

	/** @return array{sucesso:bool, arquivo:?string, erro:?string} */
	public static function receberEExecutar(): array {
		return MigracaoModel::receberEExecutar();
	}

	public static function historico(): array {
		return MigracaoModel::historico();
	}
}
