<?php
$nomeSistema = (string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo');
$caixa = is_array($detalhamento['caixa'] ?? null) ? $detalhamento['caixa'] : [];
$entradas = is_array($detalhamento['entradas'] ?? null) ? $detalhamento['entradas'] : [];
$saidas = is_array($detalhamento['saidas'] ?? null) ? $detalhamento['saidas'] : [];
$sangrias = is_array($detalhamento['sangrias'] ?? null) ? $detalhamento['sangrias'] : [];
$resumoEnt = is_array($detalhamento['resumo_entradas_pgto'] ?? null) ? $detalhamento['resumo_entradas_pgto'] : [];
$resumoSai = is_array($detalhamento['resumo_saidas_pgto'] ?? null) ? $detalhamento['resumo_saidas_pgto'] : [];
$fmt = static fn(float $v): string => number_format($v, 2, ',', '.');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<title>Detalhamento de Caixa #<?= (int) ($caixa['id'] ?? 0) ?></title>
	<style>
		body { font-family: Arial, sans-serif; font-size: 11px; color: #222; margin: 18px; }
		h2, h3 { margin: 8px 0; }
		table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
		th, td { border: 1px solid #ccc; padding: 5px; text-align: left; }
		th { background: #f2f2f2; }
		.right { text-align: right; }
		.verde { color: #15803d; font-weight: bold; }
		.vermelho { color: #b91c1c; font-weight: bold; }
		.box { background: #f9fafb; border: 1px solid #ddd; padding: 8px; margin-bottom: 12px; }
	</style>
</head>
<body>
	<div style="display:flex; justify-content:space-between; border-bottom:2px solid #333; padding-bottom:6px; margin-bottom:10px;">
		<div>
			<h2 style="margin:0;"><?= $e($nomeSistema) ?></h2>
			<small>DETALHAMENTO DE CAIXA #<?= (int) ($caixa['id'] ?? 0) ?></small>
		</div>
		<div style="text-align:right;"><small><?= $e($dataHoje ?? '') ?></small></div>
	</div>

	<div class="box">
		<b>Operador:</b> <?= $e((string) ($caixa['nome_operador'] ?? '')) ?> &nbsp;|&nbsp;
		<b>Abertura:</b> <?= $e($dataAberturaBr ?? '') ?> (R$ <?= $fmt((float) ($caixa['valor_abertura'] ?? 0)) ?>) &nbsp;|&nbsp;
		<b>Fechamento:</b> <?= $e($dataFechamentoBr ?? 'Aberto') ?>
		<?php if (!empty($caixa['data_fechamento'])): ?>
			(R$ <?= $fmt((float) ($caixa['valor_fechamento'] ?? 0)) ?>) &nbsp;|&nbsp;
			<b>Quebra:</b> <span class="<?= abs((float) ($caixa['quebra'] ?? 0)) < 0.005 ? 'verde' : 'vermelho' ?>">R$ <?= $fmt((float) ($caixa['quebra'] ?? 0)) ?></span>
		<?php endif; ?>
		<?php if (!empty($caixa['obs'])): ?><br><b>Obs:</b> <?= $e((string) $caixa['obs']) ?><?php endif; ?>
	</div>

	<h3>Entradas (Total: <span class="verde">R$ <?= $fmt((float) ($detalhamento['total_entradas'] ?? 0)) ?></span>)</h3>
	<?php if (!empty($resumoEnt)): ?>
		<table>
			<thead><tr><th>Forma de Pagamento</th><th class="right">Total Entradas</th></tr></thead>
			<tbody>
				<?php foreach ($resumoEnt as $fp => $val): ?>
					<tr><td><?= $e((string) $fp) ?></td><td class="right">R$ <?= $fmt((float) $val) ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<?php if (!empty($entradas)): ?>
		<table>
			<thead><tr><th>Descrição</th><th>Referência</th><th>Cliente</th><th>Forma Pgto</th><th>Data / Hora</th><th class="right">Valor</th></tr></thead>
			<tbody>
				<?php foreach ($entradas as $ent): ?>
					<?php $v = (float) (($ent['subtotal'] ?? 0) > 0 ? $ent['subtotal'] : ($ent['valor'] ?? 0)); ?>
					<tr>
						<td><?= $e((string) ($ent['descricao'] ?? '')) ?></td>
						<td><?= $e((string) ($ent['referencia'] ?? '')) ?></td>
						<td><?= $e((string) ($ent['nome_cliente'] ?? '')) ?></td>
						<td><?= $e((string) ($ent['nome_forma_pgto'] ?? '')) ?></td>
						<td><?= $e((string) ($ent['data_pgto_br'] ?? $ent['data_pgto'] ?? '')) ?> <?= $e(substr((string) ($ent['hora'] ?? ''), 0, 5)) ?></td>
						<td class="right">R$ <?= $fmt($v) ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<h3>Saídas (Total: <span class="vermelho">R$ <?= $fmt((float) ($detalhamento['total_saidas'] ?? 0)) ?></span>)</h3>
	<?php if (!empty($resumoSai)): ?>
		<table>
			<thead><tr><th>Forma de Pagamento</th><th class="right">Total Saídas</th></tr></thead>
			<tbody>
				<?php foreach ($resumoSai as $fp => $val): ?>
					<tr><td><?= $e((string) $fp) ?></td><td class="right">R$ <?= $fmt((float) $val) ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<?php if (!empty($saidas)): ?>
		<table>
			<thead><tr><th>Descrição</th><th>Pessoa</th><th>Forma Pgto</th><th>Data / Hora</th><th class="right">Valor</th></tr></thead>
			<tbody>
				<?php foreach ($saidas as $sai): ?>
					<?php $v = (float) (($sai['subtotal'] ?? 0) > 0 ? $sai['subtotal'] : ($sai['valor'] ?? 0)); ?>
					<tr>
						<td><?= $e((string) ($sai['descricao'] ?? '')) ?></td>
						<td><?= $e((string) ($sai['nome_pessoa'] ?? '')) ?></td>
						<td><?= $e((string) ($sai['nome_forma_pgto'] ?? '')) ?></td>
						<td><?= $e((string) ($sai['data_pgto_br'] ?? $sai['data_pgto'] ?? '')) ?> <?= $e(substr((string) ($sai['hora'] ?? ''), 0, 5)) ?></td>
						<td class="right">R$ <?= $fmt($v) ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<h3>Sangrias (Total: <span class="vermelho">R$ <?= $fmt((float) ($detalhamento['total_sangrias'] ?? 0)) ?></span>)</h3>
	<?php if (!empty($sangrias)): ?>
		<table>
			<thead><tr><th>Feita Por</th><th>Data</th><th>Hora</th><th class="right">Valor</th></tr></thead>
			<tbody>
				<?php foreach ($sangrias as $san): ?>
					<tr>
						<td><?= $e((string) ($san['nome_feito_por'] ?? '')) ?></td>
						<td><?= $e((string) ($san['data_br'] ?? $san['data'] ?? '')) ?></td>
						<td><?= $e(substr((string) ($san['hora'] ?? ''), 0, 5)) ?></td>
						<td class="right">R$ <?= $fmt((float) ($san['valor'] ?? 0)) ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<div class="box" style="text-align:right; font-size:13px;">
		<b>SALDO FINAL DO CAIXA:</b>
		<span class="<?= ((float) ($detalhamento['valor_final'] ?? 0)) >= 0 ? 'verde' : 'vermelho' ?>">
			R$ <?= $fmt((float) ($detalhamento['valor_final'] ?? 0)) ?>
		</span>
	</div>

	<div style="margin-top:40px; text-align:center;">
		___________________________________________________________<br>
		Assinatura do Operador / Responsável
	</div>
</body>
</html>
