<?php
$nomeSistema = (string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo');
$fmt = static fn(float $v): string => number_format($v, 2, ',', '.');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<title>Relatório de Clientes Inadimplentes</title>
	<style>
		body { font-family: Arial, sans-serif; font-size: 11px; color: #222; margin: 18px; }
		table { width: 100%; border-collapse: collapse; margin-top: 10px; }
		th, td { border: 1px solid #ccc; padding: 5px; text-align: left; }
		th { background: #f2f2f2; }
		.right { text-align: right; }
		.vermelho { color: #b91c1c; font-weight: bold; }
	</style>
</head>
<body>
	<div style="border-bottom:2px solid #333; padding-bottom:6px;">
		<h2 style="margin:0;"><?= $e($nomeSistema) ?> — CLIENTES INADIMPLENTES</h2>
		<small><?= $e($dataHoje ?? '') ?></small>
	</div>

	<table>
		<thead>
			<tr>
				<th>Cliente</th>
				<th>Email</th>
				<th>Telefone</th>
				<th class="right">Qtd Contas</th>
				<th class="right">Total Débito</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach (($inadimplentes ?? []) as $in): ?>
				<tr>
					<td><?= $e((string) ($in['nome'] ?? '')) ?></td>
					<td><?= $e((string) ($in['email'] ?? '')) ?></td>
					<td><?= $e((string) ($in['telefone'] ?? '')) ?></td>
					<td class="right"><?= (int) ($in['qtd_contas'] ?? 0) ?></td>
					<td class="right vermelho">R$ <?= $fmt((float) ($in['total_debito'] ?? 0)) ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<div style="margin-top:12px; text-align:right;">
		<b>Total Inadimplência:</b> <span class="vermelho">R$ <?= $fmt((float) ($totalGeral ?? 0)) ?></span>
	</div>
</body>
</html>
