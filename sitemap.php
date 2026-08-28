<?php
/**
 * sitemap.xml — gerado dinamicamente: as páginas fixas do site, exceto as
 * marcadas "noindex" em SEO > SEO por Página. Toda leitura ao banco vem em
 * try/catch — nunca quebra, na pior das hipóteses cai num XML vazio mas
 * válido (mesma convenção das páginas públicas do site).
 */
require_once __DIR__ . '/admin/model/helpers.php';
require_once __DIR__ . '/admin/model/SeoPaginaModel.php';

header( 'Content-Type: application/xml; charset=utf-8' );

$paginasFixas = array(
	'home'         => '/',
	'quem-somos'   => '/quem-somos.php',
	'servicos'     => '/servicos.php',
	'cases'        => '/cases.php',
	'fale-conosco' => '/fale-conosco.php',
);

try {
	$noindexPorChave = array();
	foreach ( SeoPaginaModel::listAll() as $p ) {
		$noindexPorChave[ $p['chave'] ] = ! empty( $p['seo_noindex'] );
	}
} catch ( Throwable $e ) {
	$noindexPorChave = array();
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ( $paginasFixas as $chave => $caminho ) : ?>
	<?php if ( ! empty( $noindexPorChave[ $chave ] ) ) { continue; } ?>
	<url>
		<loc><?php echo htmlspecialchars( cms_url_absoluta( $caminho ) ); ?></loc>
		<changefreq><?php echo $chave === 'home' ? 'daily' : 'monthly'; ?></changefreq>
		<priority><?php echo $chave === 'home' ? '1.0' : '0.6'; ?></priority>
	</url>
<?php endforeach; ?>
</urlset>
