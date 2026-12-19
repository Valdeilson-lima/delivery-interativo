<?php $partial('layouts/cabecalho'); ?>

<?php
$idProd = (int) ($produto['id'] ?? 0);
$nomeProd = (string) ($produto['nome'] ?? '');
$urlCat = (string) ($urlCategoria ?? '');
$temVarStr = !empty($temVariacaoGrade) ? 'Sim' : 'Não';
?>

<div class="main-container di-has-sticky-bar">

	<nav class="navbar bg-light fixed-top" style="box-shadow: 0px 3px 5px rgba(0, 0, 0, 0.20);">
		<div class="container-fluid">
			<div class="navbar-brand">
				<a href="<?= $e($url($urlCat !== '' ? 'categoria-' . rawurlencode($urlCat) : '')) ?>"><big><i class="bi bi-arrow-left"></i></big></a>
				<span style="margin-left: 15px; font-size:14px"><?= $e($nomeProd) ?></span>
				<?php if (!empty($nomeMesaSessao)): ?>
					<span class="badge bg-danger ms-1" style="font-size:11px;"><?= $e((string) $nomeMesaSessao) ?></span>
				<?php endif; ?>
			</div>

			<?php $partial('partials/icone-carrinho'); ?>
		</div>
	</nav>

	<div style="margin-top: 70px;">
		<?php foreach ($grades as $g): ?>
			<?php
			$idGrade = (int) ($g['id'] ?? 0);
			$tipoItem = (string) ($g['tipo_item'] ?? '');
			$valorItem = (string) ($g['valor_item'] ?? '');
			$textoGrade = (string) ($g['texto'] ?? '');
			$limiteGrade = (int) ($g['limite'] ?? 0);
			$itensGrade = is_array($g['itens'] ?? null) ? $g['itens'] : [];
			?>
			<div class="titulo-itens">
				<input type="hidden" id="qt_<?= $idGrade ?>" value="0">
				<span><?= $e($textoGrade) ?></span>
				<?php if ($limiteGrade > 0): ?>
					<span class="di-section-badge" id="badge_grade_<?= $idGrade ?>">0 / <?= $limiteGrade ?></span>
				<?php elseif ($tipoItem === 'Variação' || $tipoItem === 'Único'): ?>
					<span class="di-section-badge">Escolha 1</span>
				<?php endif; ?>
			</div>

			<ol class="list-group" id="lista_grade_<?= $idGrade ?>">
				<?php foreach ($itensGrade as $it): ?>
					<?php
					$idItem = (int) ($it['id'] ?? 0);
					$textoItem = (string) ($it['texto'] ?? '');
					$valorItemGrade = (float) ($it['valor'] ?? 0);
					$valorItemGradeF = (string) ($it['valor_formatado'] ?? '0,00');
					$limiteItem = (int) ($it['limite'] ?? 0);
					$ocultarValor = $valorItemGrade > 0 ? '' : 'ocultar';
					?>
					<li id="li_grade_item_<?= $idItem ?>" class="list-group-item">
						<?= $e($textoItem) ?>
						<span class="valor-item <?= $e($ocultarValor) ?>">(R$ <?= $e($valorItemGradeF) ?>)</span>
						<?php if ($limiteItem > 0): ?>
							<span style="font-size:12px; color:red">(até <?= $limiteItem ?> itens!)</span>
						<?php endif; ?>

						<?php if ($tipoItem === '1 de Cada'): ?>
							<span class="form-switch direita">
								<input class="form-check-input" type="checkbox" id="grade_item_<?= $idItem ?>" onchange="itens(<?= $js((string) $idItem) ?>, <?= $js((string) $idGrade) ?>, <?= $js((string) $valorItemGrade) ?>, <?= $js($tipoItem) ?>, '1', <?= $js($valorItem) ?>, <?= $js((string) $limiteGrade) ?>)">
							</span>
						<?php elseif ($tipoItem === 'Múltiplo'): ?>
							<span class="direita">
								<span><button type="button" onclick="dim(<?= $js((string) $idGrade) ?>, <?= $js((string) $idItem) ?>, <?= $js((string) $valorItemGrade) ?>, <?= $js($tipoItem) ?>, <?= $js($valorItem) ?>, <?= $js((string) $limiteItem) ?>, <?= $js((string) $limiteGrade) ?>)" style="background:transparent; border:none"><i class="bi bi-dash-circle-fill text-danger"></i></button></span>
								<span><b><input id="quantidade_item_<?= $idItem ?>" value="0" readonly style="background: transparent; border:none; width:24px; text-align: center"></b></span>
								<span><button type="button" onclick="aum(<?= $js((string) $idGrade) ?>, <?= $js((string) $idItem) ?>, <?= $js((string) $valorItemGrade) ?>, <?= $js($tipoItem) ?>, <?= $js($valorItem) ?>, <?= $js((string) $limiteItem) ?>, <?= $js((string) $limiteGrade) ?>)" style="background:transparent; border:none"><i class="bi bi-plus-circle-fill text-success"></i></button></span>
							</span>
						<?php elseif ($tipoItem === 'Único' || $tipoItem === 'Variação'): ?>
							<span class="direita">
								<input class="form-check-input" type="radio" value="Sim" name="grade_radio_<?= $idGrade ?>" id="grade_radio_<?= $idGrade ?>_<?= $idItem ?>" onchange="itens(<?= $js((string) $idItem) ?>, <?= $js((string) $idGrade) ?>, <?= $js((string) $valorItemGrade) ?>, <?= $js($tipoItem) ?>, '1', <?= $js($valorItem) ?>, '0')">
							</span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php endforeach; ?>
	</div>

	<input type="hidden" id="valor_total_produto" value="<?= $e((string) $valorProduto) ?>">
	<input type="hidden" id="valor_total_input" value="<?= $e((string) $valorProduto) ?>">

	<div class="destaque-qtd">
		<b>QUANTIDADE</b>
		<span class="direita">
			<big>
				<span><button type="button" style="background:transparent; border:none" onclick="diminuirQuant()"><i class="bi bi-dash-circle-fill text-danger"></i></button></span>
				<span><b><span id="quant">1</span></b></span>
				<span><button type="button" style="background:transparent; border:none" onclick="aumentarQuant()"><i class="bi bi-plus-circle-fill text-success"></i></button></span>
			</big>
		</span>
	</div>

	<input type="hidden" id="quantidade" value="1">

	<div class="destaque-qtd">
		<b>OBSERVAÇÕES</b>
		<div class="form-group mt-3">
			<textarea maxlength="255" class="form-control" name="obs" id="obs" placeholder="Alguma observação especial?"></textarea>
		</div>
	</div>
</div>

<div class="di-sticky-bar">
	<div class="di-sticky-bar-inner">
		<div class="di-sticky-summary">
			<span class="di-sticky-label">Total do item</span>
			<span class="di-sticky-value">R$ <span id="valor_item_quantF"><?= $e($valorProdutoFormatado) ?></span></span>
		</div>
		<button type="button" onclick="addCarrinho()" class="btn btn-primary botao-carrinho">Adicionar ao Pedido</button>
	</div>
</div>

<script type="text/javascript">
	var urlAddItemGrade = <?= $js($url('loja/grades/adicionar-item')) ?>;
	var urlListarItensGrade = <?= $js($url('loja/grades/listar-itens')) ?>;
	var urlAddCarrinho = <?= $js($url('loja/carrinho/adicionar')) ?>;
	var urlCarrinho = <?= $js($url('carrinho')) ?>;
	var idProdGrade = <?= $js((string) $idProd) ?>;
	var temVarGrade = <?= $js($temVarStr) ?>;

	function formatarBRL(val) {
		return parseFloat(val || 0).toFixed(2).replace('.', ',');
	}

	function itens(id, grade, valor, tipo, quantidade, tipagem, limite_grade) {
		var qtd_marcada = parseFloat($('#qt_' + grade).val() || '0');
		var limGrade = parseInt(limite_grade || '0', 10);

		if (tipo === '1 de Cada') {
			var marcadoCheck = $('#grade_item_' + id).is(':checked');
			if (limGrade > 0) {
				var qtd_marcada_final = marcadoCheck ? (qtd_marcada + 1) : (qtd_marcada - 1);
				if (qtd_marcada_final > limGrade) {
					showToast('O limite para essa escolha é de ' + limGrade + ' itens!');
					$('#grade_item_' + id).prop('checked', false);
					return;
				}
				$('#qt_' + grade).val(Math.max(0, qtd_marcada_final));
				$('#badge_grade_' + grade).text(Math.max(0, qtd_marcada_final) + ' / ' + limGrade);
			}
			$('#li_grade_item_' + id).toggleClass('di-selected', marcadoCheck);
		} else if (tipo === 'Único' || tipo === 'Variação') {
			$('#lista_grade_' + grade + ' li').removeClass('di-selected');
			$('#li_grade_item_' + id).addClass('di-selected');
		} else if (tipo === 'Múltiplo') {
			$('#li_grade_item_' + id).toggleClass('di-selected', parseInt(quantidade || '0', 10) > 0);
		}

		$.ajax({
			url: urlAddItemGrade,
			method: 'POST',
			data: { id: id, grade: grade, valor: valor, tipo: tipo, quantidade: quantidade, tipagem: tipagem },
			dataType: 'text',
			success: function (mensagem) {
				if (mensagem.trim() === 'Alterado com Sucesso') {
					listarItens();
				} else if (mensagem.trim() !== '') {
					showToast(mensagem);
				}
			}
		});
	}

	function listarItens() {
		$.ajax({
			url: urlListarItensGrade,
			method: 'POST',
			data: { id: idProdGrade },
			dataType: 'text',
			success: function (result) {
				var split = result.split('*');
				var unitTotal = parseFloat(split[0] || '0');
				var quant = parseInt($('#quantidade').val() || '1', 10);
				$('#valor_total_input').val(unitTotal);
				$('#valor_total_produto').val(split[2] || '0');
				$('#valor_item_quantF').text(formatarBRL(unitTotal * quant));
			}
		});
	}

	function aum(grade, item, valor, tipo, tipagem, limite, limite_grade) {
		var quant = parseInt($('#quantidade_item_' + item).val() || '0', 10);
		var quantidade = quant + 1;
		var limItem = parseInt(limite || '0', 10);
		var limGrade = parseInt(limite_grade || '0', 10);

		if (limItem > 0 && quantidade > limItem) {
			showToast('A quantidade deste item não pode ser maior que ' + limItem);
			return;
		}

		var qt_grade = parseInt($('#qt_' + grade).val() || '0', 10) + 1;
		if (limGrade > 0 && qt_grade > limGrade) {
			showToast('O limite para esta seção é de ' + limGrade + ' itens.');
			return;
		}

		$('#qt_' + grade).val(qt_grade);
		if (limGrade > 0) {
			$('#badge_grade_' + grade).text(qt_grade + ' / ' + limGrade);
		}
		$('#quantidade_item_' + item).val(quantidade);
		itens(item, grade, valor, tipo, quantidade, tipagem, 0);
	}

	function dim(grade, item, valor, tipo, tipagem, limite, limite_grade) {
		var quant = parseInt($('#quantidade_item_' + item).val() || '0', 10);
		var quantidade = quant - 1;
		if (quantidade < 0) {
			return;
		}

		var limGrade = parseInt(limite_grade || '0', 10);
		var qt_grade = Math.max(0, parseInt($('#qt_' + grade).val() || '0', 10) - 1);
		$('#qt_' + grade).val(qt_grade);
		if (limGrade > 0) {
			$('#badge_grade_' + grade).text(qt_grade + ' / ' + limGrade);
		}
		$('#quantidade_item_' + item).val(quantidade);
		itens(item, grade, valor, tipo, quantidade, tipagem, 0);
	}

	function aumentarQuant() {
		var novo = parseInt($('#quantidade').val() || '1', 10) + 1;
		$('#quant').text(novo);
		$('#quantidade').val(novo);
		var unit = parseFloat($('#valor_total_input').val() || '0');
		$('#valor_item_quantF').text(formatarBRL(unit * novo));
	}

	function diminuirQuant() {
		var atual = parseInt($('#quantidade').val() || '1', 10);
		if (atual > 1) {
			var novo = atual - 1;
			$('#quant').text(novo);
			$('#quantidade').val(novo);
			var unit = parseFloat($('#valor_total_input').val() || '0');
			$('#valor_item_quantF').text(formatarBRL(unit * novo));
		}
	}

	function addCarrinho() {
		var quantidade = $('#quantidade').val();
		var total_item = parseFloat($('#valor_total_input').val() || '0');
		var obs = $('#obs').val();
		var valor_produto = parseFloat($('#valor_total_produto').val() || '0');

		if (total_item <= 0 && valor_produto <= 0) {
			showToast('Selecione as opções antes de adicionar ao pedido!');
			return;
		}

		if (valor_produto <= 0 && temVarGrade === 'Sim') {
			showToast('Selecione o tamanho / variação do item.');
			return;
		}

		$.ajax({
			url: urlAddCarrinho,
			method: 'POST',
			data: { quantidade: quantidade, total_item: total_item, produto: idProdGrade, obs: obs, valor_produto: valor_produto },
			dataType: 'text',
			success: function (mensagem) {
				if (mensagem.trim() === 'Inserido com Sucesso') {
					window.location = urlCarrinho;
				} else {
					showToast(mensagem);
				}
			}
		});
	}
</script>

</body>
</html>
