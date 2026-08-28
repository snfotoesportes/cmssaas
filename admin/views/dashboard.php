<?php
/**
 * Painel pós-login. Requer $usuario (array de AuthController::currentUser()).
 * Sem atalhos fixos de propósito — navegação é toda pelo menu lateral
 * (ver admin/views/partials/header.php); esta tela fica em branco pra
 * receber novos recursos (indicadores, avisos, etc.) no futuro.
 */
$page_title = 'Painel';
include __DIR__ . '/partials/header.php';
?>

<h1 class="h3 mb-4">Olá, <?php echo htmlspecialchars( $usuario['nome'] ); ?>!</h1>

<?php if ( $usuario['papel'] === ROLE_ADMIN ) : ?>
	<p class="text-muted mb-4">Você está logado como <strong>administrador</strong> — acesso total ao painel.</p>
<?php else : ?>
	<p class="text-muted mb-4">Você está logado como <strong>editor</strong>. Seu acesso é definido pelas permissões que o administrador concedeu à sua conta.</p>
<?php endif; ?>

<?php include __DIR__ . '/partials/footer.php'; ?>
