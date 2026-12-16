<?php $idSaborAtual = (int) ($idSabor ?? 0); ?>
<?php if (!empty($adicionais)): ?>
	<?php foreach ($adicionais as $adc): ?>
		<?php
		$idTemp = (int) ($adc['id_temp'] ?? 0);
		$idCarAdc = (int) ($adc['carrinho_id'] ?? $carrinhoId);
		$nomeAdc = (string) ($adc['nome'] ?? '');
		$qtdAdc = max(1, (int) ($adc['quantidade'] ?? 1));
		$valorAdc = (float) ($adc['valor'] ?? 0);
		$valorAdcF = (string) ($adc['valor_formatado'] ?? '0,00');
		?>
		<i class="bi bi-check-lg text-success"></i>
		<?= $qtdAdc > 1 ? $e((string) $qtdAdc) . 'x ' : '' ?><?= $e($nomeAdc) ?> <span class="text-danger">(R$ <?= $e($valorAdcF) ?>)</span>
		<a href="#" onclick="return excluirAdc(<?= $js($idTemp) ?>, <?= $js($idCarAdc) ?>, <?= $js($valorAdc) ?>, <?= $js($idSaborAtual) ?>)"><i class="bi bi-trash text-danger"></i></a>
		<hr>
	<?php endforeach; ?>
<?php else: ?>
	<small>Nenhum adicional selecionado.</small>
<?php endif; ?>

<script type="text/javascript">
	var urlExcluirAdicionalCarrinho = <?= $json($url('loja/carrinho/adicionais/excluir')) ?>;

	function excluirAdc(id, carrinho, valor, idSabor) {
		$.ajax({
			url: urlExcluirAdicionalCarrinho,
			method: 'POST',
			data: { id: id, valor: valor, carrinho: carrinho, id_sabor: idSabor || 0 },
			dataType: "text",
			success: function(mensagem) {
				if (mensagem.trim() == "Excluido com Sucesso") {
					listarAdicionais(carrinho, idSabor || 0);
					listarCarrinho();
				}
			}
		});
		return false;
	}
</script>
