<?php $partial('layouts/cabecalho'); ?>

<div class="main-container">

	<nav class="navbar bg-light fixed-top" style="box-shadow: 0px 3px 5px rgba(0, 0, 0, 0.20);">
		<div class="container-fluid">
			<div class="navbar-brand">
				<a href="<?= $e($url('')) ?>"><big><i class="bi bi-arrow-left"></i></big></a>
				<span style="margin-left: 15px; font-size:14px"><?= $e($categoriaTitulo) ?></span>
			</div>

			<?php $partial('partials/icone-carrinho'); ?>
		</div>
	</nav>

	<ol class="list-group" style="margin-top: 65px">

		<?php if (!empty($variacoesCat)): ?>
			<ul class="list-group form-check" style="padding-left:0;">
				<span style="font-size:14px; background:#7a0404; padding:4px 0; width:100%; color:#FFF; display:block;">
					<span style="margin-left:20px">Escolha o tamanho</span>
				</span>
				<?php foreach ($variacoesCat as $vc): ?>
					<?php
					$idVar = (int) ($vc['id'] ?? 0);
					$nomeVar = (string) ($vc['nome'] ?? '');
					$siglaVar = (string) ($vc['sigla'] ?? '');
					$descricaoVar = (string) ($vc['descricao'] ?? '');
					$saboresVar = (int) ($vc['sabores'] ?? 1);
					?>
					<li onclick="selecVar(<?= $js($siglaVar) ?>, <?= $js($idVar) ?>)" class="list-group-item d-flex justify-content-between align-items-center" style="cursor:pointer;">
						<small>(<?= $e($siglaVar) ?>) <?= $e($nomeVar) ?> / <?= $e($descricaoVar) ?> / <small>Até <?= $e((string) $saboresVar) ?> Sabores</small></small>
						<input onchange="selecionarVar(<?= $js($siglaVar) ?>, <?= $js($idVar) ?>)" class="form-check-input" type="radio" value="<?= $e($siglaVar) ?>" name="variacoes" id="variacoes_<?= $e($siglaVar) ?>">
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if (!empty($bordas)): ?>
			<ul class="list-group form-check" style="margin-bottom:15px; padding-left:0;">
				<span style="font-size:14px; background:#7a0404; padding:4px 0; width:100%; color:#FFF; display:block;">
					<span style="margin-left:20px">Escolha a borda</span>
				</span>
				<li onclick="selectBorda('0')" class="list-group-item d-flex justify-content-between align-items-center" style="cursor:pointer;">
					<small>Sem Borda + <span class="text-success">R$ 0,00</span></small>
					<input onchange="selecionarBorda('0')" class="form-check-input" type="radio" name="borda" id="borda_0" checked value="0">
				</li>
				<?php foreach ($bordas as $b): ?>
					<?php
					$idBor = (int) ($b['id'] ?? 0);
					$nomeBor = (string) ($b['nome'] ?? '');
					$valorBorF = (string) ($b['valor_formatado'] ?? '0,00');
					?>
					<li onclick="selectBorda(<?= $js((string) $idBor) ?>)" class="list-group-item d-flex justify-content-between align-items-center" style="cursor:pointer;">
						<small><?= $e($nomeBor) ?> + <span class="text-success">R$ <?= $e($valorBorF) ?></span></small>
						<input onchange="selecionarBorda(<?= $js((string) $idBor) ?>)" class="form-check-input" type="radio" name="borda" id="borda_<?= $e((string) $idBor) ?>" value="<?= $e((string) $idBor) ?>">
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<span style="font-size:14px; background:#7a0404; padding:4px 0; width:100%; color:#FFF; display:block;">
			<span style="margin-left:20px">Escolha <span id="quant_sabores"> os </span> sabores</span>
		</span>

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
			<li class="list-group-item d-flex justify-content-between align-items-start" style="position:relative;">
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
			<span style="font-size:14px; background:#7a0404; padding:4px 0; width:100%; color:#FFF; display:block; margin-top:10px;">
				<span style="margin-left:20px">Escolha os Adicionais</span>
			</span>
			<?php foreach ($adicionaisCat as $adc): ?>
				<?php
				$idAdc = (int) ($adc['id'] ?? 0);
				$nomeAdc = (string) ($adc['nome'] ?? '');
				$valorAdcF = (string) ($adc['valor_formatado'] ?? '0,00');
				?>
				<li class="list-group-item d-flex justify-content-between align-items-start">
					<div class="row" style="width:100%;">
						<div class="col-10">
							<div class="me-auto">
								<div class="titulo-item">
									<input class="form-check-input" type="checkbox" value="<?= $e((string) $idAdc) ?>" id="adicional_<?= $e((string) $idAdc) ?>" style="margin-top: 5px" onchange="func_adicional(<?= $js((string) $idAdc) ?>)">
									<small><span onclick="selectAdc(<?= $js((string) $idAdc) ?>)" style="width:100%; cursor:pointer;"><?= $e($nomeAdc) ?> / R$ <?= $e($valorAdcF) ?></span></small>
								</div>
							</div>
						</div>
					</div>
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

		<div class="d-grid gap-2 mt-4 mb-4">
			<a href="#" onclick="addCarrinho(); return false;" class="btn btn-primary botao-carrinho">Adicionar ao Carrinho</a>
		</div>

	</ol>
</div>

<script type="text/javascript">
	var urlBuscarVariacoes = <?= $js($url('loja/variacoes-cat/buscar')) ?>;
	var urlAddCarrinhoPizza = <?= $js($url('loja/carrinho/adicionar-pizza')) ?>;
	var urlAdicionais = <?= $js($url('loja/adicionais/alternar')) ?>;
	var urlCarrinho = <?= $js($url('carrinho')) ?>;

	function addCarrinho() {
		var variacao = $('#variacao_sel').val();
		var borda = $('#borda_sel').val();

		if (variacao == "") {
			alert("Selecione um Tamanho");
			return;
		}

		var ids = $('#ids').val();
		if (ids == "") {
			alert("Selecione pelo menos um sabor de pizza!");
			return;
		}

		var obs = $('#obs').val();
		var quantidade_sabores = parseInt($('#quantidade_sabores').val() || '0', 10);
		var id_prod = ids.split("-");

		if (quantidade_sabores > 0 && (id_prod.length - 1) > quantidade_sabores) {
			alert('Você pode escolher só até ' + quantidade_sabores + ' Sabores!');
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
					alert(mensagem);
				}
			}
		});
	}

	function selecionarVar(sigla, id) {
		$('#variacao_sel').val(id);

		$.ajax({
			url: urlBuscarVariacoes,
			method: 'POST',
			data: {id: id},
			dataType: "text",
			success: function (mensagem) {
				$('#quant_sabores').text(" até " + mensagem.trim());
				$('#quantidade_sabores').val(mensagem.trim());
			}
		});
	}

	function selecionarBorda(id) {
		var val = $('#borda_' + id).val();
		$('#borda_sel').val(val);
	}

	function selecionar(id) {
		var ids = $('#ids').val();
		if ($('#seletor-' + id).is(":checked")) {
			if (ids.indexOf(id + '-') === -1) {
				$('#ids').val(ids + id + '-');
			}
		} else {
			$('#ids').val(ids.replace(id + '-', ''));
		}
	}

	function func_adicional(id) {
		var val = $('#adicional_' + id).val();
		var acao = $('#adicional_' + id).is(":checked") ? 'Sim' : 'Não';
		adicionar(val, acao, 'Sim');
	}

	function adicionar(id, acao, cat) {
		$.ajax({
			url: urlAdicionais,
			method: 'POST',
			data: {id: id, acao: acao, cat: cat},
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

	function selectAdc(id) {
		var acao;
		if ($('#adicional_' + id).is(":checked")) {
			acao = 'Não';
			$('#adicional_' + id).prop('checked', false);
		} else {
			acao = 'Sim';
			$('#adicional_' + id).prop('checked', true);
		}
		adicionar(id, acao, 'Sim');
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
