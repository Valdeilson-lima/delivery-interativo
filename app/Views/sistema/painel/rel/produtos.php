<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8" />
	<title>Relatório de Produtos</title>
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

	<div class="titulo_cab titulo_img"><u>Relatório de Produtos </u></div>
	<div class="data_img"><?= $e($dataHoje) ?></div>

	<img class="imagem" src="<?= $e($logoRelSrc) ?>">

	<br><br><br>
	<div class="cabecalho" style="border-bottom: solid 1px #0340a3"></div>

	<div class="mx-2">
		<?php if (!empty($produtos)): ?>
			<table class="borda" cellpadding="6">
				<thead>
					<tr align="center">
						<th scope="col">Nome</th>
						<th scope="col">Categoria</th>
						<th scope="col">Valor Compra</th>
						<th scope="col">Valor Venda</th>
						<th scope="col">Estoque</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($produtos as $p): ?>
						<tr align="center" class="<?= $e((string) $p['alerta_estoque']) ?>">
							<td align="left"><?= $e((string) $p['nome']) ?></td>
							<td><?= $e((string) $p['nome_categoria']) ?></td>
							<td>R$ <?= $e((string) $p['valor_compra_formatado']) ?></td>
							<td>R$ <?= $e((string) $p['valor_venda_formatado']) ?></td>
							<td><?= (int) $p['estoque'] ?></td>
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
			<span class="text-danger"><small><small><small><small>PRODUTOS ESTOQUE BAIXO</small> : <?= (int) $estoqueBaixo ?></small></small></small></span>
			<span><small><small><small><small>TOTAL DE PRODUTOS</small> : <?= (int) $totalProdutos ?></small></small></small></span>
		</div>
	</div>
	<div class="cabecalho" style="border-bottom: solid 1px #0340a3"></div>

	<div class="footer" align="center">
		<span style="font-size:10px"><?= $e((string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo')) ?></span>
	</div>

</body>
</html>
