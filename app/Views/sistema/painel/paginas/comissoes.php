<?php
$pag = 'comissoes';
$funcionariosLista = is_array($funcionariosComissao ?? null) ? $funcionariosComissao : [];
?>

<div class="bs-example widget-shadow" style="padding:15px;">
	<div class="row">
		<div class="col-md-3" style="margin-bottom:8px;">
			<input type="date" class="form-control" id="data-inicial-caixa" value="<?= $e($dataAtual ?? date('Y-m-d')) ?>" onchange="listar()">
		</div>
		<div class="col-md-3" style="margin-bottom:8px;">
			<input type="date" class="form-control" id="data-final-caixa" value="<?= $e($dataAtual ?? date('Y-m-d')) ?>" onchange="listar()">
		</div>
		<div class="col-md-3" style="margin-bottom:8px;">
			<select class="form-control" id="funcionario" name="funcionario" onchange="listar()">
				<?php if (!empty($ehAdminOuGerente)): ?>
					<option value="0">Filtrar Funcionário</option>
				<?php endif; ?>
				<?php foreach ($funcionariosLista as $func): ?>
					<option value="<?= (int) ($func['id'] ?? 0) ?>"><?= $e((string) ($func['nome'] ?? '')) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="col-md-3" style="margin-bottom:8px;">
			<button onclick="abrirBaixarTudo()" type="button" class="btn btn-success btn-block"><i class="fa fa-check"></i> Baixar Comissões</button>
		</div>
	</div>

	<div class="row" style="margin-top:8px;">
		<div class="col-md-12">
			<small>
				<a href="#" class="text-muted" onclick="valorData(<?= $js($dataOntem ?? date('Y-m-d', strtotime('-1 day'))) ?>, <?= $js($dataOntem ?? date('Y-m-d', strtotime('-1 day'))) ?>); return false;">Ontem</a> /
				<a href="#" class="text-muted" onclick="valorData(<?= $js($dataAtual ?? date('Y-m-d')) ?>, <?= $js($dataAtual ?? date('Y-m-d')) ?>); return false;">Hoje</a> /
				<a href="#" class="text-muted" onclick="valorData(<?= $js($dataInicioMes ?? date('Y-m-01')) ?>, <?= $js($dataFinalMes ?? date('Y-m-t')) ?>); return false;">Mês</a>
				&nbsp;&nbsp;|&nbsp;&nbsp;
				<a href="#" class="text-muted" onclick="buscarContas(''); return false;">Todos</a> /
				<a href="#" class="text-muted" onclick="buscarContas('Não'); return false;">Pendentes</a> /
				<a href="#" class="text-muted" onclick="buscarContas('Sim'); return false;">Pagos</a>
			</small>
		</div>
	</div>

	<input type="hidden" id="buscar-contas" value="">
	<hr>
	<div id="listar"></div>
</div>

<!-- Modal Baixar Tudo -->
<div class="modal fade" id="modalBaixarTudo" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title">Pagar Comissões: <span id="titulo_baixar_tudo"></span></h4>
				<button id="btn-fechar-bt" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top:-20px"><span aria-hidden="true">&times;</span></button>
			</div>
			<form id="form-baixar-tudo">
				<div class="modal-body">
					<p>Confirmar o pagamento de <b>R$ <span id="total_pgto_bt">0,00</span></b> referente a <b><span id="total_comissoes_bt">0</span></b> comissões pendentes?</p>
					<input type="hidden" name="id_funcionario" id="id_funcionario_bt">
					<input type="hidden" name="data_inicial" id="data_inicial_bt">
					<input type="hidden" name="data_final" id="data_final_bt">
					<small><div id="mensagem-bt" align="center"></div></small>
				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Confirmar Pagamento</button>
				</div>
			</form>
		</div>
	</div>
</div>

<!-- Modal Dados -->
<div class="modal fade" id="modalDados" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title"><span id="nome_dados"></span></h4>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top:-20px"><span aria-hidden="true">&times;</span></button>
			</div>
			<div class="modal-body">
				<table class="table table-bordered">
					<tr><td><b>Valor</b></td><td id="valor_dados"></td></tr>
					<tr><td><b>Data Lançamento</b></td><td id="data_lanc_dados"></td></tr>
					<tr><td><b>Vencimento</b></td><td id="data_venc_dados"></td></tr>
					<tr><td><b>Data PGTO</b></td><td id="data_pgto_dados"></td></tr>
					<tr><td><b>Usuário Lanc</b></td><td id="usuario_lanc_dados"></td></tr>
					<tr><td><b>Usuário Baixa</b></td><td id="usuario_baixa_dados"></td></tr>
					<tr><td><b>Funcionário</b></td><td id="nome_func_dados"></td></tr>
					<tr><td><b>Telefone</b></td><td id="telefone_dados"></td></tr>
					<tr><td><b>Chave Pix</b></td><td id="chave_pix_dados"></td></tr>
				</table>
			</div>
		</div>
	</div>
</div>

<script type="text/javascript">var pag = <?= $json($pag) ?>;</script>
<script type="text/javascript">
	$(document).ready(function() {
		listar();
	});

	function listar() {
		$.ajax({
			url: basePainelUrl + '/' + pag + '/listar',
			method: 'POST',
			data: {
				dataInicial: $('#data-inicial-caixa').val(),
				dataFinal: $('#data-final-caixa').val(),
				status: $('#buscar-contas').val(),
				funcionario: $('#funcionario').val()
			},
			dataType: 'html',
			success: function(res) {
				$('#listar').html(res);
			}
		});
	}

	function valorData(di, df) {
		$('#data-inicial-caixa').val(di);
		$('#data-final-caixa').val(df);
		listar();
	}

	function buscarContas(st) {
		$('#buscar-contas').val(st);
		listar();
	}

	function abrirBaixarTudo() {
		var funcId = $('#funcionario').val();
		if (!funcId || funcId === '0') {
			alert('Selecione um funcionário para baixar as comissões!');
			return;
		}
		$('#id_funcionario_bt').val(funcId);
		$('#data_inicial_bt').val($('#data-inicial-caixa').val());
		$('#data_final_bt').val($('#data-final-caixa').val());
		$('#titulo_baixar_tudo').text($('#funcionario option:selected').text());
		$('#total_pgto_bt').text($('#resumo_total_pagar').val() || '0,00');
		$('#total_comissoes_bt').text($('#resumo_qtd_pendentes').val() || '0');
		$('#mensagem-bt').text('');
		$('#modalBaixarTudo').modal('show');
	}

	$('#form-baixar-tudo').submit(function(e) {
		e.preventDefault();
		var formData = new FormData(this);
		$.ajax({
			url: basePainelUrl + '/' + pag + '/baixar-todas',
			type: 'POST',
			data: formData,
			success: function(msg) {
				if (msg.trim() === 'Baixado com Sucesso') {
					$('#btn-fechar-bt').click();
					listar();
				} else {
					$('#mensagem-bt').addClass('text-danger').text(msg);
				}
			},
			cache: false, contentType: false, processData: false
		});
	});
</script>
