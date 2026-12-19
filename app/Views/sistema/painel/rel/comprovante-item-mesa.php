<?php
$nomeSistema = (string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo');
$fonte = max(8, (int) ($fonteComprovante ?? 11));
$idItem = (int) ($item['id'] ?? 0);
$nomeMesa = (string) ($item['nome_mesa'] ?? '');
$nomeGarcon = (string) ($item['nome_garcon'] ?? '');
$hora = (string) ($item['hora_curta'] ?? '');
$status = (string) ($item['status'] ?? '');
$quantidade = (int) ($item['quantidade'] ?? 1);
$nomeProduto = (string) ($item['nome_produto'] ?? 'Produto');
$siglaVariacao = trim((string) ($item['sigla_variacao'] ?? ''));
$totalItemF = (string) ($item['total_item_formatado'] ?? '0,00');
$sabores = (int) ($item['sabores'] ?? 0);
$nomeBorda = trim((string) ($item['nome_borda'] ?? ''));
$obsItem = trim((string) ($item['obs'] ?? ''));
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<title>Comprovante Item Cozinha #<?= $idItem ?></title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0-beta1/dist/css/bootstrap.min.css" rel="stylesheet">
	<style type="text/css">
		* { margin: 0; padding: 0; }
		body { background: #fff; font-family: monospace; font-size: <?= $fonte ?>px; }
		.cupom { max-width: 320px; margin: 12px auto; padding: 12px; border: 1px dashed #ccc; }
		.th { border-top: 1px dashed #000; margin: 6px 0; }
		@media print { .cupom { border: none; margin: 0; max-width: 100%; } .no-print { display: none; } }
	</style>
	<?php if (!empty($imprimirAutomaticamente)): ?>
		<script>window.addEventListener('load', function() { window.print(); });</script>
	<?php endif; ?>
</head>
<body>
<div class="cupom">
	<div class="text-center">
		<b><?= $e(mb_strtoupper($nomeSistema, 'UTF-8')) ?></b><br>
		<b>COMPROVANTE ITEM COZINHA</b>
	</div>
	<div class="th"></div>
	<div class="text-center">
		<b>Mesa:</b> <?= $e($nomeMesa) ?><br>
		<?php if ($nomeGarcon !== ''): ?><b>Garçon:</b> <?= $e($nomeGarcon) ?><br><?php endif; ?>
		Item: <b>#<?= $idItem ?></b> - Hora: <?= $e($hora) ?><br>
		Status: <b><?= $e($status !== '' ? $status : 'Lançado') ?></b>
	</div>
	<div class="th"></div>

	<div class="row">
		<div class="col-8"><b><?= $quantidade ?> - <?= $e($nomeProduto) ?><?= $siglaVariacao !== '' ? ' ' . $e($siglaVariacao) : '' ?></b></div>
		<div class="col-4 text-end">R$ <?= $e($totalItemF) ?></div>
	</div>

	<?php if ($sabores > 1): ?>
		<div style="padding-left:12px;"><small><b>Atenção:</b> <?= $sabores ?> Sabores</small></div>
	<?php endif; ?>
	<?php if ($nomeBorda !== ''): ?>
		<div style="padding-left:12px;"><small><b>Borda:</b> <?= $e($nomeBorda) ?></small></div>
	<?php endif; ?>
	<?php if (!empty($item['adicionais'])): ?>
		<div style="padding-left:12px;">
			<small><b>Adicionais:</b> <?= $e(implode(', ', array_map(static fn(array $a): string => '(' . max(1, (int) ($a['quantidade'] ?? 1)) . ') ' . (string) ($a['nome'] ?? ''), $item['adicionais']))) ?></small>
		</div>
	<?php endif; ?>
	<?php if (!empty($item['guarnicoes'])): ?>
		<div style="padding-left:12px;">
			<small><b>Guarnições:</b> <?= $e(implode(', ', array_map(static fn(array $g): string => (string) ($g['nome'] ?? ''), $item['guarnicoes']))) ?></small>
		</div>
	<?php endif; ?>
	<?php if (!empty($item['ingredientes_removidos'])): ?>
		<div style="padding-left:12px;">
			<small><b>Retirar:</b> <?= $e(implode(', ', array_map(static fn(array $i): string => (string) ($i['nome'] ?? ''), $item['ingredientes_removidos']))) ?></small>
		</div>
	<?php endif; ?>
	<?php foreach (($item['grades_selecionadas'] ?? []) as $gr): ?>
		<?php
		$partesGr = [];
		foreach (($gr['itens'] ?? []) as $gi) {
			$pref = ((string) ($gr['tipo_item'] ?? '') === 'Múltiplo') ? '(' . (int) ($gi['quantidade'] ?? 1) . ') ' : '';
			$partesGr[] = $pref . (string) ($gi['texto'] ?? '');
		}
		?>
		<?php if ($partesGr !== []): ?>
			<div style="padding-left:12px;"><small><b><?= $e((string) ($gr['nome_comprovante'] ?? '')) ?>:</b> <i><?= $e(implode(', ', $partesGr)) ?></i></small></div>
		<?php endif; ?>
	<?php endforeach; ?>
	<?php if ($obsItem !== ''): ?>
		<div style="padding-left:12px; margin-top:4px;"><small><b>Observação:</b> <?= $e($obsItem) ?></small></div>
	<?php endif; ?>

	<div class="th"></div>
	<div class="text-center no-print mt-2">
		<button type="button" onclick="window.print()" class="btn btn-sm btn-primary">Imprimir</button>
	</div>
</div>
</body>
</html>
