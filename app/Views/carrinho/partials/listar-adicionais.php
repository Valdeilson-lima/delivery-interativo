<?php if (!empty($adicionais)): ?>
	<?php foreach ($adicionais as $adc): ?>
		<?php
		$idTemp = (int) ($adc['id_temp'] ?? 0);
		$nomeAdc = (string) ($adc['nome'] ?? '');
		$valorAdc = (float) ($adc['valor'] ?? 0);
		$valorAdcF = (string) ($adc['valor_formatado'] ?? '0,00');
		?>
		<i class="bi bi-check-lg text-success"></i>
		<?= $e($nomeAdc) ?> <span class="text-danger">(R$ <?= $e($valorAdcF) ?>)</span>
		<a href="#" onclick="return excluirAdc(<?= $js($idTemp) ?>, <?= $js((int) $carrinhoId) ?>, <?= $js($valorAdc) ?>)"><i class="bi bi-trash text-danger"></i></a>
		<hr>
	<?php endforeach; ?>
<?php else: ?>
	<small>Nenhum adicional selecionado.</small>
<?php endif; ?>

<script type="text/javascript">
	var urlExcluirAdicionalCarrinho = <?= $json($url('loja/carrinho/adicionais/excluir')) ?>;

	function excluirAdc(id, carrinho, valor) {
		$.ajax({
			url: urlExcluirAdicionalCarrinho,
			method: 'POST',
			data: { id: id, valor: valor, carrinho: carrinho },
			dataType: "text",
			success: function(mensagem) {
				if (mensagem.trim() == "Excluido com Sucesso") {
					listarAdicionais(carrinho);
					listarCarrinho();
				}
			}
		});
		return false;
	}
</script>
