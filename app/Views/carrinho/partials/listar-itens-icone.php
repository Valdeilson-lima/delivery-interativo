<?php if (!empty($itens)): ?>
	<?php foreach ($itens as $item): ?>
		<?php
		$id = (int) $item['id'];
		$nomeProduto = (string) ($item['nome_produto_icone'] ?? $item['nome_produto'] ?? 'Produto');
		$siglaVariacao = (string) ($item['sigla_variacao'] ?? '');
		$fotoProduto = (string) ($item['foto_produto'] ?? 'sem-foto.jpg');
		$quantidade = (int) ($item['quantidade'] ?? 1);
		$valorUnitF = (string) ($item['valor_unit_formatado'] ?? '0,00');
		?>
		<li class="list-group-item" style="padding:5px">
			<img src="<?= $e($asset('painel/images/produtos/' . $fotoProduto)) ?>" width="30px" alt="">
			<span class="nome-produto"><b><small><?= $quantidade ?> <?= $e($nomeProduto) ?><?= $siglaVariacao !== '' ? ' ' . $e($siglaVariacao) : '' ?> <span class="text-success">R$ (<?= $e($valorUnitF) ?>)</span></small></b></span>
			<?php if (empty($ocultarExcluir)): ?>
				<a href="#popup1" onclick="return excluirCarrinhoIcone(<?= $js($id) ?>)" class="link-neutro"><i class="bi bi-x-lg direita"></i></a>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
<?php else: ?>
	Nenhum item adicionado!
<?php endif; ?>

<script type="text/javascript">
	var urlExcluirCarrinhoIcone = <?= $json($url('loja/carrinho/excluir')) ?>;

	$("#total-carrinho-icone").text(<?= $json($totalCarrinhoFormatado) ?>);
	$("#total-itens-carrinho").text(<?= $json((string) $totalItens) ?>);
	if ($("#total-carrinho-finalizar").length && !$("#taxa-entrega-input").val()) {
		$("#total-carrinho-finalizar").text(<?= $json($totalCarrinhoFormatado) ?>);
	}

	function excluirCarrinhoIcone(id) {
		$.ajax({
			url: urlExcluirCarrinhoIcone,
			method: 'POST',
			data: { id: id },
			dataType: "text",
			success: function(mensagem) {
				if (mensagem.trim() == "Excluido com Sucesso") {
					listarCarrinhoIcone();
					if (typeof listarCarrinho === 'function') {
						listarCarrinho();
					}
				}
			}
		});
		return false;
	}
</script>
