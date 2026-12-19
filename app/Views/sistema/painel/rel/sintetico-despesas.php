<?php
$nomeSistema = (string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo');
$fmt = static fn(float $v): string => number_format($v, 2, ',', '.');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<title>Relatório Sintético de Despesas</title>
	<style>
		body { font-family: Arial, sans-serif; font-size: 11px; color: #222; margin: 18px; }
		table { width: 100%; border-collapse: collapse; margin-top: 10px; }
		th, td { border: 1px solid #ccc; padding: 5px; text-align: left; }
		th { background: #f2f2f2; }
		.right { text-align: right; }
	</style>
</head>
<body>
	<div style="border-bottom:2px solid #333; padding-bottom:6px;">
		<h2 style="margin:0;"><?= $e($nomeSistema) ?> — SINTÉTICO DE DESPESAS (<?= $e($labelGrupo ?? 'FORNECEDORES') ?>)</h2>
		<small><?= $e($textoApuracao ?? '') ?> | <?= $e($dataHoje ?? '') ?></small>
	</div>

	<table>
		<thead>
			<tr>
				<th>Nome</th>
				<th>Chave Pix</th>
				<th class="right">Qtd Contas</th>
				<th class="right">Pagas</th>
				<th class="right">Pendentes</th>
				<th class="right">Total</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach (($linhas ?? []) as $l): ?>
				<tr>
					<td><?= $e((string) ($l['nome'] ?? '')) ?></td>
					<td><?= $e((string) ($l['chave_pix'] ?? '')) ?></td>
					<td class="right"><?= (int) ($l['qtd_contas'] ?? 0) ?></td>
					<td class="right">R$ <?= $fmt((float) ($l['total_pagas'] ?? 0)) ?></td>
					<td class="right">R$ <?= $fmt((float) ($l['total_pendentes'] ?? 0)) ?></td>
					<td class="right"><b>R$ <?= $fmt((float) ($l['total_valor'] ?? 0)) ?></b></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<div style="margin-top:12px; text-align:right;">
		<b>Total Geral:</b> R$ <?= $fmt((float) ($totalGeral ?? 0)) ?>
	</div>
</body>
</html>
