<?php $partial('layouts/cabecalho'); ?>

<div class="main-container di-has-sticky-bar">

	<nav class="navbar bg-light fixed-top" style="box-shadow: 0px 3px 5px rgba(0, 0, 0, 0.20);">
		<div class="container-fluid">
			<div class="navbar-brand">
				<a href="<?= $e($url('')) ?>"><big><i class="bi bi-arrow-left"></i></big></a>
				<span style="margin-left: 15px; font-size:14px"><?= $e($categoriaTitulo) ?></span>
				<?php if (!empty($nomeMesaSessao)): ?>
					<span class="badge bg-danger ms-1" style="font-size:11px;"><?= $e((string) $nomeMesaSessao) ?></span>
				<?php endif; ?>
			</div>

			<?php $partial('partials/icone-carrinho'); ?>
		</div>
	</nav>

	<ol class="list-group" style="margin-top: 65px">

		<?php if (!empty($variacoesCat)): ?>
			<div class="di-section-bar">
				<span>Escolha o tamanho</span>
				<span class="di-section-badge">Obrigatório</span>
			</div>
			<ul class="list-group form-check" id="lista-variacoes-cat" style="padding-left:0;">
				<?php foreach ($variacoesCat as $vc): ?>
					<?php
					$idVar = (int) ($vc['id'] ?? 0);
					$nomeVar = (string) ($vc['nome'] ?? '');
					$siglaVar = (string) ($vc['sigla'] ?? '');
					$descricaoVar = (string) ($vc['descricao'] ?? '');
					$saboresVar = (int) ($vc['sabores'] ?? 1);
					?>
					<li id="li_var_<?= $e($siglaVar) ?>" onclick="selecVar(<?= $js($siglaVar) ?>, <?= $js($idVar) ?>)" class="list-group-item d-flex justify-content-between align-items-center" style="cursor:pointer;">
						<small><b>(<?= $e($siglaVar) ?>) <?= $e($nomeVar) ?></b> · <?= $e($descricaoVar) ?> · <span class="text-muted">Até <?= $e((string) $saboresVar) ?> Sabores</span></small>
						<input onchange="selecionarVar(<?= $js($siglaVar) ?>, <?= $js($idVar) ?>)" class="form-check-input" type="radio" value="<?= $e($siglaVar) ?>" name="variacoes" id="variacoes_<?= $e($siglaVar) ?>">
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if (!empty($bordas)): ?>
			<div class="di-section-bar">
				<span>Escolha a borda</span>
				<span class="di-section-badge">Opcional</span>
			</div>
			<ul class="list-group form-check" id="lista-bordas" style="margin-bottom:15px; padding-left:0;">
				<li id="li_borda_0" onclick="selectBorda('0')" class="list-group-item d-flex justify-content-between align-items-center di-selected" style="cursor:pointer;">
					<small>Sem Borda <span class="text-success fw-semibold">+ R$ 0,00</span></small>
					<input onchange="selecionarBorda('0')" class="form-check-input" type="radio" name="borda" id="borda_0" checked value="0">
				</li>
				<?php foreach ($bordas as $b): ?>
					<?php
					$idBor = (int) ($b['id'] ?? 0);
					$nomeBor = (string) ($b['nome'] ?? '');
					$valorBorF = (string) ($b['valor_formatado'] ?? '0,00');
					?>
					<li id="li_borda_<?= $e((string) $idBor) ?>" onclick="selectBorda(<?= $js((string) $idBor) ?>)" class="list-group-item d-flex justify-content-between align-items-center" style="cursor:pointer;">
						<small><?= $e($nomeBor) ?> <span class="text-success fw-semibold">+ R$ <?= $e($valorBorF) ?></span></small>
						<input onchange="selecionarBorda(<?= $js((string) $idBor) ?>)" class="form-check-input" type="radio" name="borda" id="borda_<?= $e((string) $idBor) ?>" value="<?= $e((string) $idBor) ?>">
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<div class="di-section-bar">
			<span>Escolha <span id="quant_sabores">os</span> sabores</span>
			<span class="di-section-badge" id="badge_sabores">0 selecionados</span>
		</div>

		<?php foreach ($produtos as $produto): ?>
			<?php
			$idProduto = (int) ($produto['id'] ?? 0);
			$esgotado = !empty($produto['esgotado']);
			$mostrarEsgotado = $esgotado ? '' : 'ocultar';
			$promocao = (string) ($produto['promocao'] ?? 'Não');
			$mostrarPromo = (!$esgotado && $promocao === 'Sim') ? '' : 'ocultar';
			$fotoProduto = (string) ($produto['foto'] ?? 'sem-foto.jpg');
			$variacoesProduto = is_array($produto['variacoes'] ?? null) ? $produto['variacoes'] : [];
			?>
			<li id="li_pizza_<?= $e((string) $idProduto) ?>" class="list-group-item d-flex justify-content-between align-items-start" style="position:relative;">
				<?php if ($esgotado): ?>
					<img class="<?= $e($mostrarEsgotado) ?>" src="<?= $e($asset('img/esgotado.png')) ?>" width="65px" height="65px" style="position:absolute; right:0; top:0px">
				<?php else: ?>
					<img onclick="selectPizzas(<?= $js((string) $idProduto) ?>)" class="<?= $e($mostrarPromo) ?>" src="<?= $e($asset('img/promocao2.png')) ?>" width="65px" height="65px" style="position:absolute; right:0; top:0px; opacity:0.8">
				<?php endif; ?>

				<div class="row" style="width:100%">
					<div class="col-10">
						<div class="me-auto">
							<div class="fw-bold titulo-item">
								<?php if (!$esgotado): ?>
									<input class="form-check-input" type="checkbox" value="<?= $e((string) $idProduto) ?>" id="seletor-<?= $e((string) $idProduto) ?>" onchange="selecionar(<?= $js((string) $idProduto) ?>)" style="margin-top: 5px">
								<?php endif; ?>
								<small <?= $esgotado ? '' : 'onclick="selectPizzas(' . $e($js((string) $idProduto)) . ')" style="cursor:pointer;"' ?>> <?= $e((string) ($produto['nome'] ?? '')) ?></small>
							</div>

							<div <?= $esgotado ? '' : 'onclick="selectPizzas(' . $e($js((string) $idProduto)) . ')" style="cursor:pointer;"' ?> class="subtitulo-item-menor" style="color:#450703"><?= $e((string) ($produto['descricao'] ?? '')) ?></div>

							<span <?= $esgotado ? '' : 'onclick="selectPizzas(' . $e($js((string) $idProduto)) . ')" style="cursor:pointer;"' ?> class="valor-item-maior">
								<?php if (!empty($variacoesProduto)): ?>
									<?php foreach ($variacoesProduto as $idx => $vp): ?>
										<span style="font-size:10px">(<?= $e((string) ($vp['sigla'] ?? '')) ?>) R$ <?= $e((string) ($vp['valor_formatado'] ?? '0,00')) ?><?= $idx < count($variacoesProduto) - 1 ? ' / ' : '' ?></span>
									<?php endforeach; ?>
								<?php else: ?>
									R$ <?= $e((string) ($produto['valor_formatado'] ?? '0,00')) ?>
								<?php endif; ?>
							</span>
						</div>
					</div>

					<div class="col-2" style="margin-top: 10px;" align="right">
						<img <?= $esgotado ? '' : 'onclick="selectPizzas(' . $e($js((string) $idProduto)) . ')" style="cursor:pointer;"' ?> src="<?= $e($asset('painel/images/produtos/' . $fotoProduto)) ?>" width="60px" height="60px">
					</div>
				</div>
			</li>
		<?php endforeach; ?>

		<?php if (!empty($adicionaisCat)): ?>
			<div class="di-section-bar">
				<span>Escolha os Adicionais</span>
				<span class="di-section-badge">Opcional</span>
			</div>
			<?php foreach ($adicionaisCat as $adc): ?>
				<?php
				$idAdc = (int) ($adc['id'] ?? 0);
				$nomeAdc = (string) ($adc['nome'] ?? '');
				$valorAdcF = (string) ($adc['valor_formatado'] ?? '0,00');
				?>
				<li id="li_adc_<?= $e((string) $idAdc) ?>" class="list-group-item d-flex justify-content-between align-items-center">
					<span style="font-size: 13px;"><?= $e($nomeAdc) ?> <span class="text-success fw-semibold">(R$ <?= $e($valorAdcF) ?>)</span></span>
					<span class="d-flex align-items-center gap-1" style="font-size:16px;">
						<button type="button" onclick="dimAdc(<?= $js($idAdc) ?>)" style="background:transparent; border:none; padding:2px 4px;"><i class="bi bi-dash-circle-fill text-danger"></i></button>
						<b><input id="quantidade_item_<?= $e((string) $idAdc) ?>" value="0" readonly style="background:transparent; border:none; width:26px; text-align:center; font-weight:700;"></b>
						<button type="button" onclick="aumAdc(<?= $js($idAdc) ?>)" style="background:transparent; border:none; padding:2px 4px;"><i class="bi bi-plus-circle-fill text-success"></i></button>
					</span>
				</li>
			<?php endforeach; ?>
		<?php endif; ?>

		<div class="destaque-qtd">
			<b>OBSERVAÇÕES</b>
			<div class="form-group mt-3">
				<textarea maxlength="255" class="form-control" name="obs" id="obs"></textarea>
			</div>
		</div>

		<input type="hidden" id="variacao_sel">
		<input type="hidden" id="borda_sel" value="0">
		<input type="hidden" id="ids">
		<input type="hidden" id="quantidade_sabores">

	</ol>
</div>

<div class="di-sticky-bar">
	<div class="di-sticky-bar-inner">
		<div class="di-sticky-summary">
			<span class="di-sticky-label">Seleção atual</span>
			<span class="di-sticky-value" id="sticky_pizza_resumo" style="font-size:15px;">Escolha o tamanho</span>
		</div>
		<a href="#" onclick="addCarrinho(); return false;" class="btn btn-primary botao-carrinho">Adicionar ao Carrinho</a>
	</div>
</div>

<script type="text/javascript">
	var urlBuscarVariacoes = <?= $js($url('loja/variacoes-cat/buscar')) ?>;
	var urlAddCarrinhoPizza = <?= $js($url('loja/carrinho/adicionar-pizza')) ?>;
	var urlAdicionais = <?= $js($url('loja/adicionais/alternar')) ?>;
	var urlCarrinho = <?= $js($url('carrinho')) ?>;

	function atualizarResumoSabores() {
		var ids = $('#ids').val();
		var qtdSel = ids ? (ids.split('-').length - 1) : 0;
		var maxSab = parseInt($('#quantidade_sabores').val() || '0', 10);
		var txtBadge = maxSab > 0 ? (qtdSel + ' / ' + maxSab + ' sabores') : (qtdSel + ' selecionados');
		$('#badge_sabores').text(txtBadge);
		$('#sticky_pizza_resumo').text(maxSab > 0 ? txtBadge : 'Escolha o tamanho');
	}

	function addCarrinho() {
		var variacao = $('#variacao_sel').val();
		var borda = $('#borda_sel').val();

		if (variacao == "") {
			showToast("Selecione um tamanho antes de continuar.");
			return;
		}

		var ids = $('#ids').val();
		if (ids == "") {
			showToast("Selecione pelo menos um sabor!");
			return;
		}

		var obs = $('#obs').val();
		var quantidade_sabores = parseInt($('#quantidade_sabores').val() || '0', 10);
		var id_prod = ids.split("-");

		if (quantidade_sabores > 0 && (id_prod.length - 1) > quantidade_sabores) {
			showToast('Você pode escolher até ' + quantidade_sabores + ' sabores para este tamanho!');
			return;
		}

		$.ajax({
			url: urlAddCarrinhoPizza,
			method: 'POST',
			data: {variacao: variacao, ids: ids, obs: obs, borda: borda},
			dataType: "text",
			success: function (mensagem) {
				if (mensagem.trim() == "Inserido com Sucesso") {
					window.location = urlCarrinho;
				} else {
					showToast(mensagem);
				}
			}
		});
	}

	function selecionarVar(sigla, id) {
		$('#variacao_sel').val(id);
		$('#lista-variacoes-cat li').removeClass('di-selected');
		$('#li_var_' + sigla).addClass('di-selected');

		$.ajax({
			url: urlBuscarVariacoes,
			method: 'POST',
			data: {id: id},
			dataType: "text",
			success: function (mensagem) {
				$('#quant_sabores').text("até " + mensagem.trim());
				$('#quantidade_sabores').val(mensagem.trim());
				atualizarResumoSabores();
			}
		});
	}

	function selecionarBorda(id) {
		var val = $('#borda_' + id).val();
		$('#borda_sel').val(val);
		$('#lista-bordas li').removeClass('di-selected');
		$('#li_borda_' + id).addClass('di-selected');
	}

	function selecionar(id) {
		var ids = $('#ids').val();
		if ($('#seletor-' + id).is(":checked")) {
			if (ids.indexOf(id + '-') === -1) {
				$('#ids').val(ids + id + '-');
			}
			$('#li_pizza_' + id).addClass('di-selected');
		} else {
			$('#ids').val(ids.replace(id + '-', ''));
			$('#li_pizza_' + id).removeClass('di-selected');
		}
		atualizarResumoSabores();
	}

	function aumAdc(id) {
		var quant = parseInt($('#quantidade_item_' + id).val() || '0', 10);
		var quantidade = quant + 1;
		$('#quantidade_item_' + id).val(quantidade);
		$('#li_adc_' + id).addClass('di-selected');
		salvarAdicionalQtd(id, quantidade);
	}

	function dimAdc(id) {
		var quant = parseInt($('#quantidade_item_' + id).val() || '0', 10);
		var quantidade = Math.max(0, quant - 1);
		$('#quantidade_item_' + id).val(quantidade);
		$('#li_adc_' + id).toggleClass('di-selected', quantidade > 0);
		salvarAdicionalQtd(id, quantidade);
	}

	function salvarAdicionalQtd(id, quantidade) {
		$.ajax({
			url: urlAdicionais,
			method: 'POST',
			data: {id: id, quantidade: quantidade, cat: 'Sim'},
			dataType: "text"
		});
	}

	function selecVar(sigla, id) {
		$('#variacoes_' + sigla).prop('checked', true);
		selecionarVar(sigla, id);
	}

	function selectBorda(id) {
		$('#borda_' + id).prop('checked', true);
		selecionarBorda(id);
	}

	function selectPizzas(id) {
		if ($('#seletor-' + id).is(":checked")) {
			$('#seletor-' + id).prop('checked', false);
		} else {
			$('#seletor-' + id).prop('checked', true);
		}
		selecionar(id);
	}
</script>

</body>
</html>
