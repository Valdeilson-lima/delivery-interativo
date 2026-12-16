<?php if (!empty($itens)): ?>
	<small>
		<table class="table table-hover">
			<thead>
				<tr>
					<th>Foto</th>
					<th>Produto(s)</th>
					<th>Total</th>
					<th>Excluir</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($itens as $it): ?>
					<?php
					$id = (int) ($it['id'] ?? 0);
					$qtd = (int) ($it['quantidade'] ?? 1);
					$nomeProd = (string) ($it['nome_produto'] ?? 'Produto');
					$sigla = trim((string) ($it['sigla_variacao'] ?? ''));
					$foto = (string) ($it['foto_produto'] ?? 'sem-foto.jpg');
					$totalF = (string) ($it['total_item_formatado'] ?? '0,00');
					?>
					<tr>
						<td><img src="<?= $e($asset('painel/images/produtos/' . $foto)) ?>" width="28" height="28" style="border-radius:4px; object-fit:cover;" alt=""></td>
						<td>
							<?= $qtd ?>x <?= $e($nomeProd) ?><?= $sigla !== '' ? ' ' . $e($sigla) : '' ?>
							<?php if (!empty($it['obs'])): ?>
								<br><small class="text-muted">Obs: <?= $e((string) $it['obs']) ?></small>
							<?php endif; ?>
						</td>
						<td>R$ <?= $e($totalF) ?></td>
						<td>
							<li class="dropdown head-dpdn2" style="display: inline-block;">
								<a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-trash-o text-danger"></i></big></a>
								<ul class="dropdown-menu" style="margin-left:-230px;">
									<li>
										<div class="notification_desc2">
											<p>Confirmar Exclusão? <a title="Excluir Item" href="#" onclick="excluirCarrinhoMesa(<?= $js($id) ?>); return false;"><span class="text-danger">Sim</span></a></p>
										</div>
									</li>
								</ul>
							</li>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<div align="center" id="mensagem-excluir-mesa"></div>
		<div align="right"><b>Itens</b> (<?= (int) ($totalItens ?? 0) ?>) / <b>Total R$ </b><span style="color:green; font-weight:700;"><?= $e($totalCarrinhoFormatado ?? '0,00') ?></span></div>
	</small>
<?php else: ?>
	Não possui itens lançados!
<?php endif; ?>

<script type="text/javascript">
	function excluirCarrinhoMesa(id) {
		$.ajax({
			url: painelEndpoint('excluir-carrinho'),
			method: 'POST',
			data: { id: id },
			dataType: 'text',
			success: function(mensagem) {
				if (mensagem.trim() === 'Excluído com Sucesso') {
					listar();
					listarCarrinho();
				} else {
					$('#mensagem-excluir-mesa').addClass('text-danger').text(mensagem);
				}
			}
		});
	}
</script>
