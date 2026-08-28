<?php
/**
 * Listagem do catálogo de Permissões. Espera $itens definido pelo entry-point.
 */
$page_title = 'Permissões';
include __DIR__ . '/../partials/header.php';

$csrf = AuthController::csrfToken();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
	<h1 class="h4 mb-0">Permissões</h1>
	<a href="<?php echo BASE_URL; ?>/admin/permissoes/novo" class="btn btn-primary btn-sm">+ Nova Permissão</a>
</div>

<div class="alert alert-info py-2">
	Este é o catálogo de módulos que podem ser concedidos a um usuário <strong>editor</strong> na tela de Usuários.
	O administrador sempre tem acesso total, fixo, e não é afetado por esta tela.
	Criar uma chave nova aqui só passa a valer se o código do módulo correspondente também usar essa chave —
	fale com quem mantém o sistema antes de criar uma chave para um módulo que ainda não existe.
</div>

<div class="table-responsive">
<table class="table table-striped align-middle bg-white tabela-avancada" data-por-pagina="20">
	<thead>
		<tr>
			<th title="Identificador usado no código (AuthController::hasPermission)">Chave</th>
			<th title="Nome exibido na tela de Usuários">Rótulo</th>
			<th title="Explicação do que esse módulo libera">Descrição</th>
			<th class="text-end" data-nao-ordenavel title="Editar ou excluir o registro">Ações</th>
		</tr>
	</thead>
	<tbody>
	<?php if ( empty( $itens ) ) : ?>
		<tr><td colspan="4" class="text-muted">Nenhuma permissão cadastrada ainda.</td></tr>
	<?php else : ?>
		<?php foreach ( $itens as $item ) : ?>
		<tr>
			<td><code><?php echo htmlspecialchars( $item['chave'] ); ?></code></td>
			<td><?php echo htmlspecialchars( $item['rotulo'] ); ?></td>
			<td><?php echo htmlspecialchars( $item['descricao'] ?? '' ); ?></td>
			<td class="text-end">
				<a href="<?php echo BASE_URL; ?>/admin/permissoes/editar/<?php echo (int) $item['id']; ?>" class="btn btn-sm btn-outline-secondary btn-icone" title="Editar"><?php echo cms_icone_editar(); ?><span class="visually-hidden">Editar</span></a>
				<form method="post" action="<?php echo BASE_URL; ?>/admin/permissoes/excluir/<?php echo (int) $item['id']; ?>" style="display:inline;" class="js-confirm" data-confirm-titulo="Excluir permissão?" data-confirm-texto="Usuários que a tinham perdem o acesso a esse módulo." data-confirm-botao="Sim, excluir">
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
