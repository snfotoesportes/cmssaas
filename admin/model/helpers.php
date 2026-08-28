<?php
/**
 * helpers.php — funções auxiliares compartilhadas entre models.
 * Sempre incluir com require_once para evitar declaração duplicada.
 */

if ( ! function_exists( 'cms_asset_url' ) ) {
	/**
	 * Monta a URL de um arquivo estático próprio (CSS/JS em assets/) com um
	 * parâmetro de versão baseado na data de modificação do arquivo no
	 * servidor (?v=timestamp). Sem isso, depois de subir uma alteração por
	 * FTP o navegador (ou qualquer cache no caminho) pode continuar servindo
	 * a cópia antiga do CSS/JS indefinidamente, porque a URL nunca muda —
	 * foi exatamente isso que causou o slogan/título continuar "sumido" no
	 * mobile em produção mesmo depois do arquivo certo já estar no servidor.
	 * Cai para a URL sem versão se o arquivo não for encontrado (nunca
	 * quebra a página por causa disso).
	 *
	 * @param string $caminhoRelativo Ex.: 'assets/css/style.css'.
	 */
	function cms_asset_url( string $caminhoRelativo ): string {
		$caminhoRelativo = ltrim( $caminhoRelativo, '/' );
		$caminhoAbsoluto = __DIR__ . '/../../' . $caminhoRelativo;
		$versao = @filemtime( $caminhoAbsoluto );
		$url = BASE_URL . '/' . $caminhoRelativo;
		return $versao !== false ? $url . '?v=' . $versao : $url;
	}
}

if ( ! function_exists( 'cms_config_site' ) ) {
	/**
	 * Nome, slogan, logotipo e favicon do site configurados em
	 * Configurações do Site (admin), com fallback seguro mesmo se o banco
	 * falhar — nunca deve quebrar uma página pública por causa disso.
	 * Usada tanto no admin (sidebar) quanto no site público (header,
	 * footer, manutenção, favicon de cada página).
	 *
	 * @return array{nome:string, slogan:string, descricao:string, logo_url:string, favicon_url:string}
	 *   logo_url vem vazio quando nenhum logo foi cadastrado (quem chama
	 *   decide o que mostrar no lugar); favicon_url sempre tem um valor,
	 *   caindo para o arquivo estático padrão do projeto; slogan e descricao
	 *   vêm vazios se não tiverem sido cadastrados (quem chama decide se
	 *   omite a linha).
	 */
	function cms_config_site(): array {
		require_once __DIR__ . '/ConfiguracaoSiteModel.php';
		try {
			$config = ConfiguracaoSiteModel::get();
		} catch ( Throwable $e ) {
			$config = array();
		}
		$nome      = trim( (string) ( $config['nome_site'] ?? '' ) );
		$slogan    = trim( (string) ( $config['slogan'] ?? '' ) );
		$descricao = trim( (string) ( $config['descricao'] ?? '' ) );
		$logo      = trim( (string) ( $config['logo_url'] ?? '' ) );
		$favicon   = trim( (string) ( $config['favicon_url'] ?? '' ) );
		return array(
			'nome'        => $nome !== '' ? $nome : 'cmssaas',
			'slogan'      => $slogan,
			'descricao'   => $descricao,
			'logo_url'    => $logo,
			'favicon_url' => $favicon !== '' ? $favicon : 'assets/img/favicon.jpg',
		);
	}
}

if ( ! function_exists( 'cms_bloquear_se_manutencao' ) ) {
	/**
	 * Redireciona pra /manutencao se a página temporária estiver ativa e
	 * ninguém estiver logado no admin. Um usuário já autenticado (qualquer
	 * papel) continua navegando pelo site normalmente mesmo com a chave
	 * ligada, pra dar pra pré-visualizar o site "por dentro" antes de
	 * desativar a manutenção pra todo mundo.
	 *
	 * Chamar bem no topo do bloco PHP de cada página pública, logo depois
	 * do require_once de admin/model/helpers.php e ANTES de qualquer saída
	 * HTML — um header('Location: ...') não funciona mais depois que a
	 * página já começou a imprimir alguma coisa (por isso essa checagem
	 * não pode morar em partials/header.php: ele só é incluído depois que
	 * o <body> já foi aberto). manutencao.php nunca chama isso, senão vira
	 * loop de redirecionamento; páginas do admin também não precisam, já
	 * que ficam atrás do próprio login independente disso.
	 */
	function cms_bloquear_se_manutencao(): void {
		require_once __DIR__ . '/ConfiguracaoSiteModel.php';
		require_once __DIR__ . '/../controllers/AuthController.php';
		try {
			$manutencaoAtiva = ConfiguracaoSiteModel::paginaTemporariaAtiva();
		} catch ( Throwable $e ) {
			return; // falha no banco aqui não pode travar a página pública
		}
		if ( $manutencaoAtiva && ! AuthController::isLoggedIn() ) {
			header( 'Location: ' . BASE_URL . '/manutencao' );
			exit;
		}
	}
}

if ( ! function_exists( 'cms_icone_editar' ) ) {
	/**
	 * Ícone (SVG inline, sem dependência externa) usado nos botões "Editar"
	 * das listagens do admin. Sempre usar dentro de um elemento com
	 * title="Editar" e um <span class="visually-hidden">Editar</span> ao lado,
	 * pra manter acessível pra leitor de tela.
	 */
	function cms_icone_editar(): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293zm-9.761 5.175-.106.106-1.528 3.821 3.821-1.528.106-.106A.5.5 0 0 1 5 12.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.5-.5V10h-.5a.5.5 0 0 1-.032-.175z"/></svg>';
	}
}

if ( ! function_exists( 'cms_icone_excluir' ) ) {
	/**
	 * Ícone (SVG inline) usado nos botões "Excluir" das listagens do admin.
	 * Mesma convenção de acessibilidade de cms_icone_editar().
	 */
	function cms_icone_excluir(): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5ZM8 5.5a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5Zm2.5.5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0V6Z"/><path d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4zM2.5 3h11V2h-11z"/></svg>';
	}
}


if ( ! function_exists( 'cms_obter_id_da_url' ) ) {
	/**
	 * Extrai o ID numérico da requisição atual. Primeiro tenta $_GET['id']
	 * (o caminho normal, vindo do querystring que o .htaccess anexa via
	 * QSA). Se não vier populado — algumas hospedagens compartilhadas têm
	 * esse tipo de falha específica com QSA do mod_rewrite — cai para
	 * extrair o número diretamente da própria URL (.../editar/5,
	 * .../excluir/5, .../ativar/5 etc.), que sempre está disponível via
	 * REQUEST_URI independente de como o servidor tratou a reescrita.
	 */
	function cms_obter_id_da_url(): ?int {
		if ( isset( $_GET['id'] ) && $_GET['id'] !== '' ) {
			return (int) $_GET['id'];
		}
		$uri = $_SERVER['REQUEST_URI'] ?? '';
		if ( preg_match( '#/(\d+)(?:[/?]|$)#', $uri, $m ) ) {
			return (int) $m[1];
		}
		return null;
	}
}

if ( ! function_exists( 'cms_senha_forte' ) ) {
	/**
	 * Valida a política de senha forte do sistema:
	 * mínimo 12 caracteres, com maiúscula, minúscula, número e
	 * caractere especial. Retorna um array de mensagens de erro
	 * (vazio = senha válida).
	 */
	function cms_senha_forte( string $senha ): array {
		$erros = array();
		if ( mb_strlen( $senha ) < 12 ) {
			$erros[] = 'A senha precisa ter pelo menos 12 caracteres.';
		}
		if ( ! preg_match( '/[A-Z]/', $senha ) ) {
			$erros[] = 'A senha precisa ter ao menos uma letra maiúscula.';
		}
		if ( ! preg_match( '/[a-z]/', $senha ) ) {
			$erros[] = 'A senha precisa ter ao menos uma letra minúscula.';
		}
		if ( ! preg_match( '/[0-9]/', $senha ) ) {
			$erros[] = 'A senha precisa ter ao menos um número.';
		}
		if ( ! preg_match( '/[^A-Za-z0-9]/', $senha ) ) {
			$erros[] = 'A senha precisa ter ao menos um caractere especial (ex.: = * $ % @ # ! ?).';
		}
		return $erros;
	}
}

if ( ! function_exists( 'cms_pin_valido' ) ) {
	/**
	 * Valida o PIN de recuperação: só dígitos, entre 6 e 10 caracteres.
	 * Retorna um array de mensagens de erro (vazio = PIN válido).
	 */
	function cms_pin_valido( string $pin ): array {
		$erros = array();
		if ( ! preg_match( '/^[0-9]{6,10}$/', $pin ) ) {
			$erros[] = 'O PIN precisa ter entre 6 e 10 dígitos numéricos (sem letras ou símbolos).';
		}
		return $erros;
	}
}

if ( ! function_exists( 'cms_swal_script' ) ) {
	/**
	 * Emite um <script> que dispara um alerta SweetAlert2 assim que a
	 * página termina de carregar. Usado tanto para reexibição imediata
	 * (ex.: erro de validação de formulário) quanto pelo consumo da
	 * flash de sessão (ver cms_flash_renderizar()).
	 *
	 * @param string       $tipo    'success' | 'error' | 'warning' | 'info' | 'question'
	 * @param string|array $mensagem Texto simples, ou array de strings (vira lista com marcadores).
	 * @param string       $titulo   Título do alerta (opcional).
	 */
	function cms_swal_script( string $tipo, $mensagem, string $titulo = '' ): void {
		$config = array(
			'icon'               => $tipo,
			'confirmButtonColor' => '#0d6efd',
		);

		if ( is_array( $mensagem ) ) {
			$mensagem = array_values( array_filter( $mensagem, static fn( $linha ) => trim( (string) $linha ) !== '' ) );
			if ( empty( $mensagem ) ) {
				return;
			}
			$html = '<ul class="text-start mb-0">';
			foreach ( $mensagem as $linha ) {
				$html .= '<li>' . htmlspecialchars( (string) $linha ) . '</li>';
			}
			$html .= '</ul>';
			$config['html'] = $html;
		} else {
			if ( trim( (string) $mensagem ) === '' ) {
				return;
			}
			$config['text'] = (string) $mensagem;
		}

		if ( $titulo !== '' ) {
			$config['title'] = $titulo;
		}
		?>
<script>document.addEventListener('DOMContentLoaded', function () { Swal.fire(<?php echo json_encode( $config, JSON_UNESCAPED_UNICODE ); ?>); });</script>
		<?php
	}
}

if ( ! function_exists( 'cms_flash_definir' ) ) {
	/**
	 * Guarda uma mensagem na sessão para ser exibida (via SweetAlert2)
	 * logo após o próximo redirecionamento — padrão para ações que
	 * terminam com header('Location: ...') (criar, editar, excluir,
	 * ativar/desativar, etc.).
	 */
	function cms_flash_definir( string $tipo, string $mensagem, string $titulo = '' ): void {
		if ( session_status() !== PHP_SESSION_ACTIVE ) {
			session_start();
		}
		$_SESSION['cms_flash'] = array(
			'tipo'     => $tipo,
			'mensagem' => $mensagem,
			'titulo'   => $titulo,
		);
	}
}

if ( ! function_exists( 'cms_flash_renderizar' ) ) {
	/**
	 * Lê e apaga a flash da sessão (se houver) e imprime o script do
	 * SweetAlert2 correspondente. Chamada uma única vez, em
	 * admin/views/partials/footer.php — não precisa ser chamada
	 * manualmente em cada página.
	 */
	function cms_flash_renderizar(): void {
		if ( session_status() !== PHP_SESSION_ACTIVE ) {
			session_start();
		}
		if ( empty( $_SESSION['cms_flash'] ) ) {
			return;
		}
		$flash = $_SESSION['cms_flash'];
		unset( $_SESSION['cms_flash'] );
		cms_swal_script( $flash['tipo'], $flash['mensagem'], $flash['titulo'] ?? '' );
	}
}

if ( ! function_exists( 'cms_url_absoluta' ) ) {
	/**
	 * Monta uma URL absoluta (com esquema e host) a partir de um caminho —
	 * BASE_URL (admin/config/base_url.php) é só um prefixo de pasta
	 * ('' ou '/subpasta'), sem esquema/host, então não serve sozinho pra
	 * tags que exigem URL completa (canonical, og:url, og:image, JSON-LD,
	 * sitemap.xml, a linha "Sitemap:" do robots.txt).
	 */
	function cms_url_absoluta( string $caminho = '' ): string {
		$esquema = ( ! empty( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] !== 'off' ) ? 'https' : 'http';
		$host    = $_SERVER['HTTP_HOST'] ?? 'localhost';
		$caminho = '/' . ltrim( $caminho, '/' );
		return $esquema . '://' . $host . BASE_URL . $caminho;
	}
}

if ( ! function_exists( 'cms_config_seo' ) ) {
	/**
	 * Configurações gerais de SEO/Analytics (Configurações > SEO do Site),
	 * com fallback seguro mesmo se o banco falhar — nunca deve quebrar uma
	 * página pública por causa disso. Mesmo molde de cms_config_site().
	 */
	function cms_config_seo(): array {
		require_once __DIR__ . '/ConfiguracaoSeoModel.php';
		try {
			$config = ConfiguracaoSeoModel::get();
		} catch ( Throwable $e ) {
			$config = array();
		}
		return array(
			'meta_descricao_padrao'    => trim( (string) ( $config['meta_descricao_padrao'] ?? '' ) ),
			'og_imagem_padrao'         => trim( (string) ( $config['og_imagem_padrao'] ?? '' ) ),
			'twitter_usuario'          => trim( (string) ( $config['twitter_usuario'] ?? '' ) ),
			'google_site_verification' => trim( (string) ( $config['google_site_verification'] ?? '' ) ),
			'facebook_domain_verification' => trim( (string) ( $config['facebook_domain_verification'] ?? '' ) ),
			'facebook_app_id'          => trim( (string) ( $config['facebook_app_id'] ?? '' ) ),
			'google_analytics_id'      => trim( (string) ( $config['google_analytics_id'] ?? '' ) ),
		);
	}
}

if ( ! function_exists( 'cms_seo_resolver' ) ) {
	/**
	 * Resolve o SEO de uma das páginas públicas fixas: busca o override
	 * cadastrado em Configurações > SEO do Site > SEO por Página (pela
	 * $chave) e cai pro título/descrição padrão de cada página (o mesmo
	 * texto que já existia ali antes deste módulo) quando não houver
	 * override, ou se a leitura ao banco falhar. $tituloPadraoRaw/
	 * $descricaoPadraoRaw devem ser texto CRU (sem htmlspecialchars) —
	 * quem chama escapa depois, na mesma atribuição de $page_title/
	 * $page_description de sempre.
	 */
	function cms_seo_resolver( string $chave, string $tituloPadraoRaw, string $descricaoPadraoRaw ): array {
		require_once __DIR__ . '/SeoPaginaModel.php';
		try {
			$pagina = SeoPaginaModel::findByChave( $chave );
		} catch ( Throwable $e ) {
			$pagina = null;
		}
		$tituloOverride    = trim( (string) ( $pagina['seo_titulo'] ?? '' ) );
		$descricaoOverride = trim( (string) ( $pagina['seo_descricao'] ?? '' ) );
		return array(
			'titulo'    => $tituloOverride !== '' ? $tituloOverride : $tituloPadraoRaw,
			'descricao' => $descricaoOverride !== '' ? $descricaoOverride : $descricaoPadraoRaw,
			'imagem'    => trim( (string) ( $pagina['seo_imagem'] ?? '' ) ),
			'noindex'   => ! empty( $pagina['seo_noindex'] ),
		);
	}
}

if ( ! function_exists( 'cms_seo_tags' ) ) {
	/**
	 * Ecoa o bloco de tags de SEO/compartilhamento de uma página pública:
	 * canonical, Open Graph, Twitter Card, robots (só quando $noindex),
	 * google-site-verification (só se configurado) e um bloco JSON-LD —
	 * NewsArticle quando $artigo é passado (para um futuro tipo de conteúdo
	 * com headline/datePublished/dateModified/autor), senão WebSite (demais
	 * páginas) — hoje nenhuma página chama com $artigo preenchido.
	 *
	 * $tituloRaw/$descricaoRaw devem ser texto CRU (sem htmlspecialchars)
	 * — a função escapa internamente; passar a versão já escapada geraria
	 * escape duplo (ex.: "&amp;amp;" em títulos com "&").
	 *
	 * $imagemRelativa é o caminho relativo já resolvido por quem chama —
	 * cai pra og_imagem_padrao (Configurações > SEO do Site) se vazio, e
	 * omite a tag de imagem por completo se nem isso existir.
	 *
	 * SEO do Facebook: além de og:* (que o Facebook também lê),
	 * facebook-domain-verification/fb:app_id vêm de Configurações > SEO
	 * do Site; og:image:width/height são calculados na hora via
	 * getimagesize() (só funciona pra imagem local, enviada por upload —
	 * é sempre o caso aqui, nenhum campo de imagem aceita URL externa
	 * digitada).
	 */
	function cms_seo_tags( string $tituloRaw, string $descricaoRaw, string $imagemRelativa = '', bool $noindex = false, ?array $artigo = null ): void {
		$configSite = cms_config_site();
		$configSeo  = cms_config_seo();

		$caminhoAtual = strtok( $_SERVER['REQUEST_URI'] ?? '/', '?' );
		$urlCanonica  = cms_url_absoluta( (string) $caminhoAtual );

		if ( $imagemRelativa === '' ) {
			$imagemRelativa = $configSeo['og_imagem_padrao'];
		}
		$urlImagem = $imagemRelativa !== '' ? cms_url_absoluta( $imagemRelativa ) : '';
		$dimensoesImagem = $imagemRelativa !== '' ? @getimagesize( __DIR__ . '/../../' . ltrim( $imagemRelativa, '/' ) ) : false;

		$tipoOg = $artigo !== null ? 'article' : 'website';
		?>
<link rel="canonical" href="<?php echo htmlspecialchars( $urlCanonica ); ?>">
<?php if ( $noindex ) : ?>
<meta name="robots" content="noindex,follow">
<?php endif; ?>
<?php if ( $configSeo['google_site_verification'] !== '' ) : ?>
<meta name="google-site-verification" content="<?php echo htmlspecialchars( $configSeo['google_site_verification'] ); ?>">
<?php endif; ?>
<?php if ( $configSeo['facebook_domain_verification'] !== '' ) : ?>
<meta name="facebook-domain-verification" content="<?php echo htmlspecialchars( $configSeo['facebook_domain_verification'] ); ?>">
<?php endif; ?>
<?php if ( $configSeo['facebook_app_id'] !== '' ) : ?>
<meta property="fb:app_id" content="<?php echo htmlspecialchars( $configSeo['facebook_app_id'] ); ?>">
<?php endif; ?>
<meta property="og:type" content="<?php echo $tipoOg; ?>">
<meta property="og:title" content="<?php echo htmlspecialchars( $tituloRaw ); ?>">
<meta property="og:description" content="<?php echo htmlspecialchars( $descricaoRaw ); ?>">
<meta property="og:url" content="<?php echo htmlspecialchars( $urlCanonica ); ?>">
<meta property="og:site_name" content="<?php echo htmlspecialchars( $configSite['nome'] ); ?>">
<meta property="og:locale" content="pt_BR">
<?php if ( $urlImagem !== '' ) : ?>
<meta property="og:image" content="<?php echo htmlspecialchars( $urlImagem ); ?>">
<meta property="og:image:alt" content="<?php echo htmlspecialchars( $tituloRaw ); ?>">
<?php if ( $dimensoesImagem !== false ) : ?>
<meta property="og:image:width" content="<?php echo (int) $dimensoesImagem[0]; ?>">
<meta property="og:image:height" content="<?php echo (int) $dimensoesImagem[1]; ?>">
<?php endif; ?>
<?php endif; ?>
<meta name="twitter:card" content="<?php echo $urlImagem !== '' ? 'summary_large_image' : 'summary'; ?>">
<meta name="twitter:title" content="<?php echo htmlspecialchars( $tituloRaw ); ?>">
<meta name="twitter:description" content="<?php echo htmlspecialchars( $descricaoRaw ); ?>">
<?php if ( $urlImagem !== '' ) : ?>
<meta name="twitter:image" content="<?php echo htmlspecialchars( $urlImagem ); ?>">
<?php endif; ?>
<?php if ( $configSeo['twitter_usuario'] !== '' ) : ?>
<meta name="twitter:site" content="<?php echo htmlspecialchars( $configSeo['twitter_usuario'] ); ?>">
<?php endif; ?>
<?php
		if ( $artigo !== null ) {
			$dataPublicacao  = ! empty( $artigo['datePublished'] ) ? date( 'c', strtotime( (string) $artigo['datePublished'] ) ) : date( 'c' );
			$dataAtualizacao = ! empty( $artigo['dateModified'] ) ? date( 'c', strtotime( (string) $artigo['dateModified'] ) ) : $dataPublicacao;
			$jsonLd = array(
				'@context'         => 'https://schema.org',
				'@type'            => 'NewsArticle',
				'headline'         => (string) ( $artigo['headline'] ?? $tituloRaw ),
				'datePublished'    => $dataPublicacao,
				'dateModified'     => $dataAtualizacao,
				'author'           => array( '@type' => 'Person', 'name' => (string) ( $artigo['autor'] ?? $configSite['nome'] ) ),
				'publisher'        => array( '@type' => 'Organization', 'name' => $configSite['nome'] ),
				'mainEntityOfPage' => array( '@type' => 'WebPage', '@id' => $urlCanonica ),
			);
			if ( $configSite['logo_url'] !== '' ) {
				$jsonLd['publisher']['logo'] = array( '@type' => 'ImageObject', 'url' => cms_url_absoluta( $configSite['logo_url'] ) );
			}
			if ( $urlImagem !== '' ) {
				$jsonLd['image'] = array( $urlImagem );
			}
		} else {
			$jsonLd = array(
				'@context' => 'https://schema.org',
				'@type'    => 'WebSite',
				'name'     => $configSite['nome'],
				'url'      => cms_url_absoluta(),
			);
		}
		?>
<script type="application/ld+json"><?php echo json_encode( $jsonLd, JSON_UNESCAPED_UNICODE ); ?></script>
		<?php
	}
}

if ( ! function_exists( 'cms_analytics_script' ) ) {
	/**
	 * Ecoa o snippet de rastreamento do Google Analytics 4 ou Google Tag
	 * Manager, conforme o prefixo do ID cadastrado em Configurações > SEO
	 * do Site ("G-..." = GA4, "GTM-..." = GTM). Nada é impresso se o
	 * campo estiver vazio.
	 */
	function cms_analytics_script(): void {
		$id = cms_config_seo()['google_analytics_id'];
		if ( $id === '' ) {
			return;
		}
		if ( stripos( $id, 'GTM-' ) === 0 ) :
			?>
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?php echo htmlspecialchars( $id ); ?>');</script>
			<?php
		else :
			?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo urlencode( $id ); ?>"></script>
<script>window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} gtag('js', new Date()); gtag('config', '<?php echo htmlspecialchars( $id ); ?>');</script>
			<?php
		endif;
	}
}

