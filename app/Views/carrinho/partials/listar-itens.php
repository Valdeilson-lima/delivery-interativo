<?php
if (!isset($url) || !is_callable($url)) {
	$url = static function (string $path = ''): string {
		return '/' . ltrim($path, '/');
	};
}
if (!isset($asset) || !is_callable($asset)) {
	$asset = $url;
}
if (!isset($e) || !is_callable($e)) {
	$e = static function ($value): string {
		return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
	};
}
if (!isset($js) || !is_callable($js)) {
	$js = static function ($value): string {
		return json_encode($value, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
	};
}
if (!isset($json) || !is_callable($json)) {
	$json = static function ($value): string {
		return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
	};
}
?>
<?php if (!empty($itens)): ?>
	<?php foreach ($itens as $item): ?>
		<?php
		$id = (int) $item['id'];
		$idSaborGrupo = (int) ($item['item'] ?? 0);
		$nomeProduto = (string) ($item['nome_produto'] ?? 'Produto');
		$siglaVariacao = (string) ($item['sigla_variacao'] ?? '');
		$nomeBorda = trim((string) ($item['nome_borda'] ?? ''));
		$fotoProduto = (string) ($item['foto_produto'] ?? 'sem-foto.jpg');
		$quantidade = (int) ($item['quantidade'] ?? 1);
		$totalItemF = (string) ($item['total_item_formatado'] ?? '0,00');
		$obs = (string) ($item['obs'] ?? '');
		$classeObs = $obs === '' ? 'text-warning' : 'text-danger';
		$ingredientesRemovidos = $item['ingredientes_removidos'] ?? [];
		$totalIngRem = count($ingredientesRemovidos);
		$classeAdc = !empty($item['tem_adicionais']) ? '' : 'ocultar';
		?>
		<li class="list-group-item">
			<img src="<?= $e($asset('painel/images/produtos/' . $fotoProduto)) ?>" width="30px" alt="<?= $e('Foto do produto ' . $nomeProduto . ($siglaVariacao !== '' ? ', variação ' . $siglaVariacao : '') . ($nomeBorda !== '' ? ', borda ' . $nomeBorda : '')) ?>">
			<span class="nome-produto"><b><?= $e($nomeProduto) ?><?= $siglaVariacao !== '' ? ' ' . $e($siglaVariacao) : '' ?></b></span>
			<?php if ($nomeBorda !== ''): ?>
				<span style="font-size:11px; color:#450703"><b> - <?= $e($nomeBorda) ?></b></span>
			<?php endif; ?>

			<?php if ($totalIngRem > 0): ?>
				<?php foreach ($ingredientesRemovidos as $idxIng => $ing): ?>
					<?php
					$textoIng = 'Sem ' . (string) ($ing['nome'] ?? '');
					if ($idxIng < ($totalIngRem - 1)) {
						$textoIng .= ', ';
					}
					?>
					<span class="text-danger ingredientes"><?= $e($textoIng) ?></span>
				<?php endforeach; ?>
			<?php endif; ?>

			<?php if (!empty($item['grades_selecionadas'])): ?>
				<div class="di-cart-grades">
					<?php foreach ($item['grades_selecionadas'] as $gr): ?>
						<?php
						$partesGr = [];
						foreach (($gr['itens'] ?? []) as $gi) {
							$qtdPref = ((string) ($gr['tipo_item'] ?? '') === 'Múltiplo') ? '(' . (int) ($gi['quantidade'] ?? 1) . ') ' : '';
							$partesGr[] = $qtdPref . (string) ($gi['texto'] ?? '');
						}
						?>
						<div><b><?= $e((string) ($gr['nome_comprovante'] ?? '')) ?>:</b> <?= $e(implode(', ', $partesGr)) ?></div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if (empty($ocultarExcluir)): ?>
				<a href="#" onclick="return excluir(<?= $js($id) ?>)" class="link-neutro"><i class="bi bi-x-lg direita"></i></a>
			<?php endif; ?>

			<div id="popup-excluir<?= $id ?>" class="overlay-excluir">
				<div class="popup">
					<div class="row">
						<div class="col-12">
							Confirmar Exclusão? <a href="#" onclick="return excluirCarrinho(<?= $js($id) ?>)" class="text-danger link-neutro">Sim</a>
						</div>
						<div class="col-3">
							<a class="close" href="#" onclick="return fecharExcluir(<?= $js($id) ?>)">&times;</a>
						</div>
					</div>
				</div>
			</div>

			<div class="carrinho-qtd">
				<div class="itens-carrinho-qtd">
					<a title="Observações do item" class="link-neutro" href="#" onclick="return obs(<?= $js($nomeProduto) ?>, <?= $js($obs) ?>, <?= $js($id) ?>)"><i class="bi bi-card-text <?= $e($classeObs) ?>"></i></a>
				</div>

				<div class="itens-carrinho-qtd-adc <?= $e($classeAdc) ?>">
					<a title="Ver Adicionais" class="link-neutro" href="#" onclick="return adicionais(<?= $js($nomeProduto) ?>, <?= $js($id) ?>, <?= $js($idSaborGrupo) ?>)"><i class="bi bi-plus text-primary"></i><small><small>Adicionais</small></small></a>
				</div>

				<a href="#" onclick="return mudarQuant(<?= $js($id) ?>, <?= $js($quantidade) ?>, 'menos')" class="link-neutro">
					<div class="menos-mais">-</div>
				</a>

				<div class="qtd-item-carrinho">
					<span><?= $quantidade ?></span>
				</div>

				<a href="#" onclick="return mudarQuant(<?= $js($id) ?>, <?= $js($quantidade) ?>, 'mais')" class="link-neutro">
					<div class="menos-mais">+</div>
				</a>

				<div class="valor-carrinho-it">
					<small><b>R$ <?= $e($totalItemF) ?></b></small>
				</div>
			</div>
		</li>
	<?php endforeach; ?>

	<script type="text/javascript">
		var urlMudarQuantCarrinho = <?= $json($url('loja/carrinho/quantidade')) ?>;
		var urlExcluirCarrinho = <?= $json($url('loja/carrinho/excluir')) ?>;
		var urlListarAdcCarrinho = <?= $json($url('loja/carrinho/adicionais')) ?>;

		$("#total-do-pedido").text(<?= $json((string) ($totalCarrinhoFormatado ?? '0,00')) ?>);
		$("#total-itens-carrinho").text(<?= $json((string) ($totalItens ?? count($itens))) ?>);

		function mudarQuant(id, quantidade, acao) {
			$.ajax({
				url: urlMudarQuantCarrinho,
				method: 'POST',
				data: {
					id: id,
					quantidade: quantidade,
					acao: acao
				},
				dataType: "text",
				success: function(mensagem) {
					if (mensagem.trim() == "Alterado com Sucesso") {
						listarCarrinho();
					} else if (mensagem.trim() !== "") {
						if (typeof showToast === 'function') {
							showToast(mensagem.trim());
						} else {
							alert(mensagem.trim());
						}
					}
				}
			});
			return false;
		}

		function excluirCarrinho(id) {
			$.ajax({
				url: urlExcluirCarrinho,
				method: 'POST',
				data: {
					id: id
				},
				dataType: "text",
				success: function(mensagem) {
					if (mensagem.trim() == "Excluido com Sucesso") {
						listarCarrinho();
					}
				}
			});
			return false;
		}

		function excluir(id) {
			var popup = document.getElementById('popup-excluir' + id);
			if (popup) {
				popup.style.display = 'block';
			}
			return false;
		}

		function fecharExcluir(id) {
			var popup = document.getElementById('popup-excluir' + id);
			if (popup) {
				popup.style.display = 'none';
			}
			return false;
		}

		function obs(nome, obsTexto, id) {
			$('#obs').val('');
			$('#nome_item').text(nome);
			$('#obs').val(obsTexto);
			$('#id_obs').val(id);
			var myModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalObs'));
			myModal.show();
			return false;
		}

		function adicionais(nome, id, idSabor) {
			$('#nome_item_adc').text(nome);
			listarAdicionais(id, idSabor || 0);
			var myModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAdc'));
			myModal.show();
			return false;
		}

		function listarAdicionais(id, idSabor) {
			$.ajax({
				url: urlListarAdcCarrinho,
				method: 'POST',
				data: {
					id: id,
					id_sabor: idSabor || 0
				},
				dataType: "html",
				success: function(result) {
					$("#listar-adc-carrinho").html(result);
				}
			});
		}
	</script>
<?php else: ?>
	<script type="text/javascript">
		window.location = <?= $json($url('')) ?>;
	</script>
<?php endif; ?>