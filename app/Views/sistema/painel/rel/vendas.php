<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8" />
	<title>Relatório de Vendas</title>
	<style>
		@page {
			margin: 0px;
		}

		body {
			margin-top: 5px;
			font-family: Times, "Times New Roman", Georgia, serif;
		}

		.footer {
			margin-top: 20px;
			width: 100%;
			background-color: #ebebeb;
			padding: 5px;
			position: absolute;
			bottom: 0;
		}

		.cabecalho {
			padding: 10px;
			margin-bottom: 30px;
			width: 100%;
			font-family: Times, "Times New Roman", Georgia, serif;
		}

		.titulo_cab {
			color: #0340a3;
			font-size: 20px;
		}

		.area-cab {
			display: block;
			width: 100%;
			height: 10px;
		}

		.imagem {
			width: 80px;
			position: absolute;
			right: 20px;
			top: 10px;
		}

		.titulo_img {
			position: absolute;
			margin-top: 10px;
			margin-left: 10px;
		}

		.data_img {
			position: absolute;
			margin-top: 40px;
			margin-left: 10px;
			border-bottom: 1px solid #000;
			font-size: 10px;
		}

		.mx-2 {
			margin-left: 10px;
			margin-right: 10px;
		}

		.text-danger {
			color: #dc3545;
		}

		.text-success {
			color: #198754;
		}

		table.borda {
			width: 100%;
			border-collapse: collapse;
			background: #FFF;
			font-size: 12px;
			vertical-align: middle;
		}

		table.borda td {
			border: 1px solid #dbdbdb;
			padding: 6px;
		}

		table.borda th {
			border: 1px solid #dbdbdb;
			background: #ededed;
			font-size: 13px;
			padding: 6px;
		}

		table.borda tbody tr:nth-child(odd) {
			background-color: #f9f9f9;
		}
	</style>
</head>
<body>

	<div class="titulo_cab titulo_img"><u>Relatório de Vendas <?= $e((string) $acaoRel) ?> <?= $e((string) $textoForma) ?></u></div>
	<div class="data_img"><?= $e((string) $dataHoje) ?></div>

	<img class="imagem" src="<?= $e((string) $logoRelSrc) ?>">

	<br><br><br>
	<div class="cabecalho" style="border-bottom: solid 1px #0340a3"></div>

	<div class="mx-2">
		<section class="area-cab">
			<div>
				<small><small><small><u><?= $e((string) $textoApuracao) ?></u></small></small></small>
			</div>
		</section>
		<br>

		<?php if (!empty($vendas)): ?>
			<table class="borda" cellpadding="6">
				<thead>
					<tr align="center">
						<th>Cliente</th>
						<th>Valor</th>
						<th>Total Pago</th>
						<th>Troco</th>
						<th>Forma PGTO</th>
						<th>Data</th>
						<th>Hora</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($vendas as $v): ?>
						<tr align="center">
							<td align="left">
								<img src="<?= $e((string) $v['icone_src']) ?>" width="11px" height="11px" style="margin-top:3px">
								<b>Pedido (<?= (int) $v['id'] ?>)</b> / <?= $e((string) ($v['nome_cliente'] ?? 'Nenhum!')) ?>
							</td>
							<td>R$ <?= $e((string) $v['valor_formatado']) ?></td>
							<td>R$ <?= $e((string) $v['total_pago_formatado']) ?></td>
							<td>R$ <?= $e((string) $v['troco_formatado']) ?></td>
							<td><?= $e((string) ($v['tipo_pgto'] ?? '')) ?></td>
							<td><?= $e((string) $v['data_formatada']) ?></td>
							<td><?= $e((string) ($v['hora'] ?? '')) ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php else: ?>
			Não possuem registros para serem exibidos!
		<?php endif; ?>
	</div>

	<div style="padding: 8px;">
		<div align="right" style="margin-right: 20px">
			<span class="text-danger"><small><small><small><small>VENDAS CANCELADAS</small> : R$ <?= $e((string) $totalCanceladasFormatado) ?></small></small></small></span>
			<span class="text-success"><small><small><small><small>VENDAS RECEBIDAS</small> : R$ <?= $e((string) $totalVendasFormatado) ?></small></small></small></span>
		</div>
	</div>
	<div class="cabecalho" style="border-bottom: solid 1px #0340a3"></div>

	<div class="footer" align="center">
		<span style="font-size:10px"><?= $e((string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo')) ?></span>
	</div>

</body>
</html>
