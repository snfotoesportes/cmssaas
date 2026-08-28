<?php
/**
 * SEO do Site, em dois painéis num acordeão: "Padrões de SEO & Analytics"
 * (formulário único, registro id=1) e "SEO por Página" (lista das 8
 * páginas fixas, edição em admin/seo-paginas-form.php). Espera $config
 * (array), $paginas (array), $erros (string[]) e $salvo (bool) definidos
 * pelo entry-point.
 */
$page_title = 'SEO do Site';
include __DIR__ . '/../partials/header.php';
?>

<h1 class="h4 mb-3">SEO do Site</h1>

<?php if ( ! empty( $salvo ) ) : cms_swal_script( 'success', 'Configurações salvas.' ); endif; ?>
<?php cms_swal_script( 'error', $erros ?? array(), 'Não foi possível salvar' ); ?>

<div class="accordion" id="accordionSeo">

	<div class="accordion-item">
		<h2 class="accordion-header" id="headingPadroesSeo">
			<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePadroesSeo" aria-expanded="true" aria-controls="collapsePadroesSeo">
				Padrões de SEO &amp; Analytics
			</button>
		</h2>
		<div id="collapsePadroesSeo" class="accordion-collapse collapse show" aria-labelledby="headingPadroesSeo" data-bs-parent="#accordionSeo">
			<div class="accordion-body">
				<form method="post" action="<?php echo BASE_URL; ?>/admin/seo" enctype="multipart/form-data">

					<div class="mb-3">
						<label for="meta_descricao_padrao" class="form-label">Descrição padrão do site</label>
						<textarea class="form-control" id="meta_descricao_padrao" name="meta_descricao_padrao" rows="2" maxlength="200"><?php echo htmlspecialchars( (string) ( $config['meta_descricao_padrao'] ?? '' ) ); ?></textarea>
						<div class="form-text">Usada só quando nem a página nem o post definem uma descrição própria — o último fallback.</div>
					</div>

					<div class="mb-3">
						<label for="og_imagem_padrao" class="form-label">Imagem padrão de compartilhamento</label>
						<?php if ( ! empty( $config['og_imagem_padrao'] ) ) : ?>
							<div class="mb-2 cms-preview-imagem" data-preview-imagem data-tipo-imagem="config_seo_imagem">
								<img src="<?php echo BASE_URL; ?>/<?php echo htmlspecialchars( $config['og_imagem_padrao'] ); ?>" alt="" style="max-height:90px;border-radius:6px;">
								<button type="button" class="btn-remover-imagem" title="Remover imagem">×</button>
								<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars( AuthController::csrfToken() ); ?>">
							</div>
						<?php endif; ?>
						<input type="file" class="form-control" id="og_imagem_padrao" name="og_imagem_padrao" accept="image/jpeg,image/png,image/webp">
						<div class="form-text">
							JPG, PNG ou WEBP, até 5 MB. Usada ao compartilhar qualquer página que não tenha uma imagem própria definida. Ideal formato paisagem (ex.: 1200×630).
							<?php echo ! empty( $config['og_imagem_padrao'] ) ? ' Deixe em branco para manter a imagem atual.' : ''; ?>
						</div>
					</div>

					<div class="mb-3">
						<label for="twitter_usuario" class="form-label">Usuário do Twitter/X</label>
						<input type="text" class="form-control" id="twitter_usuario" name="twitter_usuario" value="<?php echo htmlspecialchars( (string) ( $config['twitter_usuario'] ?? '' ) ); ?>" maxlength="50" placeholder="@cms_oficial">
						<div class="form-text">Opcional. Usado na tag de compartilhamento do Twitter/X.</div>
					</div>

					<div class="mb-3">
						<label for="google_site_verification" class="form-label">Verificação do Google Search Console</label>
						<input type="text" class="form-control" id="google_site_verification" name="google_site_verification" value="<?php echo htmlspecialchars( (string) ( $config['google_site_verification'] ?? '' ) ); ?>" maxlength="255">
						<div class="form-text">Opcional. Cole aqui só o código do atributo <code>content</code> fornecido pelo Google (Search Console → Adicionar propriedade → Tag HTML), não a tag inteira.</div>
					</div>

					<hr class="my-4">
					<h6 class="text-muted mb-3">Facebook</h6>

					<div class="mb-3">
						<label for="facebook_domain_verification" class="form-label">Verificação de domínio do Facebook</label>
						<input type="text" class="form-control" id="facebook_domain_verification" name="facebook_domain_verification" value="<?php echo htmlspecialchars( (string) ( $config['facebook_domain_verification'] ?? '' ) ); ?>" maxlength="255">
						<div class="form-text">Opcional. Cole aqui só o código do atributo <code>content</code> fornecido pelo Facebook Business Manager (Eventos do Gerenciador de Negócios → Domínios → Adicionar → Verificação por Meta tag), não a tag inteira.</div>
					</div>

					<div class="mb-3">
						<label for="facebook_app_id" class="form-label">ID do App do Facebook</label>
						<input type="text" class="form-control" id="facebook_app_id" name="facebook_app_id" value="<?php echo htmlspecialchars( (string) ( $config['facebook_app_id'] ?? '' ) ); ?>" maxlength="50" placeholder="Só números">
						<div class="form-text">Opcional. Encontrado em developers.facebook.com, nas configurações do app — habilita o Facebook Insights nos links do site compartilhados no Facebook.</div>
					</div>

					<hr class="my-4">

					<div class="mb-3">
						<label for="google_analytics_id" class="form-label">ID do Google Analytics/Tag Manager</label>
						<input type="text" class="form-control" id="google_analytics_id" name="google_analytics_id" value="<?php echo htmlspecialchars( (string) ( $config['google_analytics_id'] ?? '' ) ); ?>" maxlength="50" placeholder="G-XXXXXXX ou GTM-XXXXXXX">
						<div class="form-text">Opcional. Preenchendo, o script de rastreamento é adicionado automaticamente em todas as páginas públicas do site.</div>
					</div>

					<button type="submit" class="btn btn-primary">Salvar</button>
				</form>
			</div>
		</div>
	</div>

	<div class="accordion-item">
		<h2 class="accordion-header" id="headingSeoPorPagina">
			<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSeoPorPagina" aria-expanded="false" aria-controls="collapseSeoPorPagina">
				SEO por Página
			</button>
		</h2>
		<div id="collapseSeoPorPagina" class="accordion-collapse collapse" aria-labelledby="headingSeoPorPagina" data-bs-parent="#accordionSeo">
			<div class="accordion-body">
				<p class="text-muted small">Sobrescreve o título/descrição/imagem que aparecem nos resultados de busca e ao compartilhar cada página fixa do site. Deixe em branco pra manter o texto padrão de cada página.</p>
				<div class="table-responsive">
				<table class="table table-striped align-middle bg-white">
					<thead>
						<tr>
							<th>Página</th>
							<th>Título customizado</th>
							<th>Descrição customizada</th>
							<th>Noindex</th>
							<th class="text-end">Ações</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $paginas as $pagina ) : ?>
						<tr>
							<td><?php echo htmlspecialchars( $pagina['rotulo'] ); ?></td>
							<td><?php echo $pagina['seo_titulo'] !== null && $pagina['seo_titulo'] !== '' ? htmlspecialchars( $pagina['seo_titulo'] ) : '<span class="text-muted">Não definido</span>'; ?></td>
							<td><?php echo $pagina['seo_descricao'] !== null && $pagina['seo_descricao'] !== '' ? htmlspecialchars( mb_strimwidth( $pagina['seo_descricao'], 0, 60, '…' ) ) : '<span class="text-muted">Não definida</span>'; ?></td>
							<td><span class="badge <?php echo $pagina['seo_noindex'] ? 'bg-warning text-dark' : 'bg-secondary'; ?>"><?php echo $pagina['seo_noindex'] ? 'Sim' : 'Não'; ?></span></td>
							<td class="text-end">
								<a href="<?php echo BASE_URL; ?>/admin/seo/paginas/editar/<?php echo (int) $pagina['id']; ?>" class="btn btn-sm btn-outline-secondary btn-icone" title="Editar"><?php echo cms_icone_editar(); ?><span class="visually-hidden">Editar</span></a>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				</div>
			</div>
		</div>
	</div>

</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
