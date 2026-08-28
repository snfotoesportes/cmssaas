<?php
/**
 * Token de recuperação inválido, expirado ou já usado.
 */
$page_title = 'Link inválido';
include __DIR__ . '/../partials/header.php';
?>

<div class="row justify-content-center">
	<div class="col-md-6 col-lg-5">
		<div class="card shadow-sm mt-5">
			<div class="card-body p-4 text-center">
				<h1 class="h4 mb-3">Link inválido ou expirado</h1>
				<p class="text-muted">Este link de recuperação de senha não é mais válido. Ele expira 15 minutos após ser gerado, ou pode já ter sido usado.</p>
				<a href="<?php echo BASE_URL; ?>/admin/recuperar-senha" class="btn btn-primary">Solicitar novo link</a>
				<div class="mt-3"><a href="<?php echo BASE_URL; ?>/admin/entrar" class="small">Voltar para o login</a></div>
			</div>
		</div>
	</div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
