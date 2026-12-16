<?php
$valor = (float) ($pedido['valor'] ?? 0);
$totalPago = (float) ($pedido['total_pago'] ?? 0);
$troco = (float) ($pedido['troco'] ?? 0);
$cupomValor = (float) ($pedido['cupom'] ?? 0);
$cupomFormatado = number_format($cupomValor, 2, ',', '.');
$pago = (string) ($pedido['pago'] ?? 'Não');
$obs = trim((string) ($pedido['obs'] ?? ''));
$tipoPgto = (string) ($pedido['tipo_pgto'] ?? '');
$entrega = (string) ($entregaExibicao ?? $pedido['entrega'] ?? 'Delivery');

$ruaCliente = (string) ($pedido['rua_cliente'] ?? '');
$numeroCliente = (string) ($pedido['numero_cliente'] ?? '');
$complementoCliente = (string) ($pedido['complemento_cliente'] ?? '');
$bairroCliente = (string) ($pedido['bairro_cliente'] ?? '');
$fonte = max(8, (int) ($fonteComprovante ?? 11));
?>
<div style="font-size: <?= $fonte ?>px;">
	<?php foreach ($itens ?? [] as $item): ?>
		<?php
		$quantidade = (int) ($item['quantidade'] ?? 1);
		$nomeProduto = (string) ($item['nome_produto'] ?? 'Produto');
		$siglaVariacao = (string) ($item['sigla_variacao'] ?? '');
		$totalItemF = (string) ($item['total_item_formatado'] ?? '0,00');
		$obsItem = trim((string) ($item['obs'] ?? ''));
		$adicionais = $item['adicionais'] ?? [];
		$ingredientesRemovidos = $item['ingredientes_removidos'] ?? [];
		$guarnicoesItem = $item['guarnicoes'] ?? [];
		$subItens = $item['sub_itens'] ?? [];
		?>
		<div class="row itens" style="margin-bottom:4px;">
			<div align="left" class="col-md-8"><?= $quantidade ?> - <?= $e($nomeProduto) ?><?= $siglaVariacao !== '' ? ' ' . $e($siglaVariacao) : '' ?></div>
			<div align="right" class="col-md-4">R$ <?= $e($totalItemF) ?></div>

			<?php foreach ($subItens as $sub): ?>
				<?php
				$nomeSub = (string) ($sub['nome_produto'] ?? '');
				$subAdc = $sub['adicionais'] ?? [];
				$subIng = $sub['ingredientes_removidos'] ?? [];
				$subObs = trim((string) ($sub['obs'] ?? ''));
				?>
				<?php if (!empty($subAdc)): ?>
					<div align="left" class="col-md-12" style="margin-left: 15px">
						<small><b><?= $e($nomeSub) ?> (<?= count($subAdc) ?>) <?= count($subAdc) > 1 ? 'Adicionais' : 'Adicional' ?> : </b><?= $e(implode(', ', array_map(static fn (array $a): string => (string) ($a['nome'] ?? ''), $subAdc))) ?></small>
					</div>
				<?php endif; ?>
				<?php if (!empty($subIng)): ?>
					<div align="left" class="col-md-12" style="margin-left: 15px">
						<small><b><?= $e($nomeSub) ?> (<?= count($subIng) ?>) <?= count($subIng) > 1 ? 'Retirar Ingredientes' : 'Retirar Ingrediente' ?> : </b><?= $e(implode(', ', array_map(static fn (array $i): string => (string) ($i['nome'] ?? ''), $subIng))) ?></small>
					</div>
				<?php endif; ?>
				<?php if ($subObs !== ''): ?>
					<div align="left" class="col-md-12" style="margin-left: 15px">
						<small><b>Observação (<?= $e($nomeSub) ?>) : </b><?= $e($subObs) ?></small>
					</div>
				<?php endif; ?>
			<?php endforeach; ?>

			<?php if (!empty($adicionais)): ?>
				<div align="left" class="col-md-12" style="margin-left: 15px">
					<small><b>(<?= count($adicionais) ?>) <?= count($adicionais) > 1 ? 'Adicionais' : 'Adicional' ?> : </b><?= $e(implode(', ', array_map(static fn (array $a): string => (((int) ($a['quantidade'] ?? 1)) > 1 ? '(' . (int) $a['quantidade'] . ') ' : '') . (string) ($a['nome'] ?? ''), $adicionais))) ?></small>
				</div>
			<?php endif; ?>

			<?php if ((int) ($item['sabores'] ?? 0) > 1): ?>
				<div align="left" class="col-md-12" style="margin-left: 15px">
					<small><b>Atenção: </b><?= (int) $item['sabores'] ?> Sabores</small>
				</div>
			<?php endif; ?>

			<?php if (trim((string) ($item['nome_borda'] ?? '')) !== ''): ?>
				<div align="left" class="col-md-12" style="margin-left: 15px">
					<small><b>Borda: </b><?= $e((string) $item['nome_borda']) ?></small>
				</div>
			<?php endif; ?>

			<?php if (!empty($ingredientesRemovidos)): ?>
				<div align="left" class="col-md-12" style="margin-left: 15px">
					<small><b>(<?= count($ingredientesRemovidos) ?>) <?= count($ingredientesRemovidos) > 1 ? 'Retirar Ingredientes' : 'Retirar Ingrediente' ?> : </b><?= $e(implode(', ', array_map(static fn (array $i): string => (string) ($i['nome'] ?? ''), $ingredientesRemovidos))) ?></small>
				</div>
			<?php endif; ?>

			<?php if (!empty($guarnicoesItem)): ?>
				<div align="left" class="col-md-12" style="margin-left: 15px">
					<small><b>(<?= count($guarnicoesItem) ?>) <?= count($guarnicoesItem) > 1 ? 'Guarnições' : 'Guarnição' ?> : </b><?= $e(implode(', ', array_map(static fn (array $g): string => (string) ($g['nome'] ?? ''), $guarnicoesItem))) ?></small>
				</div>
			<?php endif; ?>

			<?php if (!empty($item['grades_selecionadas'])): ?>
				<?php foreach ($item['grades_selecionadas'] as $gr): ?>
					<?php
					$partesGr = [];
					foreach (($gr['itens'] ?? []) as $gi) {
						$qtdPrefix = ((string) ($gr['tipo_item'] ?? '') === 'Múltiplo') ? '(' . (int) ($gi['quantidade'] ?? 1) . ')' : '';
						$partesGr[] = $qtdPrefix . (string) ($gi['texto'] ?? '');
					}
					?>
					<div align="left" class="col-md-12" style="margin-left: 15px">
						<small><b><?= $e((string) ($gr['nome_comprovante'] ?? '')) ?> : </b><i><?= $e(implode(', ', $partesGr)) ?></i></small>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>

			<?php if ($obsItem !== ''): ?>
				<div align="left" class="col-md-12" style="margin-left: 15px">
					<small><b>Observação : </b><?= $e($obsItem) ?></small>
				</div>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>

	<hr style="border-top: 1px dashed #000;">

	<?php if ($entrega === 'Delivery'): ?>
		<div class="row">
			<div class="col-md-6">Total</div>
			<div class="col-md-6" align="right">R$ <?= $e($valorDosItensFormatado) ?></div>
		</div>
		<div class="row">
			<div class="col-md-6">Frete</div>
			<div class="col-md-6" align="right">R$ <?= $e($taxaEntregaFormatada) ?></div>
		</div>
	<?php endif; ?>

	<?php if ($cupomValor > 0): ?>
		<div class="row">
			<div class="col-md-6">Desconto Cupom</div>
			<div class="col-md-6" align="right">- R$ <?= $e($cupomFormatado) ?></div>
		</div>
	<?php endif; ?>

	<div class="row">
		<div class="col-md-6">SubTotal</div>
		<div class="col-md-6" align="right">R$ <b><?= $e($valorFormatado) ?></b></div>
	</div>

	<?php if (abs($totalPago - $valor) > 0.001): ?>
		<div class="row">
			<div class="col-md-6">Valor Recebido</div>
			<div class="col-md-6" align="right">R$ <?= $e($totalPagoFormatado) ?></div>
		</div>
	<?php endif; ?>

	<?php if ($troco > 0): ?>
		<div class="row">
			<div class="col-md-6">Troco</div>
			<div class="col-md-6" align="right">R$ <?= $e($trocoFormatado) ?></div>
		</div>
	<?php endif; ?>

	<hr style="border-top: 1px dashed #000;">

	<div class="row">
		<div class="col-md-6">Forma de Pagamento</div>
		<div class="col-md-6" align="right"><?= $e($tipoPgto) ?></div>
	</div>
	<div class="row">
		<div class="col-md-6">Forma de Entrega</div>
		<div class="col-md-6" align="right"><?= $e($entrega) ?></div>
	</div>
	<div class="row">
		<div class="col-md-6">Está Pago</div>
		<div class="col-md-6" align="right"><b><?= $e($pago) ?></b></div>
	</div>

	<?php if ($entrega === 'Delivery'): ?>
		<hr style="border-top: 1px dashed #000;">
		<div align="center">
			<b>Endereço para Entrega</b><br>
			<?= $e(trim($ruaCliente . ' ' . $numeroCliente . ' ' . $complementoCliente)) ?><br>
			<?= $e($bairroCliente) ?>
		</div>
	<?php endif; ?>

	<?php if ($obs !== ''): ?>
		<hr style="border-top: 1px dashed #000;">
		<div align="center">
			<b>Observação do Pedido</b><br>
			<?= $e($obs) ?>
		</div>
	<?php endif; ?>
</div>
