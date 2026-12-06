<?php $partial('layouts/cabecalho'); ?>
<?php
$produtoUrl = (string) ($produto['url'] ?? '');
$produtoNome = (string) ($produto['nome'] ?? '');
$produtoDescricao = (string) ($produto['descricao'] ?? '');
$produtoFoto = (string) ($produto['foto'] ?? 'sem-foto.jpg');
$produtoValorF = (string) ($produto['valor_venda_formatado'] ?? '0,00');
$saboresAtual = (int) ($sabores ?? 0);
$textoSaborAtual = (string) ($textoSabor ?? '');
$querySabor = $saboresAtual > 0 ? '?sabores=' . $saboresAtual : '';
$voltarRota = $urlCategoria !== ''
	? ($saboresAtual === 2 ? '2sabores-' . rawurlencode($urlCategoria) . '?sabores=2' : 'categoria-' . rawurlencode($urlCategoria))
	: '';
$prefixoDestino = !empty($temAdicionaisOuIngredientes) ? 'adicionais-' : 'observacoes-';
?>

<div class="main-container">

	<nav class="navbar bg-light fixed-top" style="box-shadow: 0px 3px 5px rgba(0, 0, 0, 0.20);">
		<div class="container-fluid">
			<div class="navbar-brand">
				<a href="<?= $e($url($voltarRota)) ?>"><big><i class="bi bi-arrow-left"></i></big></a>
				<span style="margin-left: 15px"><?= $e($produtoTitulo) ?><small><small><?= $e($textoSaborAtual) ?></small></small></span>
			</div>

			<?php $partial('partials/icone-carrinho'); ?>

		</div>
	</nav>


	<ol class="list-group " style="margin-top: 65px">
		<?php if (!empty($variacoes)): ?>
			<?php foreach ($variacoes as $variacao): ?>
				<?php
				$nomeVar = (string) ($variacao['nome'] ?? '');
				$descricaoVar = (string) ($variacao['descricao'] ?? '');
				$valorVarF = (string) ($variacao['valor_formatado'] ?? '0,00');
				$destinoRota = $prefixoDestino . rawurlencode($produtoUrl) . '_' . rawurlencode($nomeVar) . $querySabor;
				?>
				<a href="<?= $e($url($destinoRota)) ?>" class="link-neutro">
					<li class="list-group-item d-flex justify-content-between align-items-start">
						<div class="me-auto">
							<div class="fw-bold titulo-item">
								<?= $e($nomeVar) ?>
								<?php if ($descricaoVar !== ''): ?>
									<span class="subtitulo-item">(<?= $e($descricaoVar) ?>)</span>
								<?php endif; ?>
							</div>
							<span class="valor-item">R$ <?= $e($valorVarF) ?></span>
						</div>
					</li>
				</a>
			<?php endforeach; ?>
		<?php else: ?>
			<a href="<?= $e($url($prefixoDestino . rawurlencode($produtoUrl) . $querySabor)) ?>" class="link-neutro">
				<li class="list-group-item">
					<i class="bi bi-circle"></i>
					<?= $e($produtoNome) ?> <span class="valor-item">(R$ <?= $e($produtoValorF) ?>)</span>
					<big><big><i class="bi bi-check direita text-success"></i></big></big>
				</li>
			</a>
		<?php endif; ?>
	</ol>

	<hr>
	<div class="conteudo-descricao-item">
		<div class="titulo-descricao-item"><b>Descrição <?= $e($produtoNome) ?></b></div>
		<p class="descricao-item"><?= $e($produtoDescricao) ?></p>
	</div>
	<div>
		<img class="imagem-produto" src="<?= $e($asset('painel/images/produtos/' . $produtoFoto)) ?>">
	</div>

</div>

</body>
</html>
