<?php
/**
 * Formulário de Configurações de Contato (registro único). Espera $config
 * (array), $erros (string[]) e $salvo (bool) definidos pelo entry-point.
 *
 * Nota: estes dados AINDA NÃO são lidos pelo site público — endereço,
 * telefones, e-mail e link do mapa continuam hardcoded em
 * partials/header.php, partials/footer.php e fale-conosco.php. Esta tela
 * só grava no banco; ligar o site público a esta tabela é uma tarefa
 * futura à parte.
 */
$page_title = 'Configurações de Contato';
include __DIR__ . '/../partials/header.php';
?>

<h1 class="h4 mb-3">Configurações de Contato</h1>

<div class="alert alert-warning small">
	Estes dados ainda não são exibidos no site público — as páginas continuam usando o endereço, telefones, e-mail e mapa fixos no código. Esta tela só grava as informações no banco por enquanto.
</div>

<?php if ( ! empty( $salvo ) ) : cms_swal_script( 'success', 'Configurações salvas.' ); endif; ?>
<?php cms_swal_script( 'error', $erros ?? array(), 'Não foi possível salvar' ); ?>

<form method="post" action="<?php echo BASE_URL; ?>/admin/configuracoes-contato" class="bg-white p-4 rounded shadow-sm">

	<div class="mb-3">
		<label for="endereco" class="form-label">Endereço</label>
		<input type="text" class="form-control" id="endereco" name="endereco" value="<?php echo htmlspecialchars( (string) ( $config['endereco'] ?? '' ) ); ?>" maxlength="255">
	</div>

	<div class="mb-3">
		<label for="telefone" class="form-label">Telefone fixo (exibição)</label>
		<input type="text" class="form-control" id="telefone" name="telefone" value="<?php echo htmlspecialchars( (string) ( $config['telefone'] ?? '' ) ); ?>" maxlength="40">
	</div>

	<div class="mb-3">
		<label for="email_diretoria" class="form-label">E-mail principal</label>
		<input type="email" class="form-control" id="email_diretoria" name="email_diretoria" value="<?php echo htmlspecialchars( (string) ( $config['email_diretoria'] ?? '' ) ); ?>" maxlength="150">
	</div>

	<div class="mb-3">
		<label for="email_imprensa" class="form-label">E-mail secundário</label>
		<input type="email" class="form-control" id="email_imprensa" name="email_imprensa" value="<?php echo htmlspecialchars( (string) ( $config['email_imprensa'] ?? '' ) ); ?>" maxlength="150">
		<div class="form-text">Opcional — deixe em branco se a empresa usa só um e-mail.</div>
	</div>

	<div class="mb-3">
		<label for="instagram_url" class="form-label">Link do Instagram</label>
		<input type="url" class="form-control" id="instagram_url" name="instagram_url" value="<?php echo htmlspecialchars( (string) ( $config['instagram_url'] ?? '' ) ); ?>" maxlength="255">
	</div>

	<div class="mb-3">
		<label for="facebook_url" class="form-label">Link do Facebook</label>
		<input type="url" class="form-control" id="facebook_url" name="facebook_url" value="<?php echo htmlspecialchars( (string) ( $config['facebook_url'] ?? '' ) ); ?>" maxlength="255">
	</div>

	<div class="mb-3">
		<label for="whatsapp_url" class="form-label">Link do WhatsApp (ex.: https://wa.me/5545999999999)</label>
		<input type="url" class="form-control" id="whatsapp_url" name="whatsapp_url" value="<?php echo htmlspecialchars( (string) ( $config['whatsapp_url'] ?? '' ) ); ?>" maxlength="255">
		<div class="form-text">Só um número — se a empresa atende por mais de um WhatsApp, o segundo continua sendo cadastrado só no código por enquanto.</div>
	</div>

	<div class="mb-3">
		<label for="mapa_url" class="form-label">URL do mapa incorporado (Google Maps embed)</label>
		<input type="url" class="form-control" id="mapa_url" name="mapa_url" value="<?php echo htmlspecialchars( (string) ( $config['mapa_url'] ?? '' ) ); ?>" maxlength="255">
	</div>

	<button type="submit" class="btn btn-primary">Salvar</button>
</form>

<?php include __DIR__ . '/../partials/footer.php'; ?>
