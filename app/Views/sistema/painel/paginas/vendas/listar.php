<?php
if (!isset($e) || !is_callable($e)) {
	$e = function ($valor) {
		return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
	};
}
if (!isset($js) || !is_callable($js)) {
	$js = function ($valor) {
		return json_encode((string) $valor, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
	};
}
if (!isset($json) || !is_callable($json)) {
	$json = function ($valor) {
		return json_encode($valor, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
	};
}
if (!isset($url) || !is_callable($url)) {
	$url = function ($rota) {
		return '/' . ltrim((string) $rota, '/');
	};
}
if (!isset($totalVendasFormatado)) {
	$totalVendas = 0.0;
	foreach (($vendas ?? []) as $venda) {
		$valorVenda = (float) str_replace([',', '.'], ['.', ''], (string) ($venda['valor'] ?? 0));
		$totalVendas += $valorVenda;
	}
	$totalVendasFormatado = number_format($totalVendas, 2, ',', '.');
}
?>
<?php if (!empty($vendas)): ?>
	<small>
	<table class="table table-hover" id="tabela">
	<thead>
	<tr>
	<th>Cliente</th>
	<th class="esc">Valor</th>
	<th class="esc">Total Pago</th>
	<th class="esc">Troco</th>
	<th class="esc">Forma PGTO</th>
	<th class="esc">Data</th>
	<th class="esc">Hora</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($vendas as $v): ?>
		<?php
		$id = (int) $v['id'];
		$numeroPedido = (int) ($v['pedido'] ?? 0) > 0 ? (int) $v['pedido'] : $id;
		$nomeCliente = (string) ($v['nome_cliente'] ?? 'Nenhum!');
		$valorF = (string) ($v['valor_formatado'] ?? '0,00');
		$totalPagoF = (string) ($v['total_pago_formatado'] ?? '0,00');
		$trocoF = (string) ($v['troco_formatado'] ?? '0,00');
		$taxaEntregaF = (string) ($v['taxa_entrega_formatada'] ?? '0,00');
		$dataF = (string) ($v['data_formatada'] ?? '');
		$hora = (string) ($v['hora'] ?? '');
		$status = (string) ($v['status'] ?? '');
		$pago = (string) ($v['pago'] ?? '');
		$obs = (string) ($v['obs'] ?? '');
		$tipoPgto = (string) ($v['tipo_pgto'] ?? '');
		$nomeUsuarioPgto = (string) ($v['nome_usuario_baixa'] ?? 'Nenhum!');
		$classeAlerta = (string) ($v['classe_alerta'] ?? '');
		$classeLinha = (string) ($v['classe_linha'] ?? '');
		?>
		<tr class="<?= $e($classeLinha) ?>">
			<td><i class="fa fa-square <?= $e($classeAlerta) ?>"></i> <b>Pedido (<?= $numeroPedido ?>)</b> / <?= $e($nomeCliente) ?></td>
			<td class="esc">R$ <?= $e($valorF) ?></td>
			<td class="esc">R$ <?= $e($totalPagoF) ?></td>
			<td class="esc">R$ <?= $e($trocoF) ?></td>
			<td class="esc"><?= $e($tipoPgto) ?></td>
			<td class="esc"><?= $e($dataF) ?></td>
			<td class="esc"><?= $e($hora) ?></td>
			<td>
				<big><a href="#" onclick="mostrar(<?= $js($nomeCliente) ?>, <?= $js($valorF) ?>, <?= $js($totalPagoF) ?>, <?= $js($trocoF) ?>, <?= $js($dataF) ?>, <?= $js($hora) ?>, <?= $js($status) ?>, <?= $js($pago) ?>, <?= $js($obs) ?>, <?= $js($taxaEntregaF) ?>, <?= $js($tipoPgto) ?>, <?= $js($nomeUsuarioPgto) ?>); return false;" title="Ver Dados"><i class="fa fa-info-circle text-secondary"></i></a></big>

				<li class="dropdown head-dpdn2" style="display: inline-block;">
					<a title="Cancelar Venda" href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-trash-o text-danger"></i></big></a>
					<ul class="dropdown-menu" style="margin-left:-230px;">
						<li>
							<div class="notification_desc2">
								<p>Confirmar Exclusão? <a href="#" onclick="excluir(<?= $js($id) ?>); return false;"><span class="text-danger">Sim</span></a></p>
							</div>
						</li>
					</ul>
				</li>

				<big><a href="#" onclick="gerarComprovante(<?= $js($id) ?>); return false;" title="Gerar Comprovante"><i class="fa fa-file-pdf-o text-primary"></i></a></big>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
	<small><div align="center" id="mensagem-excluir"></div></small>
	</table>

	<br>
	<div align="right">Total Vendas: <span class="text-verde">R$ <?= $e((string) $totalVendasFormatado) ?></span></div>

	</small>
<?php else: ?>
	<small>Não possui nenhum registro Cadastrado!</small>
<?php endif; ?>

<script type="text/javascript">
	$(document).ready(function () {
		$('#tabela').DataTable({
			"ordering": false,
			"stateSave": true
		});
		$('#tabela_filter label input').focus();
	});

	function mostrar(cliente, valor, total_pago, troco, data, hora, status, pago, obs, taxa_entrega, tipo_pgto, usuario_pgto) {
		$('#nome_dados').text(cliente);
		$('#valor_dados').text(valor);
		$('#total_pago_dados').text(total_pago);
		$('#troco_dados').text(troco);
		$('#data_dados').text(data);
		$('#hora_dados').text(hora);
		$('#status_dados').text(status);
		$('#pago_dados').text(pago);
		$('#obs_dados').text(obs);
		$('#taxa_entrega_dados').text(taxa_entrega);
		$('#tipo_pgto_dados').text(tipo_pgto);
		$('#usuario_pgto_dados').text(usuario_pgto);

		$('#modalDados').modal('show');
	}

	function gerarComprovante(id) {
		var a = document.createElement('a');
		a.target = '_blank';
		a.href = <?= $json($url('sistema/painel/rel/comprovante')) ?> + '?id=' + encodeURIComponent(id) + '&imp=' + encodeURIComponent('Não');
		a.click();
	}
</script>
