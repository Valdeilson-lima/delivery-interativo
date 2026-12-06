<?php if (!empty($produtos)): ?>
	<small>
	<table class="table table-hover" id="tabela">
	<thead>
	<tr>
	<th>Nome</th>
	<th class="esc">Categoria</th>
	<th class="esc">Valor Compra</th>
	<th class="esc">Valor Venda</th>
	<th class="esc">Estoque</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($produtos as $p): ?>
		<?php
		$nome = (string) ($p['nome'] ?? '');
		$nomeCat = (string) ($p['nome_categoria'] ?? 'Sem Referência!');
		$descricao = (string) ($p['descricao'] ?? '');
		$valorCompraF = (string) ($p['valor_compra_formatado'] ?? '0,00');
		$valorVendaF = (string) ($p['valor_venda_formatado'] ?? '0,00');
		$estoque = (int) ($p['estoque'] ?? 0);
		$nivelEstoque = (int) ($p['nivel_estoque'] ?? 0);
		$foto = (string) ($p['foto'] ?: 'sem-foto.jpg');
		?>
		<tr>
			<td>
				<img src="<?= $e($asset('painel/images/produtos/' . $foto)) ?>" width="27px" class="mr-2">
				<?= $e($nome) ?>
			</td>
			<td class="esc"><?= $e($nomeCat) ?></td>
			<td class="esc">R$ <?= $e($valorCompraF) ?></td>
			<td class="esc">R$ <?= $e($valorVendaF) ?></td>
			<td class="esc"><?= $estoque ?></td>
			<td>
				<big><a href="#" onclick="mostrar(<?= $js($nome) ?>, <?= $js($nomeCat) ?>, <?= $js($descricao) ?>, <?= $js($valorCompraF) ?>, <?= $js($valorVendaF) ?>, <?= $js($estoque) ?>, <?= $js($foto) ?>, <?= $js($nivelEstoque) ?>)" title="Ver Dados"><i class="fa fa-info-circle text-secondary"></i></a></big>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
	<small><div align="center" id="mensagem-excluir"></div></small>
	</table>
	</small>
<?php else: ?>
	<small>Não possui nenhum registro Cadastrado!</small>
<?php endif; ?>

<script type="text/javascript">
	$(document).ready(function () {
		$('#tabela').DataTable({
			"ordering": false,
			"stateSave": true
		});
		$('#tabela_filter label input').focus();
	});

	function mostrar(nome, categoria, descricao, valor_compra, valor_venda, estoque, foto, nivel_estoque) {
		$('#nome_dados').text(nome);
		$('#valor_compra_dados').text(valor_compra);
		$('#categoria_dados').text(categoria);
		$('#valor_venda_dados').text(valor_venda);
		$('#descricao_dados').text(descricao);
		$('#estoque_dados').text(estoque);
		$('#nivel_estoque_dados').text(nivel_estoque);

		$('#target_mostrar').attr('src', basePainelAssets + '/images/produtos/' + foto);
		$('#modalDados').modal('show');
	}
</script>
