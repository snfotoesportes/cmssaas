<?php
/**
 * View de login. Espera (opcionalmente) $erro definida pelo script que a inclui.
 */
$page_title = 'Entrar';
include __DIR__ . '/partials/header.php';
?>

<div class="row justify-content-center">
	<div class="col-md-5 col-lg-4">
		<div class="card shadow-sm mt-5">
			<div class="card-body p-4">
				<h1 class="h4 mb-3 text-center">Painel administrativo</h1>

				<?php cms_swal_script( 'error', $erro ?? '' ); ?>
				<?php if ( isset( $_GET['senha_redefinida'] ) ) : cms_swal_script( 'success', 'Senha redefinida com sucesso! Faça login com a nova senha.' ); endif; ?>

				<form method="post" action="<?php echo BASE_URL; ?>/admin/entrar" novalidate>
					<div class="mb-3">
						<label for="email" class="form-label">E-mail</label>
						<input type="email" class="form-control" id="email" name="email" required autofocus>
					</div>
					<div class="mb-3">
						<label for="senha" class="form-label">Senha</label>
						<input type="password" class="form-control" id="senha" name="senha" required>
					</div>
					<button type="submit" class="btn btn-primary w-100">Entrar</button>
				</form>
				<div class="text-center mt-3">
					<a href="<?php echo BASE_URL; ?>/admin/recuperar-senha" class="small">Esqueci minha senha</a>
				</div>
			</div>
		</div>
	</div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
