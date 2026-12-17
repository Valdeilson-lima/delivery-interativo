<?php
$pag = 'lista_pedidos_mesas';
$dataHoje = (string) ($dataAtual ?? date('Y-m-d'));
$dataOntemVal = (string) ($dataOntem ?? date('Y-m-d', strtotime('-1 day')));
$dataInicioMesVal = (string) ($dataInicioMes ?? date('Y-m-01'));
$dataFinalMesVal = (string) ($dataFinalMes ?? date('Y-m-t'));
?>

<div class="bs-example widget-shadow" style="padding:15px">
	<div class="row">
		<div class="col-md-6" style="margin-bottom:5px;">
			<div style="float:left; margin-right:10px"><span><small><i title="Data Inicial" class="fa fa-calendar-o"></i></small></span></div>
			<div style="float:left; margin-right:20px">
				<input type="date" class="form-control" name="data-inicial" id="data-inicial-caixa" value="<?= $e($dataHoje) ?>" required>
			</div>

			<div style="float:left; margin-right:10px"><span><small><i title="Data Final" class="fa fa-calendar-o"></i></small></span></div>
			<div style="float:left; margin-right:20px">
				<input type="date" class="form-control" name="data-final" id="data-final-caixa" value="<?= $e($dataHoje) ?>" required>
			</div>
		</div>

		<div class="col-md-3" style="margin-top:5px;" align="center">
			<div>
				<small>
					<a title="Mesas de Ontem" class="text-muted" href="#" onclick="valorDataMesa(<?= $js($dataOntemVal) ?>, <?= $js($dataOntemVal) ?>); return false;"><span>Ontem</span></a> /
					<a title="Mesas de Hoje" class="text-muted" href="#" onclick="valorDataMesa(<?= $js($dataHoje) ?>, <?= $js($dataHoje) ?>); return false;"><span>Hoje</span></a> /
					<a title="Mesas do Mês" class="text-muted" href="#" onclick="valorDataMesa(<?= $js($dataInicioMesVal) ?>, <?= $js($dataFinalMesVal) ?>); return false;"><span>Mês</span></a>
				</small>
			</div>
		</div>

		<input type="hidden" id="buscar-contas" value="">
	</div>

	<hr>
	<div id="listar"></div>
</div>

<script type="text/javascript">var pag = <?= $json($pag) ?>;</script>
<script src="<?= $e($asset('painel/js/ajax.js')) ?>"></script>

<script type="text/javascript">
	function valorDataMesa(dataInicio, dataFinal) {
		$('#data-inicial-caixa').val(dataInicio);
		$('#data-final-caixa').val(dataFinal);
		listar();
	}

	$('#data-inicial-caixa, #data-final-caixa').change(function() {
		listar();
	});

	function listar() {
		var dataInicial = $('#data-inicial-caixa').val();
		var dataFinal = $('#data-final-caixa').val();
		var status = $('#buscar-contas').val();

		$.ajax({
			url: painelEndpoint('listar'),
			method: 'POST',
			data: { dataInicial: dataInicial, dataFinal: dataFinal, status: status },
			dataType: 'html',
			success: function(result) {
				$('#listar').html(result);
				$('#mensagem-excluir').text('');
			}
		});
	}
</script>
