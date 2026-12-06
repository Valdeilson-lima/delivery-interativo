<?php if (!empty($movimentacoes)): ?>
	<small>
	<table class="table table-hover" id="tabela">
	<thead>
	<tr>
	<th>Produto</th>
	<th>Quantidade</th>
	<th class="esc">Motivo</th>
	<th class="esc">Usuário Lançou</th>
	<th class="esc">Data</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($movimentacoes as $m): ?>
		<?php
		$fotoProduto = (string) ($m['foto_produto'] ?: 'sem-foto.jpg');
		?>
		<tr>
			<td>
				<img src="<?= $e($asset('painel/images/produtos/' . $fotoProduto)) ?>" width="27px" class="mr-2">
				<?= $e((string) ($m['nome_produto'] ?? 'Sem Referência!')) ?>
			</td>
			<td><?= (int) ($m['quantidade'] ?? 0) ?></td>
			<td class="esc"><?= $e((string) ($m['motivo'] ?? '')) ?></td>
			<td class="esc"><?= $e((string) ($m['nome_usuario'] ?? 'Sem Referência!')) ?></td>
			<td class="esc"><?= $e((string) ($m['data_formatada'] ?? '')) ?></td>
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
</script>
