<?php if (!empty($comissoes)): ?>
	<small>
		<table class="table table-hover" id="tabela">
			<thead>
				<tr>
					<th>Descrição</th>
					<th>Valor</th>
					<th>Data Serviço</th>
					<th>Vencimento</th>
					<th>Paga Em</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($comissoes as $c): ?>
					<tr>
						<td><i class="fa fa-square <?= $e((string) ($c['classe_alerta'] ?? '')) ?>"></i> <?= $e((string) ($c['descricao'] ?? '')) ?></td>
						<td>R$ <?= $e((string) ($c['valor_f'] ?? '0,00')) ?></td>
						<td><?= $e((string) ($c['data_lanc_br'] ?? '')) ?></td>
						<td><?= $e((string) ($c['data_venc_br'] ?? '')) ?></td>
						<td><?= $e((string) ($c['data_pgto_br'] ?? '')) ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<div align="right">
			<span style="margin-right:20px;"><b>Total Recebido:</b> <span class="text-verde">R$ <?= $e($totalPagoFormatado ?? '0,00') ?></span></span>
			<span><b>Total Pendente:</b> <span class="text-danger">R$ <?= $e($totalAPagarFormatado ?? '0,00') ?></span></span>
		</div>
	</small>
<?php else: ?>
	<small>Você não possui comissões no período informado!</small>
<?php endif; ?>

<script type="text/javascript">
	$(document).ready(function() {
		if ($('#tabela').length) {
			$('#tabela').DataTable({ "ordering": false, "stateSave": true });
		}
	});
</script>
