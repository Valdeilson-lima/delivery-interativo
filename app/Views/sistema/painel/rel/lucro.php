<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8" />
	<title>Demonstrativo de Lucro</title>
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
	</style>
</head>
<body>

	<div class="titulo_cab titulo_img"><u>Demonstrativo de Lucro </u></div>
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

		<table class="borda" cellpadding="6">
			<thead>
				<tr align="center">
					<td scope="col" align="center"><b>Vendas</b></td>
					<td scope="col"><b>Recebimentos</b></td>
					<td scope="col"><b>Despesas</b></td>
					<td scope="col"><b>Compras</b></td>
				</tr>
			</thead>
			<tbody>
				<tr align="center">
					<td class="text-success">R$ <?= $e((string) $totalVendasFormatado) ?></td>
					<td class="text-success">R$ <?= $e((string) $totalReceberFormatado) ?></td>
					<td class="text-danger">R$ <?= $e((string) $totalPagarFormatado) ?></td>
					<td class="text-danger">R$ <?= $e((string) $totalComprasFormatado) ?></td>
				</tr>

				<tr align="center">
					<td style="background: #e6ffe8" colspan="2" scope="col">Total de Entradas / Ganhos</td>
					<td style="background: #ffe7e6" colspan="2" scope="col">Total de Saídas / Despesas</td>
				</tr>

				<tr align="center">
					<td colspan="2" class="text-success">R$ <?= $e((string) $totalEntradasFormatado) ?></td>
					<td colspan="2" class="text-danger">R$ <?= $e((string) $totalSaidasFormatado) ?></td>
				</tr>
			</tbody>
		</table>
	</div>

	<div style="padding: 12px;">
		<div align="center" style="margin-right: 20px">
			<img src="<?= $e((string) $saldoImgSrc) ?>" width="100px">
			<span class="<?= $e((string) $classeSaldo) ?>">R$ <?= $e((string) $saldoTotalFormatado) ?></span>
		</div>
	</div>

	<div class="footer" align="center">
		<span style="font-size:10px"><?= $e((string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo')) ?></span>
	</div>

</body>
</html>
