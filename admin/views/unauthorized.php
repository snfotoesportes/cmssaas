<?php
$page_title = 'Acesso negado';
require_once __DIR__ . '/../controllers/AuthController.php';
include __DIR__ . '/partials/header.php';
?>

<?php cms_swal_script( 'warning', 'Seu usuário não tem permissão para acessar essa área do painel.', 'Acesso negado' ); ?>

<h1 class="h5 mt-4">Acesso negado</h1>
<a href="<?php echo BASE_URL; ?>/admin/painel" class="btn btn-secondary">Voltar ao painel</a>

<?php include __DIR__ . '/partials/footer.php'; ?>
