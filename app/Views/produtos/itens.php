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


	<ol class="list-group " style="margin-top: 65px">
		<?php foreach ($produtos as $produto): ?>
			<?php
			$slug = (string) ($produto['url'] ?? '');
			$mostrar = (string) ($produto['mostrar'] ?? '');
			?>
			<a href="<?= $e($url('produto-' . rawurlencode($slug))) ?>" class="link-neutro <?= $e($mostrar) ?>">
				<li class="list-group-item d-flex justify-content-between align-items-start ">
					<div class="me-auto">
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
