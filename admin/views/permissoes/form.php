<?php
/**
 * Formulário de Permissão (criar/editar). Espera $item (array|null) e
 * $erros (string[]) definidos pelo entry-point.
 */
$page_title = ( ! empty( $item['id'] ) ? 'Editar' : 'Nova' ) . ' — Permissão';
include __DIR__ . '/../partials/header.php';
?>

<h1 class="h4 mb-3"><?php echo ! empty( $item['id'] ) ? 'Editar Permissão' : 'Nova Permissão'; ?></h1>

<?php cms_swal_script( 'error', $erros ?? array(), 'Não foi possível salvar' ); ?>

<form method="post" action="<?php echo BASE_URL; ?>/admin/permissoes/<?php echo ! empty( $item['id'] ) ? 'editar/' . (int) $item['id'] : 'novo'; ?>" class="bg-white p-4 rounded shadow-sm">

	<div class="mb-3">
		<label for="chave" class="form-label">Chave (usada no código) <span class="text-danger">*</span></label>
		<input type="text" class="form-control" id="chave" name="chave" value="<?php echo htmlspecialchars( (string) ( $item['chave'] ?? '' ) ); ?>" pattern="[a-z0-9_]+" placeholder="ex.: modulo_x" required>
		<div class="form-text">Só letras minúsculas, números e underscore. Mudar a chave de uma permissão já em uso quebra o vínculo com o módulo correspondente.</div>
	</div>

	<div class="mb-3">
		<label for="rotulo" class="form-label">Rótulo (mostrado na tela) <span class="text-danger">*</span></label>
		<input type="text" class="form-control" id="rotulo" name="rotulo" value="<?php echo htmlspecialchars( (string) ( $item['rotulo'] ?? '' ) ); ?>" required>
	</div>

	<div class="mb-3">
		<label for="descricao" class="form-label">Descrição</label>
		<textarea class="form-control" id="descricao" name="descricao" rows="2"><?php echo htmlspecialchars( (string) ( $item['descricao'] ?? '' ) ); ?></textarea>
	</div>

	<button type="submit" class="btn btn-primary">Salvar</button>
	<a href="<?php echo BASE_URL; ?>/admin/permissoes" class="btn btn-link">Cancelar</a>
</form>

<?php include __DIR__ . '/../partials/footer.php'; ?>
