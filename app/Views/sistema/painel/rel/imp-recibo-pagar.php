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
	<title>Recibo de Pagamento #<?= (int) ($conta['id'] ?? 0) ?></title>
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
		<small>RECIBO DE PAGAMENTO (CONTA A PAGAR)</small>
	</div>
	<div class="sep"></div>
	<p>Eu, <b><?= $e((string) ($conta['nome_pessoa'] ?: 'Favorecido')) ?></b>, atesto que recebi de <b><?= $e($nomeSistema) ?></b> a quantia de <b>R$ <?= $fmt($sub) ?></b> referente a <b><?= $e((string) ($conta['descricao'] ?? '')) ?></b>.</p>
	<div class="sep"></div>
	<div><b>Valor Pago: R$ <?= $fmt($sub) ?></b></div>
	<?php if (!empty($conta['obs'])): ?><div>Obs: <?= $e((string) $conta['obs']) ?></div><?php endif; ?>
	<div class="sep"></div>
	<div style="text-align:center;">Data: <?= $e($dataPgtoBr ?? date('d/m/Y')) ?></div>
	<div style="margin-top:26px; text-align:center;">__________________________<br>Assinatura</div>
	<div class="no-print" style="text-align:center; margin-top:10px;"><button onclick="window.print()">Imprimir</button></div>
</div>
</body>
</html>
