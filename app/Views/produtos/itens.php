<?php $partial('layouts/cabecalho'); ?>

<div class="main-container">

	<nav class="navbar bg-light fixed-top" style="box-shadow: 0px 3px 5px rgba(0, 0, 0, 0.20);">
		<div class="container-fluid">
			<div class="navbar-brand">
				<a href="<?= $e($url('')) ?>"><big><i class="bi bi-arrow-left"></i></big></a>
				<span style="margin-left: 15px"><?= $e($categoriaTitulo) ?></span>
			</div>

			<?php $partial('partials/icone-carrinho'); ?>

		</div>
	</nav>


	<?php
	$maisSabores = ((string) ($categoria['mais_sabores'] ?? 'Não')) === 'Sim';
	$urlCat = (string) ($categoria['url'] ?? '');
	$modoDois = !empty($modoDoisSabores);
	$saboresAtual = (int) ($sabores ?? 0);
	?>

	<?php if ($maisSabores): ?>
		<div class="sabores row" style="margin-top: 65px; margin-bottom: 10px">
			<div class="col-6">
				<?php if ($modoDois): ?>
					<a href="<?= $e($url('categoria-' . rawurlencode($urlCat))) ?>" class="link-neutro">
						<div class="sabores-itens">
							<img src="<?= $e($asset('img/1sabor.png')) ?>" width="35px"><br>
							1 Sabor
						</div>
					</a>
				<?php else: ?>
					<div class="sabores-itens" style="background-color: #e6f8ff">
						<img src="<?= $e($asset('img/1sabor.png')) ?>" width="35px"><br>
						1 Sabor
					</div>
				<?php endif; ?>
			</div>
			<div class="col-6">
				<?php if ($modoDois): ?>
					<div class="sabores-itens" style="background-color: #e6f8ff">
						<img src="<?= $e($asset('img/2sabor.png')) ?>" width="35px"><br>
						2 Sabores
					</div>
				<?php else: ?>
					<a href="<?= $e($url('2sabores-' . rawurlencode($urlCat))) ?>" class="link-neutro">
						<div class="sabores-itens">
							<img src="<?= $e($asset('img/2sabor.png')) ?>" width="35px"><br>
							2 Sabores
						</div>
					</a>
				<?php endif; ?>
			</div>
		</div>
		<ol class="list-group ">
	<?php else: ?>
		<ol class="list-group " style="margin-top: 65px">
	<?php endif; ?>
		<?php foreach ($produtos as $produto): ?>
			<?php
			$slug = (string) ($produto['url'] ?? '');
			$esgotado = ((string) ($produto['mostrar'] ?? '')) === 'ocultar';
			$querySabor = $modoDois && $saboresAtual > 0 ? '?sabores=' . $saboresAtual : '';
			$hrefProduto = $esgotado ? '#' : $url('produto-' . rawurlencode($slug) . $querySabor);
			$classeSeloEsgotado = $esgotado ? '' : 'ocultar';
			?>
			<a href="<?= $e($hrefProduto) ?>" class="link-neutro">
				<li class="list-group-item d-flex justify-content-between align-items-start ">
					<div class="me-auto">
						<img class="<?= $e($classeSeloEsgotado) ?>" src="<?= $e($asset('img/esgotado.png')) ?>" width="65px" height="65px" style="position:absolute; right:0; top:0px" alt="Esgotado">
						<div class="fw-bold titulo-item"><?= $e((string) ($produto['nome'] ?? '')) ?></div>
						<span class="valor-item"><?= $e((string) ($produto['resumo_valores'] ?? '')) ?></span>
					</div>
				</li>
			</a>
		<?php endforeach; ?>
	</ol>


</div>

</body>
</html>
