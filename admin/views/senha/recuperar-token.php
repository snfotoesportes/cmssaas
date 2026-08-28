<?php
/**
 * Passo 2 da recuperação: token válido. Espera $token, $segundosRestantes
 * e, opcionalmente, $erros, definidos pelo entry-point.
 */
$page_title = 'Nova senha';
include __DIR__ . '/../partials/header.php';
?>

<div class="row justify-content-center">
	<div class="col-md-6 col-lg-5">
		<div class="card shadow-sm mt-5">
			<div class="card-body p-4">
				<h1 class="h4 mb-2 text-center">Defina sua nova senha</h1>
				<p class="text-center small mb-3">
					Este link expira em <strong id="contador" class="text-danger">--:--</strong>
				</p>

				<?php cms_swal_script( 'error', $erros ?? array(), 'Não foi possível salvar' ); ?>

				<form method="post" action="<?php echo BASE_URL; ?>/admin/recuperar-senha/<?php echo htmlspecialchars( $token ); ?>" novalidate id="form-nova-senha">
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
					<button type="submit" class="btn btn-primary w-100" id="btn-salvar">Salvar nova senha</button>
				</form>
			</div>
		</div>
	</div>
</div>

<script>
(function () {
	var segundos = <?php echo (int) $segundosRestantes; ?>;
	var contador = document.getElementById('contador');
	var form = document.getElementById('form-nova-senha');
	var btn = document.getElementById('btn-salvar');

	function atualizar() {
		if (segundos <= 0) {
			contador.textContent = '00:00';
			btn.disabled = true;
			btn.textContent = 'Link expirado';
			clearInterval(intervalo);
			return;
		}
		var min = Math.floor(segundos / 60);
		var seg = segundos % 60;
		contador.textContent = String(min).padStart(2, '0') + ':' + String(seg).padStart(2, '0');
		segundos--;
	}

	atualizar();
	var intervalo = setInterval(atualizar, 1000);
})();
</script>

<?php include __DIR__ . '/../partials/footer.php'; ?>
