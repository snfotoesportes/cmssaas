<?php
/**
 * Formulário de Usuário (criar/editar), uso exclusivo do administrador.
 * Espera $item (array|null), $erros (string[]) e $catalogoPermissoes
 * (array) definidos pelo entry-point.
 */
$page_title = ( ! empty( $item['id'] ) ? 'Editar' : 'Novo' ) . ' — Usuário';
include __DIR__ . '/../partials/header.php';

$papelAtual = $item['papel'] ?? 'editor';
$permissoesAtuais = $item['permissoes'] ?? array();
?>

<h1 class="h4 mb-3"><?php echo ! empty( $item['id'] ) ? 'Editar Usuário' : 'Novo Usuário'; ?></h1>

<?php cms_swal_script( 'error', $erros ?? array(), 'Não foi possível salvar' ); ?>

<form method="post" action="<?php echo BASE_URL; ?>/admin/usuarios/<?php echo ! empty( $item['id'] ) ? 'editar/' . (int) $item['id'] : 'novo'; ?>" class="bg-white p-4 rounded shadow-sm">

	<div class="mb-3">
		<label for="nome" class="form-label">Nome completo <span class="text-danger">*</span></label>
		<input type="text" class="form-control" id="nome" name="nome" value="<?php echo htmlspecialchars( (string) ( $item['nome'] ?? '' ) ); ?>" required>
	</div>

	<div class="row">
		<div class="col-md-6 mb-3">
			<label for="apelido" class="form-label">Nome público (usado em vez do nome completo, quando exibido)</label>
			<input type="text" class="form-control" id="apelido" name="apelido" value="<?php echo htmlspecialchars( (string) ( $item['apelido'] ?? '' ) ); ?>">
		</div>
		<div class="col-md-6 mb-3">
			<label for="nome_usuario" class="form-label">Nome de usuário</label>
			<input type="text" class="form-control" id="nome_usuario" name="nome_usuario" value="<?php echo htmlspecialchars( (string) ( $item['nome_usuario'] ?? '' ) ); ?>">
		</div>
	</div>

	<div class="row">
		<div class="col-md-7 mb-3">
			<label for="email" class="form-label">E-mail <span class="text-danger">*</span></label>
			<input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars( (string) ( $item['email'] ?? '' ) ); ?>" required>
		</div>
		<div class="col-md-5 mb-3">
			<label for="telefone" class="form-label">Telefone</label>
			<input type="text" class="form-control" id="telefone" name="telefone" value="<?php echo htmlspecialchars( (string) ( $item['telefone'] ?? '' ) ); ?>">
		</div>
	</div>

	<div class="mb-3">
		<label for="senha" class="form-label">Senha <?php echo ! empty( $item['id'] ) ? '' : '<span class="text-danger">*</span>'; ?></label>
		<input type="password" class="form-control" id="senha" name="senha" <?php echo ! empty( $item['id'] ) ? '' : 'required'; ?>>
		<div class="form-text">
			<?php if ( ! empty( $item['id'] ) ) : ?>
				Deixe em branco para manter a senha atual. Se definir uma nova, a pessoa será obrigada a trocá-la de novo no próximo login.
			<?php else : ?>
				Mínimo 12 caracteres, com maiúscula, minúscula, número e caractere especial (ex.: <code>= * $ % @</code>). A pessoa será obrigada a trocar essa senha no primeiro acesso.
			<?php endif; ?>
		</div>
	</div>

	<?php if ( ! empty( $item['id'] ) ) : ?>
	<div class="mb-3">
		<label for="pin" class="form-label">PIN de recuperação</label>
		<input type="password" inputmode="numeric" pattern="[0-9]*" class="form-control" id="pin" name="pin">
		<div class="form-text">Deixe em branco para manter o PIN atual. Preencha só se quiser forçar um novo PIN para essa pessoa (6 a 10 dígitos).</div>
	</div>
	<?php endif; ?>

	<div class="mb-3">
		<label for="papel" class="form-label">Papel</label>
		<select class="form-select" id="papel" name="papel" onchange="document.getElementById('bloco-permissoes').style.display = (this.value === 'editor') ? 'block' : 'none';">
			<option value="editor" <?php echo ( $papelAtual === 'editor' ) ? 'selected' : ''; ?>>editor</option>
			<option value="administrador" <?php echo ( $papelAtual === 'administrador' ) ? 'selected' : ''; ?>>administrador</option>
		</select>
		<div class="form-text">Administrador tem acesso total ao sistema sempre, inclusive à tela de Usuários — não é possível restringir isso.</div>
	</div>

	<div id="bloco-permissoes" class="mb-3 p-3 border rounded" style="<?php echo ( $papelAtual === 'administrador' ) ? 'display:none;' : ''; ?>">
		<label class="form-label fw-bold">Permissões (módulos que este editor pode acessar)</label>
		<?php if ( empty( $catalogoPermissoes ) ) : ?>
			<p class="text-muted mb-0">Nenhuma permissão cadastrada no catálogo ainda.</p>
		<?php else : ?>
			<?php foreach ( $catalogoPermissoes as $p ) : ?>
				<div class="form-check">
					<input type="checkbox" class="form-check-input" id="perm-<?php echo (int) $p['id']; ?>" name="permissoes[]" value="<?php echo htmlspecialchars( $p['chave'] ); ?>" <?php echo in_array( $p['chave'], $permissoesAtuais, true ) ? 'checked' : ''; ?>>
					<label for="perm-<?php echo (int) $p['id']; ?>" class="form-check-label">
						<?php echo htmlspecialchars( $p['rotulo'] ); ?>
						<?php if ( ! empty( $p['descricao'] ) ) : ?><small class="text-muted d-block"><?php echo htmlspecialchars( $p['descricao'] ); ?></small><?php endif; ?>
					</label>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>

	<button type="submit" class="btn btn-primary">Salvar</button>
	<a href="<?php echo BASE_URL; ?>/admin/usuarios" class="btn btn-link">Cancelar</a>
</form>

<?php include __DIR__ . '/../partials/footer.php'; ?>
