<?php
/**
 * PermissaoController — intermediário entre as views do admin e o
 * catálogo de permissões (PermissaoModel).
 *
 * Este é o catálogo de MÓDULOS que podem ser concedidos a um usuário
 * editor — não é aqui que se atribui permissão a uma pessoa (isso é
 * feito na tela de Usuários). Editar a "chave" de uma permissão só
 * tem efeito se o código do módulo correspondente também usar essa
 * chave em AuthController::requirePermission() — por isso o catálogo
 * vem pré-cadastrado com as chaves que já existem no sistema.
 */

require_once __DIR__ . '/../model/PermissaoModel.php';

class PermissaoController {

	public static function getListData(): array {
		return PermissaoModel::listAll();
	}

	public static function getForEdit( int $id ): ?array {
		return PermissaoModel::find( $id );
	}

	public static function salvar( ?int $id ): array {
		$erros = array();

		$chave     = trim( $_POST['chave'] ?? '' );
		$rotulo    = trim( $_POST['rotulo'] ?? '' );
		$descricao = trim( $_POST['descricao'] ?? '' );

		if ( $chave === '' || ! preg_match( '/^[a-z0-9_]+$/', $chave ) ) {
			$erros[] = 'Chave é obrigatória e só pode ter letras minúsculas, números e underscore (ex.: modulo_x).';
		}
		if ( $rotulo === '' ) {
			$erros[] = 'Rótulo é obrigatório.';
		}

		if ( ! empty( $erros ) ) {
			return array( 'sucesso' => false, 'erros' => $erros );
		}

		if ( $id ) {
			PermissaoModel::update( $id, $chave, $rotulo, $descricao ?: null );
		} else {
			PermissaoModel::create( $chave, $rotulo, $descricao ?: null );
		}

		return array( 'sucesso' => true, 'erros' => array() );
	}

	public static function excluir( int $id ): void {
		PermissaoModel::delete( $id );
	}
}
