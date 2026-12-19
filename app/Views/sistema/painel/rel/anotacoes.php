<?php
$nomeSistema = (string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<title>Anotação — <?= $e((string) ($anotacao['titulo'] ?? '')) ?></title>
	<style>
		body { font-family: Arial, sans-serif; font-size: 12px; color: #222; margin: 22px; }
		.header { border-bottom: 2px solid #333; padding-bottom: 8px; margin-bottom: 16px; }
		.conteudo { line-height: 1.6; white-space: pre-wrap; }
	</style>
</head>
<body>
	<div class="header">
		<h2 style="margin:0;"><?= $e($nomeSistema) ?></h2>
		<small>Criada em <?= $e($dataCriacaoBr ?? '') ?> por <?= $e((string) ($anotacao['nome_usuario'] ?? '')) ?> | <?= $e($dataHoje ?? '') ?></small>
	</div>
	<h2><?= $e((string) ($anotacao['titulo'] ?? '')) ?></h2>
	<div class="conteudo"><?= nl2br($e(strip_tags((string) ($anotacao['msg'] ?? '')))) ?></div>
</body>
</html>
