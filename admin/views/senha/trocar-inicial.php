<?php
/**
 * Troca obrigatória de senha (primeiro acesso, ou após reset pelo
 * administrador). Espera (opcionalmente) $erros definido pelo entry-point.
 */
$page_title = 'Troque sua senha';
include __DIR__ . '/../partials/header.php';
?>

<div class="row justify-content-center">
	<div class="col-md-6 col-lg-5">
		<div class="card shadow-sm mt-5">
			<div class="card-body p-4">
				<h1 class="h4 mb-2 text-center">Defina sua senha e seu PIN</h1>
				<p class="text-muted text-center small mb-3">Por segurança, você precisa trocar sua senha provisória e definir um PIN de recuperação antes de continuar.</p>

				<?php cms_swal_script( 'error', $erros ?? array(), 'Não foi possível salvar' ); ?>

				<form method="post" action="<?php echo BASE_URL; ?>/admin/trocar-senha-inicial" novalidate>
					<div class="mb-3">
						<label for="nova_senha" class="form-label">Nova senha</label>
						<input type="password" class="form-control" id="nova_senha" name="nova_senha" required autofocus>
					</div>
					<div class="mb-3">
						<label for="confirmar_senha" class="form-label">Confirme a nova senha</label>
						<input type="password" class="form-control" id="confirmar_senha" name="confirmar_senha" required>
					</div>
					<div class="alert alert-secondary py-2 small">
						A senha precisa ter:
						<ul class="mb-0 ps-3">
							<li>Pelo menos 12 caracteres</li>
							<li>Letra maiúscula e minúscula</li>
							<li>Pelo menos um número</li>
							<li>Pelo menos um caractere especial (ex.: <code>= * $ % @ # ! ?</code>)</li>
						</ul>
					</div>

					<hr class="my-4">

					<h2 class="h6">PIN de recuperação</h2>
					<p class="text-muted small">Esse PIN é o que vai permitir você recuperar sua própria senha no futuro, sem depender de e-mail. Só você vai saber ele — guarde em lugar seguro, ninguém mais no sistema consegue ver ou recuperar esse PIN por você.</p>
					<div class="mb-3">
						<label for="pin" class="form-label">Defina seu PIN (só números)</label>
						<input type="password" inputmode="numeric" pattern="[0-9]*" class="form-control" id="pin" name="pin" required>
						<div class="form-text">Entre 6 e 10 dígitos numéricos.</div>
					</div>
					<div class="mb-3">
						<label for="confirmar_pin" class="form-label">Confirme o PIN</label>
						<input type="password" inputmode="numeric" pattern="[0-9]*" class="form-control" id="confirmar_pin" name="confirmar_pin" required>
					</div>

					<button type="submit" class="btn btn-primary w-100">Salvar</button>
				</form>
			</div>
		</div>
	</div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
