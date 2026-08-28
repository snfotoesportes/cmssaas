<?php
/**
 * Endpoint AJAX chamado pelo botão "remover imagem" dos uploads simples do
 * admin (ver botão .btn-remover-imagem, listener em views/partials/footer.php).
 * Ao contrário do fluxo antigo (que só marcava um campo oculto e esperava o
 * salvar() completo do formulário, deixando o arquivo físico órfão no
 * disco), esse endpoint apaga o arquivo físico no servidor E o campo no
 * banco imediatamente ao confirmar.
 *
 * "tipo" identifica qual campo de imagem está sendo removido — cada um
 * sabe a permissão exigida, como buscar o registro atual e como gravar o
 * campo vazio. Tipos de registro único (config) e o de perfil (sempre o
 * próprio usuário logado) ignoram o "id" recebido.
 */

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/model/ConfiguracaoSiteModel.php';
require_once __DIR__ . '/model/UserModel.php';
require_once __DIR__ . '/model/SeoPaginaModel.php';
require_once __DIR__ . '/model/ConfiguracaoSeoModel.php';

header( 'Content-Type: application/json; charset=utf-8' );

function cms_remover_imagem_erro( string $mensagem, int $status = 400 ): void {
	http_response_code( $status );
	echo json_encode( array( 'sucesso' => false, 'mensagem' => $mensagem ) );
	exit;
}

if ( $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
	cms_remover_imagem_erro( 'Método não permitido.', 405 );
}
if ( ! AuthController::isLoggedIn() ) {
	cms_remover_imagem_erro( 'Sessão expirada. Recarregue a página e faça login novamente.', 401 );
}
if ( ! AuthController::csrfValido( $_POST['csrf_token'] ?? null ) ) {
	cms_remover_imagem_erro( 'Sessão expirada. Recarregue a página e tente novamente.', 419 );
}

$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
$usuarioLogadoId = (int) ( AuthController::currentUser()['id'] ?? 0 );

$tipos = array(
	'perfil' => array(
		'verificar' => fn() => true, // qualquer usuário logado edita a própria foto
		'campo'     => 'foto_url',
		'obter'     => fn() => UserModel::findById( $usuarioLogadoId ),
		'salvar'    => fn( $atual ) => UserModel::updateFoto( $usuarioLogadoId, '' ),
	),
	// Os "salvar" abaixo montam um array só com as chaves que cada
	// Model::update() realmente espera (nunca $atual inteiro): a conexão
	// roda com PDO::ATTR_EMULATE_PREPARES=false (ver Database.php), e com
	// prepares nativos o PDO rejeita execute() se o array tiver alguma
	// chave a mais que não corresponda a um placeholder da query.
	'config_logo' => array(
		'verificar' => fn() => AuthController::currentRole() === ROLE_ADMIN,
		'campo'     => 'logo_url',
		'obter'     => fn() => ConfiguracaoSiteModel::get(),
		'salvar'    => fn( $atual ) => ConfiguracaoSiteModel::updateIdentidade( array(
			'nome_site'   => $atual['nome_site'],
			'slogan'      => $atual['slogan'],
			'descricao'   => $atual['descricao'],
			'logo_url'    => '',
			'favicon_url' => $atual['favicon_url'],
		) ),
	),
	'config_favicon' => array(
		'verificar' => fn() => AuthController::currentRole() === ROLE_ADMIN,
		'campo'     => 'favicon_url',
		'obter'     => fn() => ConfiguracaoSiteModel::get(),
		'salvar'    => fn( $atual ) => ConfiguracaoSiteModel::updateIdentidade( array(
			'nome_site'   => $atual['nome_site'],
			'slogan'      => $atual['slogan'],
			'descricao'   => $atual['descricao'],
			'logo_url'    => $atual['logo_url'],
			'favicon_url' => '',
		) ),
	),
	'seo_pagina_imagem' => array(
		'verificar' => fn() => AuthController::currentRole() === ROLE_ADMIN,
		'campo'     => 'seo_imagem',
		'obter'     => fn() => $id ? SeoPaginaModel::find( $id ) : null,
		'salvar'    => fn( $atual ) => SeoPaginaModel::update( $id, array(
			'seo_titulo'    => $atual['seo_titulo'],
			'seo_descricao' => $atual['seo_descricao'],
			'seo_imagem'    => '',
			'seo_noindex'   => $atual['seo_noindex'],
		) ),
	),
	'config_seo_imagem' => array(
		'verificar' => fn() => AuthController::currentRole() === ROLE_ADMIN,
		'campo'     => 'og_imagem_padrao',
		'obter'     => fn() => ConfiguracaoSeoModel::get(),
		'salvar'    => fn( $atual ) => ConfiguracaoSeoModel::updatePadroes( array(
			'meta_descricao_padrao'    => $atual['meta_descricao_padrao'],
			'og_imagem_padrao'         => '',
			'twitter_usuario'          => $atual['twitter_usuario'],
			'google_site_verification' => $atual['google_site_verification'],
			'google_analytics_id'      => $atual['google_analytics_id'],
		) ),
	),
);

$tipo = $_POST['tipo'] ?? '';
if ( ! isset( $tipos[ $tipo ] ) ) {
	cms_remover_imagem_erro( 'Tipo de imagem inválido.', 422 );
}
$config = $tipos[ $tipo ];

if ( ! $config['verificar']() ) {
	cms_remover_imagem_erro( 'Você não tem permissão para essa ação.', 403 );
}

$atual = $config['obter']();
if ( $atual === null ) {
	cms_remover_imagem_erro( 'Registro não encontrado.', 404 );
}

$caminhoRelativo = $atual[ $config['campo'] ] ?? '';
if ( $caminhoRelativo === '' ) {
	cms_remover_imagem_erro( 'Não há imagem cadastrada para remover.', 422 );
}

// Apaga o arquivo físico ANTES de mexer no banco: se a exclusão do arquivo
// falhar (permissão, arquivo em uso, etc.), nada é alterado e o registro
// continua consistente com o que está realmente no disco. Só avança pro
// banco depois que o servidor confirma que o arquivo não existe mais.
$caminhoAbsoluto = __DIR__ . '/../' . ltrim( $caminhoRelativo, '/' );
$arquivoOk = ! is_file( $caminhoAbsoluto ) || @unlink( $caminhoAbsoluto );

if ( ! $arquivoOk ) {
	cms_remover_imagem_erro( 'Não foi possível excluir o arquivo no servidor. Nada foi alterado.', 500 );
}

$bancoOk = $config['salvar']( $atual );

if ( ! $bancoOk ) {
	cms_remover_imagem_erro( 'O arquivo foi removido do servidor, mas houve uma falha ao atualizar o banco de dados. Recarregue a página e tente novamente.', 500 );
}

echo json_encode( array( 'sucesso' => true ) );
