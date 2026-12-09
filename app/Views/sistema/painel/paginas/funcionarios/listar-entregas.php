<?php
if (!isset($e)) {
	$e = static function ($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	};
}
if (!isset($json)) {
	$json = static function ($value) {
		return json_encode((string) $value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
	};
}
?>
<?php if (!empty($entregas)): ?>
	<small>
		<table class="table table-hover">
			<thead>
				<tr>
					<th>Pedido</th>
					<th class="esc">Valor</th>
					<th class="esc">Forma PGTO</th>
					<th class="esc">Data</th>
					<th class="esc">Hora</th>
					<th class="esc">Taxa</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($entregas as $ent): ?>
					<?php $numPedEnt = (int) ($ent['pedido'] ?? 0) > 0 ? (int) $ent['pedido'] : (int) $ent['id']; ?>
					<tr>
						<td><b><?= $numPedEnt ?></b></td>
						<td>R$ <?= $e((string) $ent['valor_formatado']) ?></td>
						<td><?= $e((string) ($ent['tipo_pgto'] ?? '')) ?></td>
						<td><?= $e((string) $ent['data_formatada']) ?></td>
						<td><?= $e((string) $ent['hora_pedido']) ?></td>
						<td class="text-danger">R$ <?= $e((string) $ent['taxa_formatada']) ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<br>
		<div style="margin-right: 15px; display:inline-block;" align="right">Total de Entregas: <span><?= count($entregas) ?></span></div>
		<div style="display:inline-block;" align="right">
			Total à Pagar:
			<input id="valor_pago" style="width:70px; display:inline-block; font-size: 13px" class="form-control text-danger" type="text" name="total_entregas" value="<?= $e(number_format((float) ($totalEntregas ?? 0), 2, '.', '')) ?>">
		</div>
		<div style="display:inline-block; width:140px" align="center">
			Data PGTO
			<input type="date" id="data_pgto" class="form-control" value="<?= $e((string) $dataAtual) ?>">
		</div>
		<div style="display:inline-block;" align="right">
			<button onclick="pagar()" type="button" id="btn_entregas" class="btn btn-danger">Pagar</button>
		</div>
	</small>
<?php else: ?>
	<small>Não possui nenhuma Entrega Pendente!</small>
<?php endif; ?>

<script type="text/javascript">
	$("#total_pagar").text(<?= $json((string) ($totalEntregasFormatado ?? '0,00')) ?>);

	function pagar() {
		var total = $("#valor_pago").val();
		var data = $("#data_pgto").val();
		var id_func = $("#id_entrega").val();

		if (parseFloat(total) <= 0) {
			alert('Insira um total maior que zero!');
			return;
		}

		$.ajax({
			url: basePainelUrl + '/funcionarios/pagar',
			method: 'POST',
			data: {
				total: total,
				data: data,
				id_func: id_func
			},
			dataType: 'text',
			success: function(mensagem) {
				if (mensagem.trim() === 'Salvo com Sucesso') {
					$('#modalEntregas').modal('hide');
				} else {
					alert(mensagem);
				}
			}
		});
	}
</script>