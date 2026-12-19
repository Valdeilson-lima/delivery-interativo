<?php if (!empty($itens)): ?>
	<?php
	$totalValorAd = (float) ($totalValorAdiantado ?? 0);
	$totalValorAdF = (string) ($totalValorAdiantadoFormatado ?? '0,00');
	?>
	<small>
		<table class="table table-hover">
			<thead>
				<tr>
					<th>Foto</th>
					<th>Produto(s)</th>
					<th>Total</th>
					<th>Ações</th>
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
					$statusItem = (string) ($it['status'] ?? '');

					if ($statusItem === 'Aguardando') {
						$classeAlerta = 'text-danger';
						$opacidade = '1';
					} elseif ($statusItem === 'Preparando') {
						$classeAlerta = 'text-primary';
						$opacidade = '1';
					} elseif ($statusItem === 'Pronto') {
						$classeAlerta = 'text-verde';
						$opacidade = '1';
					} else {
						$classeAlerta = 'text-secondary';
						$opacidade = '0';
					}
					?>
					<tr>
						<td><img src="<?= $e($asset('painel/images/produtos/' . $foto)) ?>" width="28" height="28" style="border-radius:4px; object-fit:cover;" alt=""></td>
						<td>
							<i class="fa fa-square <?= $e($classeAlerta) ?>" style="opacity: <?= $e($opacidade) ?>;" title="<?= $e($statusItem) ?>"></i>
							<?= $qtd ?> / <?= $e($nomeProd) ?><?= $sigla !== '' ? ' ' . $e($sigla) : '' ?>
							<?php if (!empty($it['obs'])): ?>
								<br><small class="text-muted">Obs: <?= $e((string) $it['obs']) ?></small>
							<?php endif; ?>
						</td>
						<td>R$ <?= $e($totalF) ?></td>
						<td>
							<a href="#" onclick="gerarComprovanteItemMesa(<?= $js($id) ?>); return false;" title="Imprimir Comprovante do Item" style="margin-right:8px;"><big><i class="fa fa-file-pdf-o text-info"></i></big></a>
							<a href="#" onclick="abrirModalExcluirItemMesa(<?= $js($id) ?>, <?= $js($nomeProd) ?>); return false;" title="Excluir Item"><big><i class="fa fa-trash-o text-danger"></i></big></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<div align="center" id="mensagem-excluir-mesa"></div>
		<div align="right">
			<?php if ($totalValorAd > 0): ?>
				<span><b>Pago Adiantado</b> <span style="color:red">(R$ <?= $e($totalValorAdF) ?>)</span></span>
			<?php endif; ?>
			<span style="margin-left:20px;"><b>Itens</b> (<?= (int) ($totalItens ?? 0) ?>) / <b>Total R$ </b><span style="color:green; font-weight:700;"><?= $e($totalCarrinhoFormatado ?? '0,00') ?></span></span>
		</div>
	</small>
<?php else: ?>
	Não possui itens lançados!
<?php endif; ?>

<script type="text/javascript">
	function gerarComprovanteItemMesa(id) {
		window.open(basePainelUrl + '/rel/comprovante-item-mesa?id=' + encodeURIComponent(id), '_blank');
	}

	function abrirModalExcluirItemMesa(id, nome) {
		$('#nome_modal').text(nome);
		$('#id_car_excluir').val(id);
		$('#senha_gerente').val('');
		$('#mensagem-excluir-modal').text('');
		$('#modalExcluir').modal('show');
	}
</script>
