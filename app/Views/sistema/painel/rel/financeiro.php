<?php
$nomeSistema = (string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo');
$fmt = static fn(float $v): string => number_format($v, 2, ',', '.');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<title>Relatório Financeiro</title>
	<style>
		body { font-family: Arial, sans-serif; font-size: 11px; color: #222; margin: 18px; }
		table { width: 100%; border-collapse: collapse; margin-top: 10px; }
		th, td { border: 1px solid #ccc; padding: 5px; text-align: left; }
		th { background: #f2f2f2; }
		.right { text-align: right; }
		.verde { color: #15803d; font-weight: bold; }
		.vermelho { color: #b91c1c; font-weight: bold; }
	</style>
</head>
<body>
	<div style="border-bottom:2px solid #333; padding-bottom:6px;">
		<h2 style="margin:0;"><?= $e($nomeSistema) ?> — RELATÓRIO FINANCEIRO (<?= $e($tituloTipo ?? '') ?>)</h2>
		<small><?= $e($textoApuracao ?? '') ?> | <?= $e($dataHoje ?? '') ?></small>
	</div>

	<table>
		<thead>
			<tr>
				<th>Descrição</th>
				<th>Referência</th>
				<th>Pessoa</th>
				<th>Vencimento</th>
				<th>Pagamento</th>
				<th>Baixa Por</th>
				<th class="right">Valor</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach (($registros ?? []) as $r): ?>
				<?php $val = (float) (($r['subtotal'] ?? 0) > 0 && ($r['pago'] ?? '') === 'Sim' ? $r['subtotal'] : ($r['valor'] ?? 0)); ?>
				<tr>
					<td><?= $e((string) ($r['descricao'] ?? '')) ?></td>
					<td><?= $e((string) ($r['referencia'] ?: $r['tipo'] ?? '')) ?></td>
					<td><?= $e((string) ($r['nome_pessoa'] ?? '')) ?></td>
					<td><?= $e((string) ($r['data_venc_br'] ?? '')) ?></td>
					<td><?= $e((string) ($r['data_pgto_br'] ?? 'Pendente')) ?></td>
					<td><?= $e((string) ($r['nome_usuario_baixa'] ?? '')) ?></td>
					<td class="right <?= ($r['pago'] ?? '') === 'Sim' ? 'verde' : 'vermelho' ?>">R$ <?= $fmt($val) ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<div style="margin-top:12px; text-align:right;">
		<b>Pagas/Recebidas (<?= (int) ($qtdPagas ?? 0) ?>):</b> <span class="verde">R$ <?= $fmt((float) ($totalPagas ?? 0)) ?></span> &nbsp;|&nbsp;
		<b>Pendentes (<?= (int) ($qtdPendentes ?? 0) ?>):</b> <span class="vermelho">R$ <?= $fmt((float) ($totalPendentes ?? 0)) ?></span>
	</div>
</body>
</html>
