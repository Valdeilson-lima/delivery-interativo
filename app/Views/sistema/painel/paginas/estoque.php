<?php $pag = 'estoque'; ?>

<div class="bs-example widget-shadow" style="padding:15px" id="listar">

</div>

<!-- Modal Dados-->
<div class="modal fade" id="modalDados" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="exampleModalLabel"><span id="nome_dados"></span></h4>
				<button id="btn-fechar-dados" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>

			<div class="modal-body">

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-7">
						<span><b>Categoria: </b></span>
						<span id="categoria_dados"></span>
					</div>
					<div class="col-md-5">
						<span><b>Valor Compra: </b></span>
						<span id="valor_compra_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-7">
						<span><b>Valor Venda: </b></span>
						<span id="valor_venda_dados"></span>
					</div>
					<div class="col-md-5">
						<span><b>Estoque: </b></span>
						<span id="estoque_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-8">
						<span><b>Alerta Nível Mínimo Estoque: </b></span>
						<span id="nivel_estoque_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-12">
						<span><b>Descrição: </b></span>
						<span id="descricao_dados"></span>
					</div>
				</div>

				<div class="row">
					<div class="col-md-12" align="center">
						<img width="250px" id="target_mostrar">
					</div>
				</div>

			</div>
		</div>
	</div>
</div>

<script type="text/javascript">var pag = "<?= $e($pag) ?>";</script>
<script src="<?= $e($asset('painel/js/ajax.js')) ?>"></script>
