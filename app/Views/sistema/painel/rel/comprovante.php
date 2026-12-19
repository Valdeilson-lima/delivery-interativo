<?php
$nomeSistema = (string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo');
$enderecoSistema = (string) ($configSistema['endereco_sistema'] ?? '');
$telefoneSistema = (string) ($configSistema['telefone_sistema'] ?? '');
$cnpjSistema = trim((string) ($configSistema['cnpj_sistema'] ?? $configSistema['cnpj'] ?? ''));
$fonteComprovante = max(8, (int) ($fonteComprovante ?? $configSistema['fonte_comprovante'] ?? 11));
$imprimirAuto = !isset($imprimirAutomaticamente) || (bool) $imprimirAutomaticamente;

$id = (int) ($pedido['id'] ?? 0);
$numeroPedido = (int) ($pedido['pedido'] ?? 0) > 0 ? (int) $pedido['pedido'] : $id;
$valor = (float) ($pedido['valor'] ?? 0);
$totalPago = (float) ($pedido['total_pago'] ?? 0);
$troco = (float) ($pedido['troco'] ?? 0);
$cupomValor = (float) ($pedido['cupom'] ?? 0);
$cupomFormatado = number_format($cupomValor, 2, ',', '.');
$hora = (string) ($pedido['hora'] ?? '');
$pago = (string) ($pedido['pago'] ?? 'Não');
$entrega = (string) ($pedido['entrega'] ?? 'Delivery');
$mesaPedido = trim((string) ($pedido['mesa'] ?? ''));
$obsPedido = trim((string) ($pedido['obs'] ?? ''));

$nomeCliente = (string) ($pedido['nome_cliente'] ?? '');
$telefoneCliente = (string) ($pedido['telefone_cliente'] ?? '');
$ruaCliente = (string) ($pedido['rua_cliente'] ?? '');
$numeroCliente = (string) ($pedido['numero_cliente'] ?? '');
$complementoCliente = (string) ($pedido['complemento_cliente'] ?? '');
$bairroCliente = (string) ($pedido['bairro_cliente'] ?? '');
$cidadeCliente = (string) ($pedido['cidade_cliente'] ?? '');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<title>Comprovante Pedido #<?= $id ?></title>
	<script src="//cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
	<?php if ($imprimirAuto): ?>
	<script type="text/javascript">
		$(document).ready(function() {
			window.print();
			window.close();
		});
	</script>
	<?php endif; ?>
	<style type="text/css">
		* {
			margin: 0px;
			padding: 0px;
			background-color: #ffffff;
		}
		.ttu {
			text-transform: uppercase;
			font-weight: bold;
			font-size: 1.2em;
		}
		.printer-ticket {
			display: table !important;
			width: 100%;
			max-width: 400px;
			font-weight: light;
			line-height: 1.3em;
			padding: 0px;
			font-family: TimesNewRoman, Geneva, sans-serif;
			font-size: <?= $fonteComprovante ?>px;
		}
		th {
			font-weight: inherit;
			padding: 5px;
			text-align: center;
			border-bottom: 1px dashed #000000;
		}
		.cor {
			color: #000000;
		}
		.title {
			font-size: 1.5em;
		}
		.margem-superior {
			padding-top: 5px;
		}
	</style>
</head>
<body>

<table class="printer-ticket">
	<tr>
		<th class="ttu title" colspan="3"><?= $e($nomeSistema) ?></th>
	</tr>
	<tr>
		<th colspan="3">
			<?= $e($enderecoSistema) ?> <br />
			Contato: <?= $e($telefoneSistema) ?>
			<?php if ($cnpjSistema !== ''): ?> / CNPJ <?= $e($cnpjSistema) ?><?php endif; ?>
		</th>
	</tr>
	<tr>
		<th colspan="3">
			<?php if ($mesaPedido !== '' && $mesaPedido !== '0'): ?>
				<b>Mesa: <?= $e($mesaPedido) ?></b> /
			<?php endif; ?>
			Cliente <?= $e($nomeCliente) ?> Tel: <?= $e($telefoneCliente) ?>
			<br>
			Pedido: <b><?= $numeroPedido ?></b> - Data: <?= $e($dataFormatada) ?> Hora: <?= $e($hora) ?>
		</th>
	</tr>
	<tr>
		<th class="ttu margem-superior" colspan="3">Comprovante de Venda</th>
	</tr>
	<tr>
		<th colspan="3">CUPOM NÃO FISCAL</th>
	</tr>

	<tbody>
		<?php foreach ($itens as $item): ?>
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
			<tr>
				<td colspan="1" width="90%"><?= $quantidade ?> - <?= $e($nomeProduto) ?><?= $siglaVariacao !== '' ? ' ' . $e($siglaVariacao) : '' ?></td>
				<td colspan="2" align="right">R$ <?= $e($totalItemF) ?></td>
			</tr>

			<?php foreach ($subItens as $sub): ?>
				<?php
				$nomeSub = (string) ($sub['nome_produto'] ?? '');
				$subAdc = $sub['adicionais'] ?? [];
				$subIng = $sub['ingredientes_removidos'] ?? [];
				$subObs = trim((string) ($sub['obs'] ?? ''));
				?>
				<?php if (!empty($subAdc)): ?>
					<?php
					$qtdSubAdc = count($subAdc);
					$txtSubAdc = $nomeSub . ' (' . $qtdSubAdc . ') ' . ($qtdSubAdc > 1 ? 'Adicionais' : 'Adicional');
					$nomesSubAdc = array_map(static fn (array $a): string => (string) ($a['nome'] ?? ''), $subAdc);
					?>
					<tr>
						<td colspan="3" width="100%">
							<small><b>&nbsp;&nbsp;&nbsp;<?= $e($txtSubAdc) ?> : </b><?= $e(implode(', ', $nomesSubAdc)) ?></small>
						</td>
					</tr>
				<?php endif; ?>

				<?php if (!empty($subIng)): ?>
					<?php
					$qtdSubIng = count($subIng);
					$txtSubIng = $nomeSub . ' (' . $qtdSubIng . ') ' . ($qtdSubIng > 1 ? 'Retirar Ingredientes' : 'Retirar Ingrediente');
					$nomesSubIng = array_map(static fn (array $i): string => (string) ($i['nome'] ?? ''), $subIng);
					?>
					<tr>
						<td colspan="3" width="100%">
							<small><b>&nbsp;&nbsp;&nbsp;<?= $e($txtSubIng) ?> : </b><?= $e(implode(', ', $nomesSubIng)) ?></small>
						</td>
					</tr>
				<?php endif; ?>

				<?php if ($subObs !== ''): ?>
					<tr>
						<td colspan="3" width="100%">
							<small><b>&nbsp;&nbsp;&nbsp;Observação (<?= $e($nomeSub) ?>) : </b><?= $e($subObs) ?></small>
						</td>
					</tr>
				<?php endif; ?>
			<?php endforeach; ?>

			<?php if (!empty($adicionais)): ?>
				<?php
				$qtdAdc = count($adicionais);
				$textoAdc = '(' . $qtdAdc . ') ' . ($qtdAdc > 1 ? 'Adicionais' : 'Adicional');
				$nomesAdc = array_map(
					static fn (array $a): string => (((int) ($a['quantidade'] ?? 1)) > 1 ? '(' . (int) $a['quantidade'] . ') ' : '') . (string) ($a['nome'] ?? ''),
					$adicionais
				);
				?>
				<tr>
					<td colspan="2" width="80%">
						<small><b>&nbsp;&nbsp;&nbsp;<?= $e($textoAdc) ?> : </b><?= $e(implode(', ', $nomesAdc)) ?></small>
					</td>
				</tr>
			<?php endif; ?>

			<?php if ((int) ($item['sabores'] ?? 0) > 1): ?>
				<tr>
					<td colspan="3" width="100%">
						<small><b>&nbsp;&nbsp;&nbsp;Atenção: </b><?= (int) $item['sabores'] ?> Sabores</small>
					</td>
				</tr>
			<?php endif; ?>

			<?php if (trim((string) ($item['nome_borda'] ?? '')) !== ''): ?>
				<tr>
					<td colspan="3" width="100%">
						<small><b>&nbsp;&nbsp;&nbsp;Borda: </b><?= $e((string) $item['nome_borda']) ?></small>
					</td>
				</tr>
			<?php endif; ?>

			<?php if (!empty($ingredientesRemovidos)): ?>
				<?php
				$qtdIng = count($ingredientesRemovidos);
				$textoIng = '(' . $qtdIng . ') ' . ($qtdIng > 1 ? 'Retirar Ingredientes' : 'Retirar Ingrediente');
				$nomesIng = array_map(static fn (array $i): string => (string) ($i['nome'] ?? ''), $ingredientesRemovidos);
				?>
				<tr>
					<td colspan="3" width="100%">
						<small><b>&nbsp;&nbsp;&nbsp;<?= $e($textoIng) ?> : </b><?= $e(implode(', ', $nomesIng)) ?></small>
					</td>
				</tr>
			<?php endif; ?>

			<?php if (!empty($guarnicoesItem)): ?>
				<?php
				$qtdGuar = count($guarnicoesItem);
				$textoGuar = '(' . $qtdGuar . ') ' . ($qtdGuar > 1 ? 'Guarnições' : 'Guarnição');
				$nomesGuar = array_map(static fn (array $g): string => (string) ($g['nome'] ?? ''), $guarnicoesItem);
				?>
				<tr>
					<td colspan="3" width="100%">
						<small><b>&nbsp;&nbsp;&nbsp;<?= $e($textoGuar) ?> : </b><?= $e(implode(', ', $nomesGuar)) ?></small>
					</td>
				</tr>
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
					<tr>
						<td colspan="3" width="100%">
							<small><b>&nbsp;&nbsp;&nbsp;<?= $e((string) ($gr['nome_comprovante'] ?? '')) ?> : </b><i><?= $e(implode(', ', $partesGr)) ?></i></small>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>

			<?php if ($obsItem !== ''): ?>
				<tr>
					<td colspan="2" width="100%">
						<small><b>&nbsp;&nbsp;&nbsp;Observação : </b><?= $e($obsItem) ?></small>
					</td>
				</tr>
			<?php endif; ?>

			<tr><td></td></tr>
		<?php endforeach; ?>
	</tbody>

	<tfoot>
		<tr>
			<th class="ttu cor" colspan="3"></th>
		</tr>

		<?php if ($entrega === 'Delivery'): ?>
			<tr>
				<td colspan="1" width="60%">Total</td>
				<td colspan="2" align="right">R$ <?= $e($valorDosItensFormatado) ?></td>
			</tr>
			<tr>
				<td colspan="1" width="60%">Frete</td>
				<td colspan="2" align="right">R$ <?= $e($taxaEntregaFormatada) ?></td>
			</tr>
		<?php endif; ?>

		<?php if ($cupomValor > 0): ?>
			<tr>
				<td colspan="1" width="60%">Desconto</td>
				<td colspan="2" align="right">- R$ <?= $e($cupomFormatado) ?></td>
			</tr>
		<?php endif; ?>

		<tr>
			<td colspan="1" width="60%">SubTotal</td>
			<td colspan="2" align="right"><b>R$ <?= $e($valorFormatado) ?></b></td>
		</tr>

		<?php if (abs($totalPago - $valor) > 0.001): ?>
			<tr>
				<td colspan="1" width="60%">Valor Recebido</td>
				<td colspan="2" align="right">R$ <?= $e($totalPagoFormatado) ?></td>
			</tr>
		<?php endif; ?>

		<?php if ($troco > 0): ?>
			<tr>
				<td colspan="1" width="60%">Troco</td>
				<td colspan="2" align="right">R$ <?= $e($trocoFormatado) ?></td>
			</tr>
		<?php endif; ?>

		<tr>
			<th class="ttu cor" colspan="3"></th>
		</tr>

		<tr>
			<td colspan="1" width="50%">Forma de Pagamento</td>
			<td colspan="2" align="right"><?= $e($tipoPgtoExibicao) ?></td>
		</tr>
		<tr>
			<td colspan="1" width="50%">Forma de Entrega</td>
			<td colspan="2" align="right"><?= $e($entrega) ?></td>
		</tr>
		<tr>
			<td colspan="2">Está Pago?</td>
			<td align="right"><?= $e($pago) ?></td>
		</tr>

		<tr>
			<th class="ttu cor" colspan="3"></th>
		</tr>

		<?php if ($entrega === 'Delivery'): ?>
			<tr>
				<th colspan="3">
					<b>Endereço para Entrega</b>
					<br>
					<?= $e(trim($ruaCliente . ' ' . $numeroCliente . ' ' . $complementoCliente)) ?>
					<?= $e(trim($bairroCliente . ' ' . $cidadeCliente)) ?>
				</th>
			</tr>
		<?php endif; ?>

		<?php if ($obsPedido !== ''): ?>
			<tr>
				<th colspan="3">
					<b>Observações do Pedido</b>
					<br>
					<?= $e($obsPedido) ?>
				</th>
			</tr>
		<?php endif; ?>
	</tfoot>
</table>

</body>
</html>
