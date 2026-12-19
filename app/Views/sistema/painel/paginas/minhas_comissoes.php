<?php
$pag = 'minhas_comissoes';
$idFuncLogado = (int) ($idUsuarioLogado ?? 0);
?>

<div class="bs-example widget-shadow" style="padding:15px;">
	<form action="<?= $e($url('sistema/painel/rel/comissoes')) ?>" method="POST" target="_blank">
		<div class="row">
			<div class="col-md-3" style="margin-bottom:8px;">
				<input type="date" class="form-control" name="dataInicial" id="data-inicial-caixa" value="<?= $e($dataAtual ?? date('Y-m-d')) ?>" onchange="listar()">
			</div>
			<div class="col-md-3" style="margin-bottom:8px;">
				<input type="date" class="form-control" name="dataFinal" id="data-final-caixa" value="<?= $e($dataAtual ?? date('Y-m-d')) ?>" onchange="listar()">
			</div>
			<div class="col-md-3" style="margin-bottom:8px;">
				<select class="form-control" name="pago" id="buscar-contas" onchange="listar()">
					<option value="">Todos</option>
					<option value="Não">Pendentes</option>
					<option value="Sim">Pagos</option>
				</select>
			</div>
			<div class="col-md-3" style="margin-bottom:8px;">
				<input type="hidden" name="funcionario" value="<?= $idFuncLogado ?>">
				<button type="submit" class="btn btn-danger btn-block"><i class="fa fa-file-pdf-o"></i> Relatório PDF</button>
			</div>
		</div>
	</form>
	<hr>
	<div id="listar"></div>
</div>

<script type="text/javascript">
	$(document).ready(function() {
		listar();
	});

	function listar() {
		$.ajax({
			url: basePainelUrl + '/minhas_comissoes/listar',
			method: 'POST',
			data: {
				dataInicial: $('#data-inicial-caixa').val(),
				dataFinal: $('#data-final-caixa').val(),
				status: $('#buscar-contas').val()
			},
			dataType: 'html',
			success: function(res) {
				$('#listar').html(res);
			}
		});
	}
</script>
