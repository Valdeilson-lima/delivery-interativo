<?php
$pag = 'vendas';
$dataHoje = (string) ($dataAtual ?? date('Y-m-d'));
$dataOntem = (string) ($dataOntem ?? date('Y-m-d', strtotime('-1 day')));
$dataInicioMes = (string) ($dataInicioMes ?? date('Y-m-01'));
$dataFinalMes = (string) ($dataFinalMes ?? date('Y-m-t'));
?>

<div class="bs-example widget-shadow" style="padding:15px">

	<div class="row">
		<div class="col-md-5" style="margin-bottom:5px;">
			<div style="float:left; margin-right:10px"><span><small><i title="Data Inicial" class="fa fa-calendar-o"></i></small></span></div>
			<div style="float:left; margin-right:20px">
				<input type="date" class="form-control" name="data-inicial" id="data-inicial-caixa" value="<?= $e($dataHoje) ?>" required>
			</div>

			<div style="float:left; margin-right:10px"><span><small><i title="Data Final" class="fa fa-calendar-o"></i></small></span></div>
			<div style="float:left; margin-right:30px">
				<input type="date" class="form-control" name="data-final" id="data-final-caixa" value="<?= $e($dataHoje) ?>" required>
			</div>
		</div>

		<div class="col-md-2" style="margin-top:5px;" align="center">
			<div>
				<small>
					<a title="Vendas de Ontem" class="text-muted" href="#" onclick="valorData(<?= $js($dataOntem) ?>, <?= $js($dataOntem) ?>); return false;"><span>Ontem</span></a> /
					<a title="Vendas de Hoje" class="text-muted" href="#" onclick="valorData(<?= $js($dataHoje) ?>, <?= $js($dataHoje) ?>); return false;"><span>Hoje</span></a> /
					<a title="Vendas do Mês" class="text-muted" href="#" onclick="valorData(<?= $js($dataInicioMes) ?>, <?= $js($dataFinalMes) ?>); return false;"><span>Mês</span></a>
				</small>
			</div>
		</div>

		<div class="col-md-3" style="margin-top:5px;" align="center">
			<div>
				<small>
					<a title="Todas as Vendas" class="text-muted" href="#" onclick="buscarContas(''); return false;"><span>Todas</span></a> /
					<a title="Vendas Canceladas" class="text-muted" href="#" onclick="buscarContas('Cancelado'); return false;"><span>Canceladas</span></a> /
					<a title="Vendas Pagas" class="text-muted" href="#" onclick="buscarContas('Finalizado'); return false;"><span>Pagas</span></a>
				</small>
			</div>
		</div>

		<input type="hidden" id="buscar-contas">
	</div>

	<hr>
	<div id="listar">

	</div>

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
					<div class="col-md-6">
						<span><b>Valor : </b></span>
						<span id="valor_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Total Pago: </b></span>
						<span id="total_pago_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-6">
						<span><b>Taxa Entrega : </b></span>
						<span id="taxa_entrega_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Troco: </b></span>
						<span id="troco_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-6">
						<span><b>Tipo PGTO: </b></span>
						<span id="tipo_pgto_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Usuário Baixa: </b></span>
						<span id="usuario_pgto_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-6">
						<span><b>Data: </b></span>
						<span id="data_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Hora: </b></span>
						<span id="hora_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-6">
						<span><b>Status: </b></span>
						<span id="status_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Pago: </b></span>
						<span id="pago_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-12">
						<span><b>OBS: </b></span>
						<span id="obs_dados"></span>
					</div>
				</div>

			</div>
		</div>
	</div>
</div>

<script type="text/javascript">var pag = <?= $json($pag) ?>;</script>
<script src="<?= $e($asset('painel/js/ajax.js')) ?>"></script>

<script type="text/javascript">
	function valorData(dataInicio, dataFinal) {
		$('#data-inicial-caixa').val(dataInicio);
		$('#data-final-caixa').val(dataFinal);
		listar();
	}

	$('#data-inicial-caixa').change(function() {
		listar();
	});

	$('#data-final-caixa').change(function() {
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
			dataType: "html",
			success: function(result) {
				$("#listar").html(result);
				$('#mensagem-excluir').text('');
			}
		});
	}

	function buscarContas(status) {
		$('#buscar-contas').val(status);
		listar();
	}

	function baixar(id) {
		$.ajax({
			url: painelEndpoint('baixar'),
			method: 'POST',
			data: { id: id },
			dataType: "text",
			success: function(mensagem) {
				if (mensagem.trim() == "Baixado com Sucesso") {
					listar();
				} else {
					$('#mensagem-excluir').addClass('text-danger');
					$('#mensagem-excluir').text(mensagem);
				}
			}
		});
	}
</script>
