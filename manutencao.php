<?php
/**
 * Página temporária/manutenção — exibida no lugar da home quando "Ativar
 * página temporária" está marcado em Configurações do Site (admin). Fica
 * fora do layout normal do site (sem partials/header.php e footer.php com
 * o menu completo) de propósito: é uma tela "site em construção", não uma
 * página de conteúdo — sempre acessível diretamente em /manutencao,
 * inclusive pra pré-visualização a partir do admin, mesmo com a chave desativada.
 */
require_once __DIR__ . '/admin/model/ConfiguracaoSiteModel.php';
require_once __DIR__ . '/admin/model/helpers.php';

try {
	$config = ConfiguracaoSiteModel::get();
} catch ( Throwable $e ) {
	$config = array();
}
$configSite = cms_config_site();

$titulo = trim( (string) ( $config['pagina_temporaria_titulo'] ?? '' ) );
$texto  = trim( (string) ( $config['pagina_temporaria_texto'] ?? '' ) );
if ( $titulo === '' ) { $titulo = 'Estamos em manutenção'; }
if ( $texto === '' ) { $texto = 'Nosso site está passando por atualizações. Voltamos em breve!'; }
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<base href="<?php echo BASE_URL; ?>/">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars( $titulo ); ?> — <?php echo htmlspecialchars( $configSite['nome'] ); ?></title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" href="<?php echo BASE_URL; ?>/<?php echo htmlspecialchars( $configSite['favicon_url'] ); ?>">
<link rel="stylesheet" href="<?php echo cms_asset_url( 'assets/css/style.css' ); ?>">
<style>
	/* Esta página não usa partials/header.php (sem o menu fixo do site), mas
	   herda de assets/css/style.css a regra global "body{padding-top:65px}"
	   pensada pra compensar o header fixo das páginas normais — sem esse
	   reset, sobrava um espaço em branco no topo (mais perceptível no
	   celular) e o card deixava de ficar realmente centralizado na tela. */
	html, body{ height:100%; margin:0; padding-top:0; overflow:hidden; }
	.manutencao-tela{
		min-height:100vh; min-height:100dvh; display:flex; align-items:center; justify-content:center;
		background:linear-gradient(180deg, var(--off) 0%, var(--off-2) 100%);
		padding:32px 24px; text-align:center; box-sizing:border-box;
	}
	.manutencao-card{ max-width:560px; }
	.manutencao-card img{ width:180px; height:180px; object-fit:contain; margin:0 auto 28px; border-radius:50%; box-shadow:var(--sombra); }
	.manutencao-card .marca-texto{ font-family:var(--fonte-display); font-weight:800; font-size:2.4rem; color:var(--bordo-escuro); margin-bottom:28px; }
	.manutencao-card h1{ font-size:clamp(1.5rem, 4vw, 2.2rem); }
	.manutencao-card p{ color:var(--cinza-suave); font-size:1.05rem; }
	/* Telas baixas (celular): reduz logo/espaçamentos pra o card inteiro
	   caber na altura visível sem precisar de rolagem. */
	@media (max-width:640px), (max-height:700px){
		.manutencao-tela{ padding:24px 20px; }
		.manutencao-card img{ width:120px; height:120px; margin-bottom:18px; }
		.manutencao-card .marca-texto{ font-size:1.8rem; margin-bottom:18px; }
		.manutencao-card p{ font-size:.96rem; }
	}
</style>
</head>
<body>

<div class="manutencao-tela">
	<div class="manutencao-card">
		<?php if ( $configSite['logo_url'] !== '' ) : ?>
			<img src="<?php echo BASE_URL; ?>/<?php echo htmlspecialchars( $configSite['logo_url'] ); ?>" alt="<?php echo htmlspecialchars( $configSite['nome'] ); ?>">
		<?php else : ?>
			<div class="marca-texto"><?php echo htmlspecialchars( $configSite['nome'] ); ?></div>
		<?php endif; ?>
		<h1><?php echo htmlspecialchars( $titulo ); ?></h1>
		<p><?php echo nl2br( htmlspecialchars( $texto ) ); ?></p>
	</div>
</div>

</body>
</html>
