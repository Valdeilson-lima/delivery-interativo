<?php $partial('layouts/cabecalho'); ?>

<div class="main-container">

	<nav class="navbar bg-light fixed-top" style="box-shadow: 0px 3px 5px rgba(0, 0, 0, 0.20);">
		<div class="container-fluid">
			<div class="navbar-brand">
				<a href="<?= $e($url('')) ?>"><big><i class="bi bi-arrow-left"></i></big></a>
				<span style="margin-left: 15px"><?= $e($categoriaTitulo) ?></span>
				<?php if (!empty($nomeMesaSessao)): ?>
					<span class="badge bg-danger ms-1" style="font-size:11px;"><?= $e((string) $nomeMesaSessao) ?></span>
				<?php endif; ?>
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
			$fotoProd = (string) ($produto['foto'] ?? 'sem-foto.jpg');
			$descricaoProd = (string) ($produto['descricao'] ?? '');
			$esgotado = ((string) ($produto['mostrar'] ?? '')) === 'ocultar';
			$temVariacoes = !isset($produto['tem_variacoes']) || !empty($produto['tem_variacoes']);
			$temGrades = !empty($produto['tem_grades']);
			$temAdcOuIng = !empty($produto['tem_adicionais']) || !empty($produto['tem_ingredientes']) || !empty($produto['tem_guarnicoes']);
			$querySabor = $modoDois && $saboresAtual > 0 ? '?sabores=' . $saboresAtual : '';
			if ($esgotado) {
				$hrefProduto = '#';
			} elseif ($temGrades) {
				$hrefProduto = $url('adicionais-' . rawurlencode($slug));
			} elseif (!$temVariacoes) {
				$prefixo = $temAdcOuIng ? 'adicionais-' : 'observacoes-';
				$hrefProduto = $url($prefixo . rawurlencode($slug) . $querySabor);
			} else {
				$hrefProduto = $url('produto-' . rawurlencode($slug) . $querySabor);
			}
			$classeSeloEsgotado = $esgotado ? '' : 'ocultar';
			$ehPromocao = ((string) ($produto['promocao'] ?? 'Não')) === 'Sim';
			?>
			<a href="<?= $e($hrefProduto) ?>" class="link-neutro">
				<li class="list-group-item d-flex justify-content-between align-items-start ">
					<img class="<?= $e($classeSeloEsgotado) ?>" src="<?= $e($asset('img/esgotado.png')) ?>" width="65px" height="65px" style="position:absolute; right:0; top:0px" alt="Esgotado">
					<?php if (!$esgotado && $ehPromocao): ?>
						<img src="<?= $e($asset('img/promocao2.png')) ?>" width="65px" height="65px" style="position:absolute; right:0; top:0px; opacity:80%" alt="Promoção">
					<?php endif; ?>
					<div class="row" style="width:100%">
						<div class="col-10">
							<div class="me-auto">
								<div class="fw-bold titulo-item"><?= $e((string) ($produto['nome'] ?? '')) ?></div>
								<?php if ($descricaoProd !== ''): ?>
									<div class="subtitulo-item-menor"><?= $e($descricaoProd) ?></div>
								<?php endif; ?>
								<?php if (!empty($produto['em_promocao']) && empty($produto['tem_variacoes'])): ?>
									<span class="valor-item-maior">
										<span class="text-success fw-bold">R$ <?= $e((string) ($produto['val_promocional_formatado'] ?? '0,00')) ?></span>
										<del class="text-danger ms-1" style="font-size:12px;">R$ <?= $e((string) ($produto['valor_venda_formatado'] ?? '0,00')) ?></del>
										<?php if ((int) ($produto['desconto_percentual'] ?? 0) > 0): ?>
											<span class="badge bg-danger ms-1" style="font-size:10px;">-<?= (int) $produto['desconto_percentual'] ?>%</span>
										<?php endif; ?>
									</span>
								<?php else: ?>
									<span class="valor-item-maior"><?= $e((string) ($produto['resumo_valores'] ?? '')) ?></span>
								<?php endif; ?>
							</div>
						</div>
						<div class="col-2" style="margin-top: 10px;" align="right">
							<img src="<?= $e($asset('painel/images/produtos/' . $fotoProd)) ?>" width="60px" height="60px" alt="">
						</div>
					</div>
				</li>
			</a>
		<?php endforeach; ?>
	</ol>


</div>

</body>
</html>
