<?php
$nomeSistema = (string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo');
$fmt = static fn(float $v): string => number_format($v, 2, ',', '.');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<title>Relatório de Caixas</title>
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
		<h2 style="margin:0;"><?= $e($nomeSistema) ?> — RELATÓRIO DE CAIXAS</h2>
		<small><?= $e($textoApuracao ?? '') ?> | <?= $e($dataHoje ?? '') ?></small>
	</div>

	<table>
		<thead>
			<tr>
				<th>Operador</th>
				<th>Data Abertura</th>
				<th class="right">Abertura</th>
				<th class="right">Fechamento</th>
				<th class="right">Sangrias</th>
				<th class="right">Quebra</th>
				<th>Aberto Por</th>
				<th>Fechado Por</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach (($caixas ?? []) as $c): ?>
				<?php $fechado = !empty($c['data_fechamento']); $quebra = (float) ($c['quebra'] ?? 0); ?>
				<tr>
					<td><?= $e((string) ($c['nome_operador'] ?? '')) ?></td>
					<td><?= $e((string) ($c['data_abertura_br'] ?? '')) ?></td>
					<td class="right">R$ <?= $fmt((float) ($c['valor_abertura'] ?? 0)) ?></td>
					<td class="right"><?= $fechado ? 'R$ ' . $fmt((float) ($c['valor_fechamento'] ?? 0)) : 'Aberto' ?></td>
					<td class="right">R$ <?= $fmt((float) ($c['total_sangrias'] ?? 0)) ?></td>
					<td class="right <?= $fechado ? (abs($quebra) < 0.005 ? 'verde' : 'vermelho') : '' ?>"><?= $fechado ? 'R$ ' . $fmt($quebra) : '-' ?></td>
					<td><?= $e((string) ($c['nome_usuario_abertura'] ?? '')) ?></td>
					<td><?= $e((string) ($c['nome_usuario_fechamento'] ?? '-')) ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<div style="margin-top:12px; text-align:right;">
		<b>Total de Caixas:</b> <?= count($caixas ?? []) ?> &nbsp;|&nbsp;
		<b>Caixas com Quebra:</b> <span class="vermelho"><?= (int) ($totalQuebras ?? 0) ?></span>
	</div>
</body>
</html>
