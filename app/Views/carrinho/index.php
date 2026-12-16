<?php $partial('layouts/cabecalho'); ?>

<style type="text/css">
	body{
		background:#f2f2f2;
	}
</style>

<div class="main-container">

	<nav class="navbar bg-light fixed-top" style="box-shadow: 0px 3px 5px rgba(0, 0, 0, 0.20);">
		<div class="container-fluid">
			<div class="navbar-brand">
				<a href="<?= $e($url('')) ?>"><big><i class="bi bi-arrow-left"></i></big></a>
				<span style="margin-left: 15px">RESUMO DO PEDIDO</span>
				<?php if (!empty($nomeMesaSessao)): ?>
					<span class="badge bg-danger ms-1" style="font-size:11px;"><?= $e((string) $nomeMesaSessao) ?></span>
				<?php endif; ?>
			</div>

			<a class="text-dark" href="<?= $e($url('')) ?>">
				<div class="d-flex carrinho" style="color:blue">
					<small><small>Comprar Mais?</small></small>
				</div>
			</a>
		</div>
	</nav>


	<ol class="list-group" style="margin-top: 65px; margin-bottom: 95px; overflow: auto; height:100%; scrollbar-width: thin;" id="listar-itens-carrinho">

	</ol>


</div>

<div class="area-pedidos">
	<div class="total-pedido">
		<big>
			<span><b>SUB TOTAL</b></span>
			<span class="direita"> <b>R$ <span id="total-do-pedido">0,00</span></b></span>
		</big>
	</div>


	<div class="d-grid gap-2 mt-4 abaixo">
		<?php if (empty($nomeMesaSessao)): ?>
			<a href="<?= $e($url('finalizar')) ?>" class="btn btn-primary botao-carrinho">Finalizar Pedido</a>
		<?php else: ?>
			<a href="<?= $e($url('')) ?>" class="btn btn-success botao-carrinho">Continuar Lançando na <?= $e((string) $nomeMesaSessao) ?></a>
		<?php endif; ?>
	</div>
</div>


<!-- Modal Observações -->
<div class="modal fade" id="modalObs" tabindex="-1" aria-labelledby="modalObsLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="modalObsLabel"><span id="nome_item"></span></h5>
				<button type="button" id="btn-fechar-obs" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<form id="form-obs">
				<div class="modal-body">
					<div class="destaque-qtd">
						<b>OBSERVAÇÕES</b>
						<div class="form-group mt-3">
							<textarea maxlength="255" class="form-control" name="obs" id="obs"></textarea>
						</div>
					</div>

					<input type="hidden" name="id" id="id_obs">
					<br><small><div id="mensagem-obs" align="center"></div></small>
				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Salvar</button>
				</div>
			</form>
		</div>
	</div>
</div>


<!-- Modal Adicionais -->
<div class="modal fade" id="modalAdc" tabindex="-1" aria-labelledby="modalAdcLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="modalAdcLabel"><span id="nome_item_adc"></span></h5>
				<button type="button" id="btn-fechar-adc" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>

			<div class="modal-body">
				<div id="listar-adc-carrinho">

				</div>
			</div>
		</div>
	</div>
</div>


<script type="text/javascript">
	var urlListarCarrinho = <?= $json($url('loja/carrinho/listar')) ?>;
	var urlEditarObsCarrinho = <?= $json($url('loja/carrinho/observacao')) ?>;

	$(document).ready(function() {
		listarCarrinho();
	});

	function listarCarrinho() {
		$.ajax({
			url: urlListarCarrinho,
			method: 'POST',
			data: {},
			dataType: "html",
			success: function(result) {
				$("#listar-itens-carrinho").html(result);
			}
		});
	}

	$("#form-obs").submit(function(event) {
		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: urlEditarObsCarrinho,
			type: 'POST',
			data: formData,
			success: function(mensagem) {
				$('#mensagem-obs').text('');
				$('#mensagem-obs').removeClass();
				if (mensagem.trim() == "Salvo com Sucesso") {
					$('#btn-fechar-obs').click();
					listarCarrinho();
				} else {
					$('#mensagem-obs').addClass('text-danger');
					$('#mensagem-obs').text(mensagem);
				}
			},
			cache: false,
			contentType: false,
			processData: false
		});
	});
</script>

</body>
</html>
