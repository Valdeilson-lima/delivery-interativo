<?php if (!empty($comissoes)): ?>
	<small>
		<table class="table table-hover">
			<thead>
				<tr>
					<th>Valor</th>
					<th>Data</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($comissoes as $c): ?>
					<tr>
						<td>R$ <?= $e((string) ($c['valor_formatado'] ?? '0,00')) ?></td>
						<td><?= $e((string) ($c['data_formatada'] ?? '')) ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<br>
		<div style="margin-right: 15px; display:inline-block;" align="right">Total de Comissões: <span><?= count($comissoes) ?></span></div>
		<div style="display:inline-block;" align="right">
			Total à Pagar:
			<input id="valor_pago_comissoes" style="width:75px; display:inline-block; font-size: 13px" class="form-control text-danger" type="text" name="total_comissoes" value="<?= $e(number_format((float) ($totalComissoes ?? 0), 2, '.', '')) ?>">
		</div>
		<div style="display:inline-block; width:140px" align="center">
			Data PGTO
			<input type="date" id="data_pgto_comissoes" class="form-control" value="<?= $e((string) ($dataAtual ?? date('Y-m-d'))) ?>">
		</div>
		<div style="display:inline-block;" align="right">
			<button onclick="pagarComissoesFunc()" type="button" id="btn_comissoes" class="btn btn-danger">Pagar</button>
		</div>
	</small>
<?php else: ?>
	<small>Não possui nenhuma Comissão Pendente!</small>
<?php endif; ?>

<script type="text/javascript">
	$("#total_pagar_comissoes").text(<?= $json((string) ($totalComissoesFormatado ?? '0,00')) ?>);

	function pagarComissoesFunc() {
		var total = parseFloat(String($("#valor_pago_comissoes").val() || '0').replace(',', '.')) || 0;
		var data = $("#data_pgto_comissoes").val();
		var id_func = $("#id_comissao").val();

		if (total <= 0) {
			alert('Insira um total maior que zero!');
			return;
		}

		$.ajax({
			url: basePainelUrl + '/funcionarios/pagar-comissoes',
			method: 'POST',
			data: { total: total, data: data, id_func: id_func },
			dataType: 'text',
			success: function(mensagem) {
				if (mensagem.trim() === 'Salvo com Sucesso') {
					$('#modalComissoes').modal('hide');
				} else {
					alert(mensagem);
				}
			}
		});
	}
</script>
