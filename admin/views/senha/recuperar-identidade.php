<?php
/**
 * Passo 1 da recuperação de senha: nome + e-mail. Espera
 * (opcionalmente) $erro definida pelo entry-point.
 */
$page_title = 'Recuperar senha';
include __DIR__ . '/../partials/header.php';
?>

<div class="row justify-content-center">
	<div class="col-md-6 col-lg-5">
		<div class="card shadow-sm mt-5">
			<div class="card-body p-4">
				<h1 class="h4 mb-2 text-center">Recuperar senha</h1>
				<p class="text-muted text-center small mb-3">Informe seu nome de cadastro e o PIN de recuperação que você definiu no primeiro acesso. Se baterem com uma conta ativa, você poderá definir uma nova senha na sequência.</p>

				<?php cms_swal_script( 'error', $erro ?? '' ); ?>

				<form method="post" action="<?php echo BASE_URL; ?>/admin/recuperar-senha" novalidate>
					<div class="mb-3">
						<label for="nome" class="form-label">Nome completo (igual ao cadastro)</label>
						<input type="text" class="form-control" id="nome" name="nome" required autofocus>
					</div>
					<div class="mb-3">
						<label for="pin" class="form-label">PIN de recuperação</label>
						<input type="password" inputmode="numeric" pattern="[0-9]*" class="form-control" id="pin" name="pin" required>
						<div class="form-text">O PIN numérico que você definiu na primeira vez que trocou sua senha.</div>
					</div>
					<button type="submit" class="btn btn-primary w-100">Continuar</button>
				</form>
				<div class="text-center mt-3">
					<a href="<?php echo BASE_URL; ?>/admin/entrar" class="small">Voltar para o login</a>
				</div>
				<p class="text-center small text-muted mt-3">Não lembra o PIN? Fale com o administrador do sistema para redefinir sua senha manualmente.</p>
			</div>
		</div>
	</div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
