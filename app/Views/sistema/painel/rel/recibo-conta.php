<?php
$nomeSistema = (string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo');
$cnpjSistema = trim((string) ($configSistema['cnpj_sistema'] ?? $configSistema['cnpj'] ?? ''));
$enderecoSistema = (string) ($configSistema['endereco_sistema'] ?? '');
$telefoneSistema = (string) ($configSistema['telefone_sistema'] ?? '');
$tipoRel = (string) ($configSistema['tipo_rel'] ?? 'PDF');
$nomePessoa = (string) ($conta['nome_pessoa'] ?? '');
$descricao = (string) ($conta['descricao'] ?? '');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<title>Recibo de Pagamento</title>
	<style>
		@page {
			margin: 0px;
		}
		body {
			padding: 10px;
			font-family: Arial, Helvetica, sans-serif;
		}
		* {
			box-sizing: border-box;
		}
		.receipt-main {
			width: 95%;
			padding: 15px;
			font-size: 12px;
			border: 1px solid #000;
			position: relative;
		}
		.receipt-title {
			text-align: center;
			text-transform: uppercase;
			font-size: 20px;
			font-weight: 600;
			margin: 0;
		}
		.receipt-label {
			font-weight: 600;
		}
		.text-large {
			font-size: 16px;
		}
		.receipt-section {
			margin-top: 10px;
		}
		.direita {
			position: absolute;
			right: 30px;
		}
		.imagem {
			width: 70px;
			position: absolute;
			left: 15px;
			top: 20px;
		}
	</style>
</head>
<body>
<div class="receipt-main">
	<?php if ($tipoRel !== '' && !empty($logoRelSrc)): ?>
		<img class="imagem" src="<?= $e((string) $logoRelSrc) ?>" alt="Logo">
	<?php endif; ?>

	<p class="receipt-title">Recibo de Pagamento</p>
	<br>

	<div class="receipt-section">
		<span class="receipt-label text-large">Número:</span>
		<span class="text-large"><?= $e((string) $numeroRecibo) ?></span>
		<span class="text-large receipt-label direita">VALOR R$ <?= $e((string) $valorFormatado) ?></span>
	</div>

	<br>

	<div class="receipt-section">
		<span><big>
			Pagamos ao <b><?= $e($nomePessoa) ?></b> a quantia de R$ <b><?= $e((string) $valorFormatado) ?></b> reais na data <b><?= $e((string) $dataPgtoFormatada) ?></b> correspondente a(ao) <?= $e($descricao) ?>.
		</big></span>
	</div>

	<br><br>
	<div align="center">
		<br><br>
		______________________________________________________________________<br>
		(<b>ASSINATURA</b>)
	</div>
	<br>

	<div align="center">
		<?= $e(mb_strtoupper($nomeSistema, 'UTF-8')) ?><?php if ($cnpjSistema !== ''): ?> CNPJ <?= $e($cnpjSistema) ?><?php endif; ?><br>
		<small><?= $e($enderecoSistema) ?> - <?= $e($telefoneSistema) ?></small>
	</div>
</div>
</body>
</html>
