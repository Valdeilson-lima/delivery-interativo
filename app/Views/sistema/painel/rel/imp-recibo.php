<?php
$nomeSistema = (string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo');
$fmt = static fn(float $v): string => number_format($v, 2, ',', '.');
$val = (float) ($conta['valor'] ?? 0);
$sub = (float) (($conta['subtotal'] ?? 0) > 0 ? $conta['subtotal'] : $val);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<title>Recibo de Recebimento #<?= (int) ($conta['id'] ?? 0) ?></title>
	<style>
		body { font-family: monospace; font-size: 12px; margin: 10px; }
		.ticket { max-width: 320px; margin: 0 auto; border: 1px dashed #333; padding: 12px; }
		.sep { border-top: 1px dashed #333; margin: 8px 0; }
		@media print { .ticket { border: none; } .no-print { display: none; } }
	</style>
</head>
<body>
<div class="ticket">
	<div style="text-align:center;">
		<b><?= $e(mb_strtoupper($nomeSistema, 'UTF-8')) ?></b><br>
		<small>RECIBO DE PAGAMENTO</small>
	</div>
	<div class="sep"></div>
	<p>Recebemos de <b><?= $e((string) ($conta['nome_cliente'] ?? 'Cliente')) ?></b> a quantia de <b>R$ <?= $fmt($sub) ?></b> referente a <b><?= $e((string) ($conta['descricao'] ?? '')) ?></b>.</p>
	<div class="sep"></div>
	<div>Valor Base: R$ <?= $fmt($val) ?></div>
	<?php if ((float) ($conta['desconto'] ?? 0) > 0): ?><div>Desconto: - R$ <?= $fmt((float) $conta['desconto']) ?></div><?php endif; ?>
	<?php if ((float) ($conta['taxa'] ?? 0) > 0): ?><div>Taxa: + R$ <?= $fmt((float) $conta['taxa']) ?></div><?php endif; ?>
	<?php if ((float) ($conta['juros'] ?? 0) > 0): ?><div>Juros: + R$ <?= $fmt((float) $conta['juros']) ?></div><?php endif; ?>
	<?php if ((float) ($conta['multa'] ?? 0) > 0): ?><div>Multa: + R$ <?= $fmt((float) $conta['multa']) ?></div><?php endif; ?>
	<div><b>Total Pago: R$ <?= $fmt($sub) ?></b></div>
	<?php if (!empty($conta['nome_forma_pgto'])): ?><div>Forma Pgto: <?= $e((string) $conta['nome_forma_pgto']) ?></div><?php endif; ?>
	<?php if (!empty($conta['obs'])): ?><div>Obs: <?= $e((string) $conta['obs']) ?></div><?php endif; ?>
	<div class="sep"></div>
	<div style="text-align:center;">Data: <?= $e($dataPgtoBr ?? date('d/m/Y')) ?></div>
	<div class="no-print" style="text-align:center; margin-top:10px;"><button onclick="window.print()">Imprimir</button></div>
</div>
</body>
</html>
