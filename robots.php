<?php
/**
 * robots.txt — conteúdo fixo no código de propósito (não editável pelo
 * admin): um erro de digitação aqui poderia bloquear o site inteiro de
 * ser indexado pelo Google sem nenhum aviso. Só a linha "Sitemap:" é
 * montada dinamicamente (via cms_url_absoluta()), pra nunca ficar com
 * o domínio errado independente de onde o site estiver instalado.
 */
// cms_url_absoluta() só precisa da constante BASE_URL — nas demais
// páginas públicas ela acaba definida de carona (todo Model requer
// Database.php, que por sua vez requer config/base_url.php), mas esta
// página não usa nenhum Model, então precisa desse require explícito.
require_once __DIR__ . '/admin/config/base_url.php';
require_once __DIR__ . '/admin/model/helpers.php';

header( 'Content-Type: text/plain; charset=utf-8' );

echo "User-agent: *\n";
echo "Disallow: /admin/\n";
echo "\n";
echo 'Sitemap: ' . cms_url_absoluta( '/sitemap.xml' ) . "\n";
