<?php
$nomeSistema = (string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo');
$func = is_array($funcionarioDados ?? null) ? $funcionarioDados : [];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<title>Relatório de Comissões</title>
	<style>
		body { font-family: Arial, sans-serif; font-size: 11px; color: #222; margin: 18px; }
		table { width: 100%; border-collapse: collapse; margin-top: 10px; }
		th, td { border: 1px solid #ccc; padding: 5px; text-align: left; }
		th { background: #f2f2f2; }
		.right { text-align: right; }
		.box { background: #f9fafb; border: 1px solid #ddd; padding: 8px; margin-top: 10px; }
	</style>
</head>
<body>
	<div style="border-bottom:2px solid #333; padding-bottom:6px;">
		<h2 style="margin:0;"><?= $e($nomeSistema) ?> — RELATÓRIO DE COMISSÕES</h2>
		<small><?= $e($textoApuracao ?? '') ?> | <?= $e($dataHoje ?? '') ?></small>
	</div>

	<?php if (!empty($func)): ?>
		<div class="box">
			<b>Funcionário:</b> <?= $e((string) ($func['nome'] ?? '')) ?> &nbsp;|&nbsp;
			<b>Telefone:</b> <?= $e((string) ($func['telefone'] ?? '')) ?> &nbsp;|&nbsp;
			<b>Email:</b> <?= $e((string) ($func['email'] ?? '')) ?> &nbsp;|&nbsp;
			<b>Pix:</b> <?= $e((string) ($func['chave_pix'] ?? '')) ?>
		</div>
	<?php endif; ?>

	<table>
		<thead>
			<tr>
				<th>Descrição</th>
				<th>Data Serviço</th>
				<th>Vencimento</th>
				<th>Pagamento</th>
				<th class="right">Valor</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach (($comissoes ?? []) as $c): ?>
				<tr>
					<td><?= $e((string) ($c['descricao'] ?? '')) ?></td>
					<td><?= $e((string) ($c['data_lanc_br'] ?? '')) ?></td>
					<td><?= $e((string) ($c['data_venc_br'] ?? '')) ?></td>
					<td><?= $e((string) ($c['data_pgto_br'] ?? 'Pendente')) ?></td>
					<td class="right">R$ <?= $e((string) ($c['valor_f'] ?? '0,00')) ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<div class="box" style="text-align:right;">
		<b>Pagas (<?= (int) ($qtdPagas ?? 0) ?>):</b> R$ <?= $e($totalPagoFormatado ?? '0,00') ?> &nbsp;|&nbsp;
		<b>Pendentes (<?= (int) ($qtdPendentes ?? 0) ?>):</b> R$ <?= $e($totalAPagarFormatado ?? '0,00') ?>
	</div>

	<?php if ((int) ($qtdPagas ?? 0) > 0): ?>
		<div style="margin-top:40px; text-align:center;">
			CONFIRMO O RECEBIMENTO DE R$ <?= $e($totalPagoFormatado ?? '0,00') ?><br><br>
			___________________________________________________________<br>
			<?= $e((string) ($func['nome'] ?? 'Assinatura do Funcionário')) ?>
		</div>
	<?php endif; ?>
</body>
</html>
