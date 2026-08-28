</main>

</div>

<script src="<?php echo BASE_URL; ?>/libs/jquery/jquery.min.js"></script>
<script src="<?php echo BASE_URL; ?>/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>/libs/sweetalert2/sweetalert2.min.js"></script>
<script src="<?php echo cms_asset_url( 'assets/js/admin.js' ); ?>"></script>
<script>
/**
 * Confirmação padrão do painel para ações destrutivas/sensíveis. Qualquer
 * <form> com a classe "js-confirm" tem o submit interceptado e só é
 * enviado de fato se o usuário confirmar no SweetAlert2. Convenção para
 * módulos novos: nunca usar confirm() nativo — só essa classe + os
 * atributos data-confirm-* abaixo.
 */
document.addEventListener('submit', function (evento) {
	var form = evento.target;
	if ( ! ( form instanceof HTMLFormElement ) || ! form.classList.contains( 'js-confirm' ) ) {
		return;
	}
	evento.preventDefault();
	Swal.fire({
		icon: form.dataset.confirmIcone || 'warning',
		title: form.dataset.confirmTitulo || 'Tem certeza?',
		text: form.dataset.confirmTexto || 'Essa ação não pode ser desfeita.',
		showCancelButton: true,
		confirmButtonText: form.dataset.confirmBotao || 'Sim, confirmar',
		cancelButtonText: 'Cancelar',
		confirmButtonColor: '#dc3545',
		cancelButtonColor: '#6c757d'
	}).then(function (resultado) {
		if ( resultado.isConfirmed ) {
			HTMLFormElement.prototype.submit.call( form );
		}
	});
});
</script>
<script>
/**
 * Botão "remover imagem" sobre a prévia de um upload simples já cadastrado
 * (logo, foto de capa, etc. — ver admin/remover-imagem-ajax.php). Ao
 * contrário do fluxo antigo (só escondia a prévia e esperava o salvar()
 * completo do formulário), a exclusão agora é imediata e permanente assim
 * que confirmada — por isso o alerta explícito antes de agir, independente
 * de o resto do formulário ser salvo depois ou não.
 */
document.addEventListener( 'click', function ( evento ) {
	var botao = evento.target.closest( '.btn-remover-imagem' );
	if ( ! botao ) { return; }
	var previa = botao.closest( '[data-preview-imagem]' );
	if ( ! previa ) { return; }

	Swal.fire({
		icon: 'warning',
		title: 'Excluir esta imagem?',
		text: 'A imagem será apagada do servidor permanentemente. Essa ação não pode ser desfeita.',
		showCancelButton: true,
		confirmButtonText: 'Sim, excluir',
		cancelButtonText: 'Cancelar',
		confirmButtonColor: '#dc3545',
		cancelButtonColor: '#6c757d'
	}).then( function ( resultado ) {
		if ( ! resultado.isConfirmed ) { return; }

		botao.disabled = true;

		var dados = new FormData();
		dados.append( 'tipo', previa.dataset.tipoImagem || '' );
		dados.append( 'id', previa.dataset.idImagem || '' );
		dados.append( 'csrf_token', previa.querySelector( 'input[name="csrf_token"]' ).value );

		fetch( '<?php echo BASE_URL; ?>/admin/remover-imagem-ajax.php', { method: 'POST', body: dados } )
			.then( function ( resposta ) { return resposta.json(); } )
			.then( function ( json ) {
				if ( json.sucesso ) {
					previa.remove();
					Swal.fire({ icon: 'success', text: 'Imagem excluída com sucesso.', confirmButtonColor: '#0d6efd' });
				} else {
					botao.disabled = false;
					Swal.fire({ icon: 'error', text: json.mensagem || 'Não foi possível excluir a imagem.', confirmButtonColor: '#0d6efd' });
				}
			} )
			.catch( function () {
				botao.disabled = false;
				Swal.fire({ icon: 'error', text: 'Falha de conexão. Tente novamente.', confirmButtonColor: '#0d6efd' });
			} );
	} );
} );
</script>
<script>
/**
 * Ocultar/reexibir a sidebar do admin, pra liberar espaço de tela. O estado
 * fica salvo no localStorage (não é sessão/servidor) e é reaplicado antes do
 * corpo da página renderizar (ver script logo depois de <body> em
 * header.php), pra não piscar a sidebar aberta antes de esconder de novo.
 */
(function () {
	var CHAVE = 'cms_sidebar_colapsada';
	var btnOcultar = document.getElementById( 'sidebarToggle' );
	var btnMostrar = document.getElementById( 'sidebarShow' );

	if ( btnOcultar ) {
		btnOcultar.addEventListener( 'click', function () {
			localStorage.setItem( CHAVE, '1' );
			document.body.classList.add( 'sidebar-colapsada' );
		} );
	}
	if ( btnMostrar ) {
		btnMostrar.addEventListener( 'click', function () {
			localStorage.setItem( CHAVE, '0' );
			document.body.classList.remove( 'sidebar-colapsada' );
		} );
	}

	// No celular a sidebar vira um menu sobreposto (drawer) — fecha sozinha
	// ao clicar em qualquer item, pra já mostrar a página de destino em vez
	// de deixar o menu aberto por cima dela. No desktop ela é fixa na tela,
	// então clicar num item não deve fechar nada.
	document.querySelectorAll( '.admin-sidebar .nav-link' ).forEach( function ( link ) {
		link.addEventListener( 'click', function () {
			if ( window.innerWidth <= 768 ) {
				localStorage.setItem( CHAVE, '1' );
			}
		} );
	} );
})();
</script>
<?php cms_flash_renderizar(); ?>
</body>
</html>
