<?php
/**
 * Listagem de Usuários. Espera $itens definido pelo entry-point.
 */
$page_title = 'Usuários';
include __DIR__ . '/../partials/header.php';

$csrf = AuthController::csrfToken();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
	<h1 class="h4 mb-0">Usuários</h1>
	<a href="<?php echo BASE_URL; ?>/admin/usuarios/novo" class="btn btn-primary btn-sm">+ Novo Usuário</a>
</div>

<?php cms_swal_script( 'error', $erroExclusao ?? '' ); ?>

<div class="table-responsive">
<table class="table table-striped align-middle bg-white tabela-avancada" data-por-pagina="20">
	<thead>
		<tr>
			<th title="Nome completo">Nome</th>
			<th title="Nome público, usado em vez do nome completo, quando exibido">Apelido</th>
			<th title="E-mail de login">E-mail</th>
			<th title="Administrador (acesso total) ou editor (acesso por permissão)">Papel</th>
			<th title="Se a senha ainda é provisória (precisa trocar no login)">Senha</th>
			<th title="Bloqueio automático por excesso de tentativas erradas de login ou PIN">Bloqueio</th>
			<th title="Usuário pode entrar no sistema">Ativo</th>
			<th class="text-end" data-nao-ordenavel title="Editar ou excluir o registro">Ações</th>
		</tr>
	</thead>
	<tbody>
	<?php if ( empty( $itens ) ) : ?>
		<tr><td colspan="8" class="text-muted">Nenhum usuário cadastrado ainda.</td></tr>
	<?php else : ?>
		<?php foreach ( $itens as $item ) : ?>
		<?php
			$bloqueadoLogin = ! empty( $item['bloqueado_ate'] ) && strtotime( $item['bloqueado_ate'] ) > time();
			$bloqueadoPin   = ! empty( $item['pin_bloqueado_ate'] ) && strtotime( $item['pin_bloqueado_ate'] ) > time();
		?>
		<tr>
			<td><?php echo htmlspecialchars( $item['nome'] ); ?></td>
			<td><?php echo htmlspecialchars( $item['apelido'] ?? '—' ); ?></td>
			<td><?php echo htmlspecialchars( $item['email'] ); ?></td>
			<td>
				<?php if ( $item['papel'] === 'administrador' ) : ?>
					<span class="badge bg-dark">administrador</span>
				<?php else : ?>
					<span class="badge bg-info text-dark">editor</span>
				<?php endif; ?>
			</td>
			<td data-valor="<?php echo ! empty( $item['senha_provisoria'] ) ? 1 : 0; ?>">
				<?php if ( ! empty( $item['senha_provisoria'] ) ) : ?>
					<span class="badge bg-warning text-dark" title="Ainda não trocou a senha provisória">Provisória</span>
				<?php else : ?>
					<span class="badge bg-success">Definida</span>
				<?php endif; ?>
			</td>
			<td data-valor="<?php echo ( $bloqueadoLogin || $bloqueadoPin ) ? 1 : 0; ?>">
				<?php if ( $bloqueadoLogin || $bloqueadoPin ) : ?>
					<span class="badge bg-danger">
						<?php echo $bloqueadoLogin ? 'Login bloqueado' : ''; ?><?php echo ( $bloqueadoLogin && $bloqueadoPin ) ? ' + ' : ''; ?><?php echo $bloqueadoPin ? 'PIN bloqueado' : ''; ?>
					</span>
					<form method="post" action="<?php echo BASE_URL; ?>/admin/usuarios/desbloquear/<?php echo (int) $item['id']; ?>" style="display:inline;" class="js-confirm" data-confirm-icone="question" data-confirm-titulo="Desbloquear usuário?" data-confirm-texto="Isso libera o acesso antes do prazo automático expirar." data-confirm-botao="Sim, desbloquear">
						<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars( $csrf ); ?>">
						<button type="submit" class="btn btn-sm btn-outline-danger ms-1">Desbloquear</button>
					</form>
				<?php else : ?>
					<span class="text-muted small">—</span>
				<?php endif; ?>
			</td>
			<td data-valor="<?php echo $item['ativo'] ? 1 : 0; ?>">
				<form method="post" action="<?php echo BASE_URL; ?>/admin/usuarios/ativar/<?php echo (int) $item['id']; ?>" style="display:inline;">
					<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars( $csrf ); ?>">
					<button type="submit" class="badge <?php echo $item['ativo'] ? 'bg-success' : 'bg-secondary'; ?> border-0" style="cursor:pointer;">
						<?php echo $item['ativo'] ? 'Sim' : 'Não'; ?>
					</button>
				</form>
			</td>
			<td class="text-end">
				<a href="<?php echo BASE_URL; ?>/admin/usuarios/editar/<?php echo (int) $item['id']; ?>" class="btn btn-sm btn-outline-secondary btn-icone" title="Editar"><?php echo cms_icone_editar(); ?><span class="visually-hidden">Editar</span></a>
				<form method="post" action="<?php echo BASE_URL; ?>/admin/usuarios/excluir/<?php echo (int) $item['id']; ?>" style="display:inline;" class="js-confirm" data-confirm-titulo="Excluir usuário?" data-confirm-texto="Essa ação não pode ser desfeita." data-confirm-botao="Sim, excluir">
					<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars( $csrf ); ?>">
					<button type="submit" class="btn btn-sm btn-outline-danger btn-icone" title="Excluir"><?php echo cms_icone_excluir(); ?><span class="visually-hidden">Excluir</span></button>
				</form>
			</td>
		</tr>
		<?php endforeach; ?>
	<?php endif; ?>
	</tbody>
</table>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
