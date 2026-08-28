<?php
/**
 * Formulário de edição do SEO de uma página fixa do site. Espera $item
 * (array) e $erros (string[]) definidos pelo entry-point. Sem criação/
 * exclusão — as 8 linhas são fixas (seedadas pela migration 022).
 */
$page_title = 'SEO — ' . $item['rotulo'];
include __DIR__ . '/../partials/header.php';
?>

<h1 class="h4 mb-3">SEO — <?php echo htmlspecialchars( $item['rotulo'] ); ?></h1>

<?php cms_swal_script( 'error', $erros ?? array(), 'Não foi possível salvar' ); ?>

<form method="post" action="<?php echo BASE_URL; ?>/admin/seo/paginas/editar/<?php echo (int) $item['id']; ?>" enctype="multipart/form-data" class="bg-white p-4 rounded shadow-sm">

	<div class="mb-3">
		<label for="seo_titulo" class="form-label">Título para buscadores</label>
		<input type="text" class="form-control" id="seo_titulo" name="seo_titulo" value="<?php echo htmlspecialchars( (string) ( $item['seo_titulo'] ?? '' ) ); ?>" maxlength="70">
		<div class="form-text">Se vazio, usa o título padrão desta página. Recomendado até 70 caracteres.</div>
	</div>

	<div class="mb-3">
		<label for="seo_descricao" class="form-label">Descrição para buscadores</label>
		<textarea class="form-control" id="seo_descricao" name="seo_descricao" rows="2" maxlength="200"><?php echo htmlspecialchars( (string) ( $item['seo_descricao'] ?? '' ) ); ?></textarea>
		<div class="form-text">Se vazio, usa a descrição padrão desta página. Recomendado até 200 caracteres.</div>
	</div>

	<div class="mb-3">
		<label for="seo_imagem" class="form-label">Imagem de compartilhamento</label>
		<?php if ( ! empty( $item['seo_imagem'] ) ) : ?>
			<div class="mb-2 cms-preview-imagem" data-preview-imagem data-tipo-imagem="seo_pagina_imagem" data-id-imagem="<?php echo (int) $item['id']; ?>">
				<img src="<?php echo BASE_URL; ?>/<?php echo htmlspecialchars( $item['seo_imagem'] ); ?>" alt="" style="max-height:120px;border-radius:6px;">
				<button type="button" class="btn-remover-imagem" title="Remover imagem">×</button>
				<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars( AuthController::csrfToken() ); ?>">
			</div>
		<?php endif; ?>
		<input type="file" class="form-control" id="seo_imagem" name="seo_imagem" accept="image/jpeg,image/png,image/webp">
		<div class="form-text">
			JPG, PNG ou WEBP, até 5 MB. Se vazio, usa a imagem padrão de compartilhamento configurada em "Padrões de SEO &amp; Analytics".
			<?php echo ! empty( $item['seo_imagem'] ) ? ' Deixe em branco para manter a imagem atual.' : ''; ?>
		</div>
	</div>

	<div class="mb-3 form-check">
		<input type="checkbox" class="form-check-input" id="seo_noindex" name="seo_noindex" value="1" <?php echo ! empty( $item['seo_noindex'] ) ? 'checked' : ''; ?>>
		<label for="seo_noindex" class="form-check-label">Não exibir esta página nos resultados de busca (noindex)</label>
	</div>

	<button type="submit" class="btn btn-primary">Salvar</button>
	<a href="<?php echo BASE_URL; ?>/admin/seo" class="btn btn-link">Cancelar</a>
</form>

<?php include __DIR__ . '/../partials/footer.php'; ?>
