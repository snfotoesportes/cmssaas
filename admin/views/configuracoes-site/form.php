<?php
/**
 * Configurações do Site (registro único), em três seções num acordeão:
 * Identidade do Site (primeiro), Página Temporária e Banco de Dados de
 * Produção. Espera $config (array), $erros (string[]), $salvo (bool),
 * $painelAberto ('identidade' | 'pagina-temporaria' | 'migrations'),
 * $migracoesHistorico (array) e $migracoesResultado (array|null) definidos
 * pelo entry-point.
 */
$page_title = 'Configurações do Site';
include __DIR__ . '/../partials/header.php';

$painelAberto = $painelAberto ?? 'identidade';
$migracoesHistorico = $migracoesHistorico ?? array();
$migracoesResultado = $migracoesResultado ?? null;
?>

<h1 class="h4 mb-3">Configurações do Site</h1>

<?php if ( ! empty( $salvo ) ) : cms_swal_script( 'success', 'Configurações salvas.' ); endif; ?>
<?php cms_swal_script( 'error', $erros ?? array(), 'Não foi possível salvar' ); ?>
<?php if ( $migracoesResultado !== null && $migracoesResultado['sucesso'] ) : ?>
	<?php cms_swal_script( 'success', 'Migration "' . $migracoesResultado['arquivo'] . '" executada com sucesso neste banco.' ); ?>
<?php endif; ?>

<div class="accordion" id="accordionConfigSite">

	<div class="accordion-item">
		<h2 class="accordion-header" id="headingIdentidade">
			<button class="accordion-button <?php echo $painelAberto === 'identidade' ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapseIdentidade" aria-expanded="<?php echo $painelAberto === 'identidade' ? 'true' : 'false'; ?>" aria-controls="collapseIdentidade">
				Identidade do Site
			</button>
		</h2>
		<div id="collapseIdentidade" class="accordion-collapse collapse <?php echo $painelAberto === 'identidade' ? 'show' : ''; ?>" aria-labelledby="headingIdentidade" data-bs-parent="#accordionConfigSite">
			<div class="accordion-body">
				<form method="post" action="<?php echo BASE_URL; ?>/admin/configuracoes-site" enctype="multipart/form-data">
					<input type="hidden" name="formulario" value="identidade">

					<div class="mb-3">
						<label for="nome_site" class="form-label">Nome do site <span class="text-danger">*</span></label>
						<input type="text" class="form-control" id="nome_site" name="nome_site" value="<?php echo htmlspecialchars( (string) ( $config['nome_site'] ?? '' ) ); ?>" maxlength="150" required>
						<div class="form-text">Exibido no cabeçalho do site ao lado do logotipo (ou sozinho, se não houver logotipo cadastrado) e na barra lateral do admin.</div>
					</div>

					<div class="mb-3">
						<label for="slogan" class="form-label">Slogan do site</label>
						<input type="text" class="form-control" id="slogan" name="slogan" value="<?php echo htmlspecialchars( (string) ( $config['slogan'] ?? '' ) ); ?>" maxlength="150">
						<div class="form-text">Exibido abaixo do nome do site, no cabeçalho. Deixe em branco para não mostrar nenhum slogan.</div>
					</div>

					<div class="mb-3">
						<label for="descricao" class="form-label">Descrição do site</label>
						<textarea class="form-control" id="descricao" name="descricao" rows="2" maxlength="255"><?php echo htmlspecialchars( (string) ( $config['descricao'] ?? '' ) ); ?></textarea>
						<div class="form-text">Exibida no rodapé do site, abaixo do logotipo. Deixe em branco para não mostrar nenhuma descrição.</div>
					</div>

					<div class="mb-3">
						<label for="logo" class="form-label">Logotipo do site</label>
						<?php if ( ! empty( $config['logo_url'] ) ) : ?>
							<div class="mb-2 cms-preview-imagem" data-preview-imagem data-tipo-imagem="config_logo">
								<img src="<?php echo BASE_URL; ?>/<?php echo htmlspecialchars( $config['logo_url'] ); ?>" alt="" style="max-height:70px;border-radius:6px;">
								<button type="button" class="btn-remover-imagem" title="Remover imagem">×</button>
								<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars( AuthController::csrfToken() ); ?>">
							</div>
						<?php endif; ?>
						<input type="file" class="form-control" id="logo" name="logo" accept="image/jpeg,image/png,image/webp">
						<div class="form-text">
							JPG, PNG ou WEBP, até 5 MB. Aparece ao lado do nome do site, no cabeçalho e na barra lateral do admin.
							<?php echo ! empty( $config['logo_url'] ) ? ' Deixe em branco para manter o logotipo atual.' : ''; ?>
						</div>
					</div>

					<div class="mb-3">
						<label for="favicon" class="form-label">Ícone do site (aba do navegador)</label>
						<?php if ( ! empty( $config['favicon_url'] ) ) : ?>
							<div class="mb-2 cms-preview-imagem" data-preview-imagem data-tipo-imagem="config_favicon">
								<img src="<?php echo BASE_URL; ?>/<?php echo htmlspecialchars( $config['favicon_url'] ); ?>" alt="" style="max-height:40px;border-radius:4px;">
								<button type="button" class="btn-remover-imagem" title="Remover imagem">×</button>
								<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars( AuthController::csrfToken() ); ?>">
							</div>
						<?php endif; ?>
						<input type="file" class="form-control" id="favicon" name="favicon" accept="image/jpeg,image/png,image/webp">
						<div class="form-text">
							JPG, PNG ou WEBP, até 5 MB. Ideal um formato quadrado.
							<?php echo ! empty( $config['favicon_url'] ) ? ' Deixe em branco para manter o ícone atual.' : ' Se não for enviado, usa o ícone padrão do projeto.'; ?>
						</div>
					</div>

					<button type="submit" class="btn btn-primary">Salvar</button>
				</form>
			</div>
		</div>
	</div>

	<div class="accordion-item">
		<h2 class="accordion-header" id="headingPaginaTemporaria">
			<button class="accordion-button <?php echo $painelAberto === 'pagina-temporaria' ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePaginaTemporaria" aria-expanded="<?php echo $painelAberto === 'pagina-temporaria' ? 'true' : 'false'; ?>" aria-controls="collapsePaginaTemporaria">
				Página Temporária
			</button>
		</h2>
		<div id="collapsePaginaTemporaria" class="accordion-collapse collapse <?php echo $painelAberto === 'pagina-temporaria' ? 'show' : ''; ?>" aria-labelledby="headingPaginaTemporaria" data-bs-parent="#accordionConfigSite">
			<div class="accordion-body">
				<form method="post" action="<?php echo BASE_URL; ?>/admin/configuracoes-site">
					<input type="hidden" name="formulario" value="pagina_temporaria">

					<div class="form-check form-switch mb-3">
						<input type="checkbox" class="form-check-input" id="pagina_temporaria_ativa" name="pagina_temporaria_ativa" value="1" <?php echo ! empty( $config['pagina_temporaria_ativa'] ) ? 'checked' : ''; ?>>
						<label for="pagina_temporaria_ativa" class="form-check-label">Ativar página temporária no lugar da home</label>
						<div class="form-text">Com isso ativo, quem acessar a página inicial do site (<code><?php echo BASE_URL; ?>/</code>) é redirecionado para a página abaixo. O resto do site continua acessível normalmente.</div>
					</div>

					<div class="mb-3">
						<label for="pagina_temporaria_titulo" class="form-label">Título da página temporária <span class="text-danger">*</span></label>
						<input type="text" class="form-control" id="pagina_temporaria_titulo" name="pagina_temporaria_titulo" value="<?php echo htmlspecialchars( (string) ( $config['pagina_temporaria_titulo'] ?? '' ) ); ?>" maxlength="150">
						<div class="form-text">Obrigatório só se a página temporária estiver ativa.</div>
					</div>

					<div class="mb-3">
						<label for="pagina_temporaria_texto" class="form-label">Texto da página temporária <span class="text-danger">*</span></label>
						<textarea class="form-control" id="pagina_temporaria_texto" name="pagina_temporaria_texto" rows="4"><?php echo htmlspecialchars( (string) ( $config['pagina_temporaria_texto'] ?? '' ) ); ?></textarea>
						<div class="form-text">
							Obrigatório só se a página temporária estiver ativa.
						</div>
					</div>

					<div class="mb-3">
						<a href="<?php echo BASE_URL; ?>/manutencao" target="_blank" class="btn btn-outline-secondary btn-sm">Pré-visualizar página temporária</a>
					</div>

					<button type="submit" class="btn btn-primary">Salvar</button>
				</form>
			</div>
		</div>
	</div>

	<div class="accordion-item">
		<h2 class="accordion-header" id="headingMigrations">
			<button class="accordion-button <?php echo $painelAberto === 'migrations' ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapseMigrations" aria-expanded="<?php echo $painelAberto === 'migrations' ? 'true' : 'false'; ?>" aria-controls="collapseMigrations">
				Banco de Dados de Produção
			</button>
		</h2>
		<div id="collapseMigrations" class="accordion-collapse collapse <?php echo $painelAberto === 'migrations' ? 'show' : ''; ?>" aria-labelledby="headingMigrations" data-bs-parent="#accordionConfigSite">
			<div class="accordion-body">
				<p class="text-muted small">Envie um arquivo <code>.sql</code> de <code>.database/migrations/</code> para rodar direto contra o banco deste ambiente (<?php echo CMS_AMBIENTE_LOCAL ? 'local' : 'produção'; ?>, detectado automaticamente). Em caso de sucesso, o arquivo é apagado do servidor — não precisa (e não deve) ficar armazenado aqui depois de rodar. A cópia original continua no repositório, em <code>.database/migrations/</code>, como histórico.</p>

				<div class="table-responsive mb-3">
					<table class="table table-sm table-striped bg-white align-middle mb-0">
						<thead>
							<tr><th>Arquivo</th><th>Executada em</th></tr>
						</thead>
						<tbody>
						<?php if ( empty( $migracoesHistorico ) ) : ?>
							<tr><td colspan="2" class="text-muted">Nenhuma migration executada neste banco ainda.</td></tr>
						<?php else : ?>
							<?php foreach ( $migracoesHistorico as $m ) : ?>
							<tr>
								<td><code><?php echo htmlspecialchars( $m['arquivo'] ); ?></code></td>
								<td><?php echo htmlspecialchars( $m['executado_em'] ); ?></td>
							</tr>
							<?php endforeach; ?>
						<?php endif; ?>
						</tbody>
					</table>
				</div>

				<?php $textoConfirmacao = CMS_AMBIENTE_LOCAL ? 'Isso vai rodar o arquivo enviado direto contra o banco de dados local.' : 'Isso vai rodar o arquivo enviado direto contra o banco de dados de produção. Se possível, faça um backup antes de continuar.'; ?>
				<form method="post" action="<?php echo BASE_URL; ?>/admin/configuracoes-site" enctype="multipart/form-data" class="js-confirm" data-confirm-titulo="Executar esta migration?" data-confirm-texto="<?php echo htmlspecialchars( $textoConfirmacao ); ?>" data-confirm-botao="Sim, executar">
					<input type="hidden" name="formulario" value="migrations">
					<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars( AuthController::csrfToken() ); ?>">
					<div class="mb-3">
						<label for="migration_sql" class="form-label">Arquivo da migration</label>
						<input type="file" class="form-control" id="migration_sql" name="migration_sql" accept=".sql" required>
					</div>
					<button type="submit" class="btn btn-danger btn-sm">Executar migration enviada</button>
				</form>

				<?php if ( $migracoesResultado !== null && ! $migracoesResultado['sucesso'] ) : ?>
					<div class="alert alert-danger mt-3 mb-0">
						<strong>Erro ao executar<?php echo $migracoesResultado['arquivo'] ? ' <code>' . htmlspecialchars( $migracoesResultado['arquivo'] ) . '</code>' : ''; ?>.</strong>
						<p class="mb-1 mt-2">A execução foi interrompida no primeiro comando que falhou. Comandos anteriores do mesmo arquivo (CREATE/ALTER TABLE) não são desfeitos automaticamente pelo MySQL. O arquivo continua na pasta de estágio do servidor — corrija o problema e envie de novo pelo formulário acima.</p>
						<label for="erro_migration" class="form-label small fw-bold mt-2">Erro retornado</label>
						<textarea id="erro_migration" class="form-control" rows="6" readonly><?php echo htmlspecialchars( $migracoesResultado['erro'] ); ?></textarea>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>

</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
