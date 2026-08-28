<?php
/**
 * Meu Perfil — autoedição. Espera $item (array), $erros (string[]) e
 * $sucesso (bool) definidos pelo entry-point.
 */
$page_title = 'Meu Perfil';
include __DIR__ . '/../partials/header.php';
?>

<h1 class="h4 mb-3">Meu Perfil</h1>

<?php if ( $sucesso ) : cms_swal_script( 'success', 'Perfil atualizado com sucesso.' ); endif; ?>
<?php cms_swal_script( 'error', $erros ?? array(), 'Não foi possível salvar' ); ?>

<form method="post" action="<?php echo BASE_URL; ?>/admin/perfil" enctype="multipart/form-data" class="bg-white p-4 rounded shadow-sm">

	<div class="mb-3">
		<label for="foto" class="form-label">Foto de perfil</label>
		<?php if ( ! empty( $item['foto_url'] ) ) : ?>
			<div class="mb-2 cms-preview-imagem" data-preview-imagem data-tipo-imagem="perfil">
				<img src="<?php echo BASE_URL; ?>/<?php echo htmlspecialchars( $item['foto_url'] ); ?>" alt="" style="width:90px;height:90px;object-fit:cover;border-radius:50%;">
				<button type="button" class="btn-remover-imagem" title="Remover imagem">×</button>
				<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars( AuthController::csrfToken() ); ?>">
			</div>
		<?php endif; ?>
		<input type="file" class="form-control" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
		<div class="form-text">JPG, PNG ou WEBP, até 5 MB.</div>
	</div>

	<div class="mb-3">
		<label for="nome" class="form-label">Nome completo <span class="text-danger">*</span></label>
		<input type="text" class="form-control" id="nome" name="nome" value="<?php echo htmlspecialchars( (string) ( $item['nome'] ?? '' ) ); ?>" required>
	</div>

	<div class="mb-3">
		<label for="apelido" class="form-label">Nome público (usado em vez do nome completo, quando exibido)</label>
		<input type="text" class="form-control" id="apelido" name="apelido" value="<?php echo htmlspecialchars( (string) ( $item['apelido'] ?? '' ) ); ?>">
	</div>

	<div class="mb-3">
		<label for="nome_usuario" class="form-label">Nome de usuário</label>
		<input type="text" class="form-control" id="nome_usuario" name="nome_usuario" value="<?php echo htmlspecialchars( (string) ( $item['nome_usuario'] ?? '' ) ); ?>">
	</div>

	<div class="row">
		<div class="col-md-7 mb-3">
			<label for="email" class="form-label">E-mail <span class="text-danger">*</span></label>
			<input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars( (string) ( $item['email'] ?? '' ) ); ?>" required>
			<div class="form-text">É o e-mail usado pra entrar no sistema.</div>
		</div>
		<div class="col-md-5 mb-3">
			<label for="telefone" class="form-label">Telefone</label>
			<input type="text" class="form-control" id="telefone" name="telefone" value="<?php echo htmlspecialchars( (string) ( $item['telefone'] ?? '' ) ); ?>">
		</div>
	</div>

	<hr class="my-4">

	<h2 class="h6">Trocar meu PIN de recuperação</h2>
	<p class="text-muted small">Só preencha se quiser trocar o PIN atual. Deixe em branco pra manter o mesmo.</p>
	<div class="row">
		<div class="col-md-6 mb-3">
			<label for="pin" class="form-label">Novo PIN</label>
			<input type="password" inputmode="numeric" pattern="[0-9]*" class="form-control" id="pin" name="pin">
			<div class="form-text">Entre 6 e 10 dígitos numéricos.</div>
		</div>
		<div class="col-md-6 mb-3">
			<label for="confirmar_pin" class="form-label">Confirme o novo PIN</label>
			<input type="password" inputmode="numeric" pattern="[0-9]*" class="form-control" id="confirmar_pin" name="confirmar_pin">
		</div>
	</div>

	<div class="alert alert-secondary py-2 small">Sua senha não é alterada por esta tela. Para trocar a senha, fale com o administrador.</div>

	<button type="submit" class="btn btn-primary">Salvar alterações</button>
</form>

<?php include __DIR__ . '/../partials/footer.php'; ?>
