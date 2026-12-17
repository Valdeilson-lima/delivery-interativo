<?php if (!empty($registros)): ?>
	<small>
		<table class="table table-hover" id="tabela">
			<thead>
				<tr>
					<th>Mesa</th>
					<th class="esc">Garçon</th>
					<th class="esc">Fechamento</th>
					<th class="esc">Consumo</th>
					<th class="esc">Comissão</th>
					<th class="esc">Couvert</th>
					<th class="esc">Adiantamento</th>
					<th class="esc">Subtotal</th>
					<th class="esc">Forma Pgto</th>
					<th class="esc">Data</th>
					<th>Detalhamento</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($registros as $r): ?>
					<?php $id = (int) ($r['id'] ?? 0); ?>
					<tr>
						<td><?= $e((string) ($r['nome_mesa'] ?? $r['mesa'] ?? '')) ?></td>
						<td class="esc"><?= $e((string) ($r['nome_garcon'] ?? '')) ?></td>
						<td class="esc"><?= $e((string) ($r['horario_fechamento_curto'] ?? '')) ?></td>
						<td class="esc">R$ <?= $e((string) ($r['total_formatado'] ?? '0,00')) ?></td>
						<td class="esc">R$ <?= $e((string) ($r['comissao_formatada'] ?? '0,00')) ?></td>
						<td class="esc">R$ <?= $e((string) ($r['couvert_formatado'] ?? '0,00')) ?></td>
						<td class="esc">R$ <?= $e((string) ($r['valor_adiantado_formatado'] ?? '0,00')) ?></td>
						<td class="esc"><b>R$ <?= $e((string) ($r['subtotal_formatado'] ?? '0,00')) ?></b></td>
						<td class="esc"><?= $e((string) ($r['forma_pgto'] ?? '')) ?></td>
						<td class="esc"><?= $e((string) ($r['data_formatada'] ?? '')) ?></td>
						<td>
							<big><a href="#" onclick="gerarComprovanteMesa(<?= $js($id) ?>); return false;" title="Gerar Comprovante"><i class="fa fa-file-pdf-o text-primary"></i></a></big>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<small><div align="center" id="mensagem-excluir"></div></small>
		<br>
		<div align="right">Total Vendas: <span class="text-verde"><b>R$ <?= $e($totalVendasFormatado ?? '0,00') ?></b></span></div>
	</small>
<?php else: ?>
	<small>Não possui nenhum registro cadastrado neste período!</small>
<?php endif; ?>

<script type="text/javascript">
	$(document).ready(function() {
		if ($('#tabela').length) {
			$('#tabela').DataTable({
				"ordering": false,
				"stateSave": true
			});
			$('#tabela_filter label input').focus();
		}
	});

	function gerarComprovanteMesa(id) {
		var a = document.createElement('a');
		a.target = '_blank';
		a.href = basePainelUrl + '/rel/comprovante-mesa?id=' + encodeURIComponent(id) + '&imp=Não';
		a.click();
	}
</script>
