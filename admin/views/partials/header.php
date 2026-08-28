<?php
/**
 * Cabeçalho compartilhado das telas do painel administrativo.
 * Espera (opcionalmente) $page_title definido antes do include.
 */
require_once __DIR__ . '/../../model/helpers.php';

if ( ! isset( $page_title ) ) {
	$page_title = 'Painel administrativo';
}
$usuarioLogado = class_exists( 'AuthController' ) ? AuthController::currentUser() : null;
$configSite = cms_config_site();

/** Marca o item do menu lateral como ativo comparando com a página atual. */
$paginaAtual = trim( parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
function cms_admin_ativo( string $prefixo, string $paginaAtual ): string {
	return ( strpos( $paginaAtual, $prefixo ) === 0 ) ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<base href="<?php echo BASE_URL; ?>/">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars( $page_title ); ?> — <?php echo htmlspecialchars( $configSite['nome'] ); ?> Admin</title>
<link rel="icon" href="<?php echo BASE_URL; ?>/<?php echo htmlspecialchars( $configSite['favicon_url'] ); ?>">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/libs/bootstrap/css/bootstrap.min.css">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/libs/sweetalert2/sweetalert2.css">
<style>
	.admin-wrap{ display:flex; min-height:100vh; }
	.admin-sidebar{
		width:250px; flex-shrink:0; background:#212529; color:#fff;
		display:flex; flex-direction:column; position:sticky; top:0; height:100vh; overflow-y:auto;
	}
	.admin-sidebar .brand{ padding:18px 20px; font-weight:700; border-bottom:1px solid rgba(255,255,255,.1); }
	.admin-sidebar .brand-logo{ max-height:36px; max-width:170px; object-fit:contain; }
	.btn-toggle-sidebar{
		background:transparent; border:1px solid rgba(255,255,255,.25); color:rgba(255,255,255,.8);
		width:28px; height:28px; border-radius:6px; line-height:1; cursor:pointer; font-size:1rem; flex-shrink:0;
	}
	.btn-toggle-sidebar:hover{ color:#fff; background:rgba(255,255,255,.1); }
	.sidebar-show-btn{
		display:none; position:fixed; top:14px; left:14px; z-index:1040;
		background:#212529; color:#fff; border:0; border-radius:6px; width:38px; height:38px;
		font-size:1.1rem; cursor:pointer; box-shadow:0 2px 8px rgba(0,0,0,.3);
		align-items:center; justify-content:center;
	}
	.sidebar-show-btn:hover{ background:#000; }
	body.sidebar-colapsada .admin-sidebar{ display:none; }
	body.sidebar-colapsada .sidebar-show-btn{ display:inline-flex; }
	.admin-sidebar .user-box{ padding:14px 20px; border-bottom:1px solid rgba(255,255,255,.1); font-size:.85rem; }
	.admin-sidebar .nav-link{ color:rgba(255,255,255,.75); padding:10px 20px; border-left:3px solid transparent; }
	.admin-sidebar .nav-link:hover{ color:#fff; background:rgba(255,255,255,.06); }
	.admin-sidebar .nav-link.active{ color:#fff; background:rgba(255,255,255,.1); border-left-color:var(--bs-primary); font-weight:600; }
	.admin-sidebar .logout-box{ margin-top:auto; padding:16px 20px; border-top:1px solid rgba(255,255,255,.1); }

	/* Menu sanfona: cada grupo (Configurações, Usuário) tem
	   um botão que abre/fecha a lista de itens embaixo (Bootstrap Collapse,
	   sem data-bs-parent — grupos são independentes, mais de um pode ficar
	   aberto ao mesmo tempo). O grupo que contém a página atual já abre
	   expandido (calculado no PHP, não é lembrado em localStorage: como o
	   estado ativo já resolve isso sozinho a cada navegação, não precisa). */
	.admin-sidebar .sidebar-grupo-toggle{
		display:flex; align-items:center; justify-content:space-between; width:100%;
		background:transparent; border:0; border-left:3px solid transparent; text-align:left;
		color:rgba(255,255,255,.75); padding:10px 20px; font-size:1rem; font-family:inherit; cursor:pointer;
	}
	.admin-sidebar .sidebar-grupo-toggle:hover{ color:#fff; background:rgba(255,255,255,.06); }
	.admin-sidebar .sidebar-grupo-toggle.active{ color:#fff; font-weight:600; }
	.admin-sidebar .sidebar-grupo-seta{ transition:transform .2s ease; font-size:.8rem; }
	.admin-sidebar .sidebar-grupo-toggle[aria-expanded="true"] .sidebar-grupo-seta{ transform:rotate(90deg); }
	.admin-sidebar .sidebar-grupo-itens{ display:flex; flex-direction:column; }
	.admin-sidebar .sidebar-grupo-itens .nav-link{ padding-left:38px; font-size:.92rem; }
	.admin-content{ flex:1; min-width:0; padding:28px; }
	@media (max-width:768px){
		.admin-wrap{ flex-direction:column; }
		.admin-sidebar{
			width:100%; height:100vh; position:fixed; top:0; left:0; z-index:1050;
			box-shadow:0 0 24px rgba(0,0,0,.4);
		}
		.admin-content{ padding:64px 16px 20px; }
	}

	/* Tabela avançada: cabeçalho de destaque, colunas ordenáveis e paginação (ver assets/js/admin.js) */
	.tabela-avancada thead th{ background:#212529; color:#fff; border-color:#212529; vertical-align:middle; }
	.tabela-avancada thead th.th-ordenavel{ cursor:pointer; user-select:none; white-space:nowrap; }
	.tabela-avancada thead th.th-ordenavel::after{ content:'⇅'; display:inline-block; margin-left:6px; opacity:.5; font-size:.8em; }
	.tabela-avancada thead th.th-ordenavel.th-asc::after{ content:'▲'; opacity:1; }
	.tabela-avancada thead th.th-ordenavel.th-desc::after{ content:'▼'; opacity:1; }
	.tabela-avancada .btn-icone{ display:inline-flex; align-items:center; justify-content:center; padding:.25rem .4rem; }
	.cms-paginacao .btn{ min-width:2.2rem; }

	/* Modo "cartão" no mobile: em vez de <table> com rolagem horizontal,
	   cada linha vira um cartão e cada célula empilha com o rótulo da
	   coluna acima do valor. Mesmo breakpoint da sidebar (768px). O
	   data-label de cada <td> é injetado automaticamente por
	   assets/js/admin.js a partir do texto do <th> — não precisa de
	   nenhum ajuste por listagem. */
	@media (max-width:768px){
		.tabela-avancada thead{ display:none; }
		.tabela-avancada, .tabela-avancada tbody, .tabela-avancada tr, .tabela-avancada td{ display:block; width:100%; }
		.tabela-avancada tbody tr{ position:relative; margin-bottom:14px; padding:12px 14px; border:1px solid #dee2e6; border-radius:10px; background:#fff; box-shadow:0 1px 2px rgba(0,0,0,.04); }
		.tabela-avancada tbody tr:last-child{ margin-bottom:0; }
		.tabela-avancada td{ padding:6px 0 !important; border:0 !important; text-align:left !important; background:transparent !important; box-shadow:none !important; }
		.tabela-avancada td[data-label]::before{ content:attr(data-label); display:block; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.03em; color:#868e96; margin-bottom:2px; }
	}
	.miniatura-logo{ width:40px; height:40px; object-fit:contain; border-radius:6px; border:1px solid #dee2e6; background:#fff; }
	.miniatura-logo-vazia{ display:inline-flex; align-items:center; justify-content:center; color:#adb5bd; }

	/* Botão pra remover uma imagem já cadastrada (formulários simples de
	   upload). Ver listener em assets/js/admin.js. */
	.cms-preview-imagem{ position:relative; display:inline-block; }
	.cms-preview-imagem img{ display:block; }
	.btn-remover-imagem{
		position:absolute; top:-8px; right:-8px; width:24px; height:24px; padding:0;
		display:flex; align-items:center; justify-content:center; line-height:1;
		background:#dc3545; color:#fff; border:2px solid #fff; border-radius:50%;
		font-size:14px; cursor:pointer;
	}
	.btn-remover-imagem:hover{ background:#bb2d3b; }
</style>
</head>
<body class="bg-light">
<script>
(function () {
	var colapsada = localStorage.getItem( 'cms_sidebar_colapsada' );
	if ( colapsada === null ) {
		// Sem preferência salva ainda: no celular começa oculta (mostra o
		// conteúdo da página primeiro), no desktop começa aberta, como sempre.
		colapsada = window.innerWidth <= 768 ? '1' : '0';
	}
	if ( colapsada === '1' ) { document.body.classList.add( 'sidebar-colapsada' ); }
})();
</script>

<div class="admin-wrap">

<?php if ( $usuarioLogado && ! ( class_exists( 'AuthController' ) && AuthController::precisaTrocarSenha() ) ) : ?>
	<aside class="admin-sidebar">
		<div class="brand d-flex align-items-center justify-content-between">
			<div class="d-flex align-items-center gap-2" style="min-width:0;">
				<?php if ( $configSite['logo_url'] !== '' ) : ?>
					<img src="<?php echo BASE_URL; ?>/<?php echo htmlspecialchars( $configSite['logo_url'] ); ?>" alt="<?php echo htmlspecialchars( $configSite['nome'] ); ?>" class="brand-logo">
				<?php endif; ?>
				<span class="text-truncate"><?php echo htmlspecialchars( $configSite['nome'] ); ?></span>
			</div>
			<button type="button" id="sidebarToggle" class="btn-toggle-sidebar" title="Ocultar menu" aria-label="Ocultar menu">‹</button>
		</div>
		<div class="user-box">
			<?php echo htmlspecialchars( $usuarioLogado['nome'] ); ?><br>
			<span class="badge bg-secondary mt-1"><?php echo htmlspecialchars( $usuarioLogado['papel'] ); ?></span>
		</div>
		<nav class="nav flex-column py-2">
			<a class="nav-link <?php echo cms_admin_ativo( 'admin/painel', $paginaAtual ); ?>" href="<?php echo BASE_URL; ?>/admin/painel">Painel</a>
			<?php
			/**
			 * Menu em formato sanfona: cada grupo abaixo vira um bloco
			 * colapsável (Bootstrap Collapse). 'permissao' é checado via
			 * AuthController::hasPermission(); 'role_admin' exige o papel
			 * administrador (mesmo padrão do bloco fixo que existia antes,
			 * ex.: Usuários/Permissões/Configurações do Site/SEO do Site);
			 * item sem nenhuma das duas chaves fica visível pra qualquer
			 * usuário logado (ex.: Meu Perfil). Um grupo sem nenhum item
			 * visível pro usuário atual simplesmente não é renderizado.
			 */
			$gruposMenu = array(
				array(
					'chave'  => 'configuracoes',
					'rotulo' => 'Configurações',
					'itens'  => array(
						array( 'role_admin' => true, 'rotulo' => 'Configurações do site', 'url' => '/admin/configuracoes-site' ),
						array( 'role_admin' => true, 'rotulo' => 'Configurações de Contato', 'url' => '/admin/configuracoes-contato' ),
						array( 'role_admin' => true, 'rotulo' => 'SEO do Site',           'url' => '/admin/seo' ),
					),
				),
				array(
					'chave'  => 'usuario',
					'rotulo' => 'Usuário',
					'itens'  => array(
						array( 'rotulo' => 'Meu Perfil', 'url' => '/admin/perfil' ),
						array( 'role_admin' => true, 'rotulo' => 'Usuários',    'url' => '/admin/usuarios' ),
						array( 'role_admin' => true, 'rotulo' => 'Permissões', 'url' => '/admin/permissoes' ),
					),
				),
			);
			foreach ( $gruposMenu as $grupoMenu ) :
				$itensVisiveis = array_filter( $grupoMenu['itens'], function ( $item ) {
					if ( ! empty( $item['role_admin'] ) ) { return AuthController::currentRole() === ROLE_ADMIN; }
					if ( isset( $item['permissao'] ) ) { return AuthController::hasPermission( $item['permissao'] ); }
					return true;
				} );
				if ( empty( $itensVisiveis ) ) { continue; }

				$grupoAtivo = false;
				foreach ( $itensVisiveis as $itemMenu ) {
					if ( cms_admin_ativo( ltrim( $itemMenu['url'], '/' ), $paginaAtual ) === 'active' ) { $grupoAtivo = true; break; }
				}
				$idGrupo = 'menuGrupo' . ucfirst( $grupoMenu['chave'] );
			?>
				<div class="sidebar-grupo">
					<button type="button" class="sidebar-grupo-toggle <?php echo $grupoAtivo ? 'active' : ''; ?>" data-bs-toggle="collapse" data-bs-target="#<?php echo $idGrupo; ?>" aria-expanded="<?php echo $grupoAtivo ? 'true' : 'false'; ?>" aria-controls="<?php echo $idGrupo; ?>">
						<span><?php echo htmlspecialchars( $grupoMenu['rotulo'] ); ?></span>
						<span class="sidebar-grupo-seta">›</span>
					</button>
					<div class="collapse <?php echo $grupoAtivo ? 'show' : ''; ?>" id="<?php echo $idGrupo; ?>">
						<div class="sidebar-grupo-itens">
							<?php foreach ( $itensVisiveis as $itemMenu ) : ?>
								<a class="nav-link <?php echo cms_admin_ativo( ltrim( $itemMenu['url'], '/' ), $paginaAtual ); ?>" href="<?php echo BASE_URL . $itemMenu['url']; ?>"><?php echo htmlspecialchars( $itemMenu['rotulo'] ); ?></a>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			<?php endforeach; unset( $grupoMenu, $itensVisiveis, $grupoAtivo, $idGrupo, $itemMenu ); ?>
		</nav>
		<div class="logout-box">
			<div class="mb-2">
				<?php if ( defined( 'CMS_AMBIENTE_LOCAL' ) && CMS_AMBIENTE_LOCAL ) : ?>
					<span class="badge bg-danger">Dev / Test</span>
				<?php else : ?>
					<span class="badge bg-success">Produção</span>
				<?php endif; ?>
			</div>
			<a href="<?php echo BASE_URL; ?>/admin/sair" class="btn btn-outline-light btn-sm w-100">Sair</a>
		</div>
	</aside>
	<button type="button" id="sidebarShow" class="sidebar-show-btn" title="Mostrar menu" aria-label="Mostrar menu">☰</button>
<?php endif; ?>

<main class="admin-content">

