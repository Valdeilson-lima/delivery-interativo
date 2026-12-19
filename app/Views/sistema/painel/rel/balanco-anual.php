<?php
$nomeSistema = (string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo');
$fmt = static fn(float $v): string => number_format($v, 2, ',', '.');
$meses = is_array($mesesBalanco ?? null) ? $mesesBalanco : [];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<title>Balanço Anual <?= (int) ($anoAtual ?? date('Y')) ?></title>
	<style>
		body { font-family: Arial, sans-serif; font-size: 11px; color: #222; margin: 18px; }
		table { width: 100%; border-collapse: collapse; margin-top: 10px; }
		th, td { border: 1px solid #ccc; padding: 6px; text-align: left; }
		th { background: #f2f2f2; }
		.right { text-align: right; }
		.verde { color: #15803d; font-weight: bold; }
		.vermelho { color: #b91c1c; font-weight: bold; }
	</style>
</head>
<body>
	<div style="border-bottom:2px solid #333; padding-bottom:6px;">
		<h2 style="margin:0;"><?= $e($nomeSistema) ?> — BALANÇO ANUAL <?= (int) ($anoAtual ?? date('Y')) ?></h2>
		<small><?= $e($dataHoje ?? '') ?></small>
	</div>

	<table>
		<thead>
			<tr>
				<th>Mês</th>
				<th class="right">Recebimentos (R$)</th>
				<th class="right">Despesas (R$)</th>
				<th class="right">Saldo do Mês (R$)</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ($meses as $m): ?>
				<?php $saldo = (float) ($m['saldo'] ?? 0); ?>
				<tr>
					<td><b><?= $e((string) ($m['nome'] ?? '')) ?></b></td>
					<td class="right verde">R$ <?= $fmt((float) ($m['receber'] ?? 0)) ?></td>
					<td class="right vermelho">R$ <?= $fmt((float) ($m['pagar'] ?? 0)) ?></td>
					<td class="right <?= $saldo >= 0 ? 'verde' : 'vermelho' ?>">R$ <?= $fmt($saldo) ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
		<tfoot>
			<tr>
				<th>TOTAL ANUAL</th>
				<th class="right verde">R$ <?= $fmt((float) ($totalReceberAno ?? 0)) ?></th>
				<th class="right vermelho">R$ <?= $fmt((float) ($totalPagarAno ?? 0)) ?></th>
				<th class="right <?= ((float) ($saldoAno ?? 0)) >= 0 ? 'verde' : 'vermelho' ?>">R$ <?= $fmt((float) ($saldoAno ?? 0)) ?></th>
			</tr>
		</tfoot>
	</table>
</body>
</html>
