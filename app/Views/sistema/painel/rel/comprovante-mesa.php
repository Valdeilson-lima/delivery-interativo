<?php
$nomeSistema = (string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo');
$enderecoSistema = (string) ($configSistema['endereco_sistema'] ?? '');
$telefoneSistema = (string) ($configSistema['telefone_sistema'] ?? '');
$cnpjSistema = (string) ($configSistema['cnpj_sistema'] ?? '');
$nomeMesa = (string) ($abertura['nome_mesa'] ?? '');
$cliente = (string) ($abertura['cliente'] ?? '');
$nomeGarcon = trim((string) ($abertura['nome_garcon'] ?? ''));
$pessoas = max(1, (int) ($abertura['pessoas'] ?? 1));
$obsMesa = trim((string) ($abertura['obs'] ?? ''));
$fonte = (int) ($fonteComprovante ?? 11);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<title>Comprovante Mesa <?= $e($nomeMesa) ?></title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0-beta1/dist/css/bootstrap.min.css" rel="stylesheet">
	<style type="text/css">
		* { margin: 0; padding: 0; }
		body { background: #fff; font-family: monospace; font-size: <?= $fonte ?>px; }
		.cupom { max-width: 320px; margin: 12px auto; padding: 12px; border: 1px dashed #ccc; }
		.th { border-top: 1px dashed #000; margin: 6px 0; }
		.itens { margin-bottom: 4px; }
		.valores { font-size: <?= $fonte + 1 ?>px; }
		@media print {
			.cupom { border: none; margin: 0; max-width: 100%; }
			.no-print { display: none; }
		}
	</style>
	<?php if (!empty($imprimirAutomaticamente)): ?>
		<script>
			window.addEventListener('load', function() {
				window.print();
			});
		</script>
	<?php endif; ?>
</head>
<body>
<div class="cupom">
	<div class="text-center">
		<b><?= $e(mb_strtoupper($nomeSistema, 'UTF-8')) ?></b><br>
		<?php if ($enderecoSistema !== ''): ?><small><?= $e($enderecoSistema) ?></small><br><?php endif; ?>
		<small><?= $e($telefoneSistema) ?><?= $cnpjSistema !== '' ? ' / CNPJ ' . $e($cnpjSistema) : '' ?></small>
	</div>

	<div class="th"></div>

	<div>
		<b>Mesa:</b> <?= $e($nomeMesa) ?> · <b>Pessoas:</b> <?= $pessoas ?><br>
		<b>Cliente:</b> <?= $e($cliente) ?><br>
		<?php if ($nomeGarcon !== ''): ?><b>Garçom:</b> <?= $e($nomeGarcon) ?><br><?php endif; ?>
		<b>Data:</b> <?= $e($dataFormatada ?? '') ?> · <b>Abertura:</b> <?= $e($horarioAbertura ?? '') ?>
	</div>

	<div class="th"></div>
	<div class="text-center"><b>DETALHAMENTO DA MESA</b></div>
	<div class="th"></div>

	<?php foreach (($itens ?? []) as $it): ?>
		<div class="row itens">
			<div class="col-8">
				<?= (int) ($it['quantidade'] ?? 1) ?> - <?= $e((string) ($it['nome_produto'] ?? '')) ?>
				<?= !empty($it['sigla_variacao']) ? ' ' . $e((string) $it['sigla_variacao']) : '' ?>
			</div>
			<div class="col-4 text-end">R$ <?= $e((string) ($it['total_item_formatado'] ?? '0,00')) ?></div>

			<?php if ((int) ($it['sabores'] ?? 0) > 1): ?>
				<div class="col-12" style="padding-left:14px;"><small><b>Atenção:</b> <?= (int) $it['sabores'] ?> Sabores</small></div>
			<?php endif; ?>

			<?php if (!empty($it['nome_borda'])): ?>
				<div class="col-12" style="padding-left:14px;"><small><b>Borda:</b> <?= $e((string) $it['nome_borda']) ?></small></div>
			<?php endif; ?>

			<?php if (!empty($it['adicionais'])): ?>
				<div class="col-12" style="padding-left:14px;">
					<small><b>Adicionais:</b>
						<?= $e(implode(', ', array_map(static fn (array $a): string => '(' . max(1, (int) ($a['quantidade'] ?? 1)) . ') ' . (string) ($a['nome'] ?? ''), $it['adicionais']))) ?>
					</small>
				</div>
			<?php endif; ?>

			<?php foreach (($it['grades_selecionadas'] ?? []) as $gr): ?>
				<?php
				$partesGr = [];
				foreach (($gr['itens'] ?? []) as $gi) {
					$pref = ((string) ($gr['tipo_item'] ?? '') === 'Múltiplo') ? '(' . (int) ($gi['quantidade'] ?? 1) . ') ' : '';
					$partesGr[] = $pref . (string) ($gi['texto'] ?? '');
				}
				?>
				<?php if ($partesGr !== []): ?>
					<div class="col-12" style="padding-left:14px;">
						<small><b><?= $e((string) ($gr['nome_comprovante'] ?? '')) ?>:</b> <i><?= $e(implode(', ', $partesGr)) ?></i></small>
					</div>
				<?php endif; ?>
			<?php endforeach; ?>

			<?php if (!empty($it['obs'])): ?>
				<div class="col-12" style="padding-left:14px;"><small><b>Obs:</b> <?= $e((string) $it['obs']) ?></small></div>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>

	<div class="th"></div>

	<div class="row valores">
		<div class="col-6">Total Itens</div>
		<div class="col-6 text-end"><b>R$ <?= $e($totalMesaFormatado ?? '0,00') ?></b></div>
	</div>

	<?php if ((float) ($totalComissao ?? 0) > 0): ?>
		<div class="row valores">
			<div class="col-6">Comissão Garçom</div>
			<div class="col-6 text-end"><b>R$ <?= $e($totalComissaoFormatado ?? '0,00') ?></b></div>
		</div>
	<?php endif; ?>

	<?php if ((float) ($totalCouvert ?? 0) > 0): ?>
		<div class="row valores">
			<div class="col-6">Couvert</div>
			<div class="col-6 text-end"><b>R$ <?= $e($totalCouvertFormatado ?? '0,00') ?></b></div>
		</div>
	<?php endif; ?>

	<?php if ((float) ($valorAdiantado ?? 0) > 0): ?>
		<div class="row valores">
			<div class="col-6">Valor Adiantado</div>
			<div class="col-6 text-end text-danger"><b>- R$ <?= $e($valorAdiantadoFormatado ?? '0,00') ?></b></div>
		</div>
	<?php endif; ?>

	<div class="th"></div>

	<div class="row valores">
		<div class="col-6"><b>SubTotal</b></div>
		<div class="col-6 text-end"><b>R$ <?= $e($subtotalFormatado ?? '0,00') ?></b></div>
	</div>

	<?php if ($pessoas > 1 && !empty($totalPorPessoaFormatado)): ?>
		<div class="row valores">
			<div class="col-7">Total por Pessoa (<?= $pessoas ?> Pessoas)</div>
			<div class="col-5 text-end"><b>R$ <?= $e($totalPorPessoaFormatado) ?></b></div>
		</div>
	<?php endif; ?>

	<?php if ($obsMesa !== ''): ?>
		<div class="th"></div>
		<div><small><b>Obs Mesa:</b> <?= $e($obsMesa) ?></small></div>
	<?php endif; ?>

	<div class="th"></div>
	<div class="text-center no-print mt-2">
		<button type="button" onclick="window.print()" class="btn btn-sm btn-primary">Imprimir</button>
	</div>
</div>
</body>
</html>
