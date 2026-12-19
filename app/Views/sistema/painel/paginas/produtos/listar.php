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
	<th class="esc">Preparado</th>
	<th class="esc">Delivery</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($produtos as $p): ?>
		<?php
		$id = (int) $p['id'];
		$nome = (string) ($p['nome'] ?? '');
		$nomeF = (string) ($p['nome_resumido'] ?? $nome);
		$descricao = (string) ($p['descricao'] ?? '');
		$categoria = (int) ($p['categoria'] ?? 0);
		$nomeCat = (string) ($p['nome_categoria'] ?? 'Sem Referência!');
		$maisSabores = (string) ($p['mais_sabores'] ?? 'Não');
		$ocultarAd = $maisSabores === 'Sim' ? 'ocultar' : '';
		$valorCompra = (string) ($p['valor_compra'] ?? '0.00');
		$valorVenda = (string) ($p['valor_venda'] ?? '0.00');
		$valPromocional = (string) ($p['val_promocional'] ?? '0.00');
		$valorCompraF = (string) ($p['valor_compra_formatado'] ?? '0,00');
		$valorVendaF = (string) ($p['valor_venda_formatado'] ?? '0,00');
		$valPromocionalF = (string) ($p['val_promocional_formatado'] ?? '0,00');
		$rowBg = (string) ($p['row_bg'] ?? '');
		$foto = (string) ($p['foto'] ?: 'sem-foto.jpg');
		$estoque = (int) ($p['estoque'] ?? 0);
		$nivelEstoque = (int) ($p['nivel_estoque'] ?? 0);
		$temEstoque = (string) ($p['tem_estoque'] ?? 'Não');
		$guarnicoes = (int) ($p['guarnicoes'] ?? 0);
		$promocao = (string) ($p['promocao'] ?? 'Não');
		$combo = (string) ($p['combo'] ?? 'Não');
		$delivery = (string) ($p['delivery'] ?? 'Sim');
		$preparado = (string) ($p['preparado'] ?? 'Sim');
		$ativo = (string) ($p['ativo'] ?? 'Sim');
		$alertaEstoque = (string) ($p['alerta_estoque'] ?? '');

		if ($ativo === 'Sim') {
			$icone = 'fa-check-square';
			$tituloLink = 'Desativar Item';
			$acao = 'Não';
			$classeLinha = '';
		} else {
			$icone = 'fa-square-o';
			$tituloLink = 'Ativar Item';
			$acao = 'Sim';
			$classeLinha = 'text-muted';
		}
		?>
		<tr class="<?= $e(trim($alertaEstoque . ' ' . $classeLinha)) ?>" style="<?= $e($rowBg) ?>">
			<td>
				<img src="<?= $e($asset('painel/images/produtos/' . $foto)) ?>" width="27px" class="mr-2">
				<?= $e($nomeF) ?>
				<?php if ($promocao === 'Sim'): ?>
					<span class="text-primary"><small>(Promoção)</small></span>
				<?php endif; ?>
			</td>
			<td class="esc"><?= $e($nomeCat) ?></td>
			<td class="esc">R$ <?= $e($valorCompraF) ?></td>
			<td class="esc">
				R$ <?= $e($valorVendaF) ?>
				<?php if ($promocao === 'Sim' && (float) $valPromocional > 0): ?>
					<br><small class="text-success"><b>Promo: R$ <?= $e($valPromocionalF) ?></b></small>
				<?php endif; ?>
			</td>
			<td class="esc"><?= $estoque ?></td>
			<td class="esc"><?= $e($preparado) ?></td>
			<td class="esc"><?= $e($delivery) ?></td>
			<td>
				<big><a href="#" onclick="editar(<?= $js($id) ?>, <?= $js($nome) ?>, <?= $js($categoria) ?>, <?= $js($descricao) ?>, <?= $js($valorCompra) ?>, <?= $js($valorVenda) ?>, <?= $js($foto) ?>, <?= $js($nivelEstoque) ?>, <?= $js($temEstoque) ?>, <?= $js($guarnicoes) ?>, <?= $js($promocao) ?>, <?= $js($combo) ?>, <?= $js($preparado) ?>, <?= $js($delivery) ?>, <?= $js($valPromocional) ?>)" title="Editar Dados"><i class="fa fa-edit text-primary"></i></a></big>

				<big><a href="#" onclick="mostrar(<?= $js($nome) ?>, <?= $js($nomeCat) ?>, <?= $js($descricao) ?>, <?= $js($valorCompraF) ?>, <?= $js($valorVendaF) ?>, <?= $js($estoque) ?>, <?= $js($foto) ?>, <?= $js($nivelEstoque) ?>, <?= $js($temEstoque) ?>, <?= $js($promocao) ?>, <?= $js($valPromocionalF) ?>, <?= $js($combo) ?>, <?= $js($preparado) ?>, <?= $js($delivery) ?>)" title="Ver Dados"><i class="fa fa-info-circle text-secondary"></i></a></big>

				<li class="dropdown head-dpdn2" style="display: inline-block;">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-trash-o text-danger"></i></big></a>
					<ul class="dropdown-menu" style="margin-left:-230px;">
						<li>
							<div class="notification_desc2">
								<p>Confirmar Exclusão? <a href="#" onclick="excluir(<?= $js($id) ?>)"><span class="text-danger">Sim</span></a></p>
							</div>
						</li>
					</ul>
				</li>

				<big><a href="#" onclick="ativar(<?= $js($id) ?>, <?= $js($acao) ?>)" title="<?= $e($tituloLink) ?>"><i class="fa <?= $e($icone) ?> text-success"></i></a></big>

				<?php if ($temEstoque === 'Sim'): ?>
					<big><a href="#" onclick="saida(<?= $js($id) ?>, <?= $js($nome) ?>, <?= $js($estoque) ?>)" title="Saída de Produto"><i class="fa fa-sign-out text-danger"></i></a></big>

					<big><a href="#" onclick="entrada(<?= $js($id) ?>, <?= $js($nome) ?>, <?= $js($estoque) ?>)" title="Entrada de Produto"><i class="fa fa-sign-in text-verde"></i></a></big>
				<?php endif; ?>

				<a href="#" onclick="variacoes(<?= $js($id) ?>, <?= $js($nome) ?>, <?= $js($categoria) ?>)" title="Variações do Produto"><i class="fa fa-list text-primary"></i></a>

				<a href="#" onclick="ingredientes(<?= $js($id) ?>, <?= $js($nome) ?>)" title="Ingredientes do Produto"><i class="fa fa-cutlery text-cinza"></i></a>

				<a class="<?= $e($ocultarAd) ?>" href="#" onclick="adicionais(<?= $js($id) ?>, <?= $js($nome) ?>)" title="Adicionais do Produto"><i class="fa fa-plus text-verde"></i></a>

				<a href="#" onclick="grades(<?= $js($id) ?>, <?= $js($nome) ?>)" title="Grades do Produto"><i class="fa fa-th-list text-primary"></i></a>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
	<small><div align="center" id="mensagem-excluir"></div></small>
	</table>
	</small>
<?php else: ?>
	Não possui registros cadastrados!
<?php endif; ?>

<script type="text/javascript">
	$(document).ready(function () {
		$('#tabela').DataTable({
			"ordering": false,
			"stateSave": true
		});
		$('#tabela_filter label input').focus();
	});

	function editar(id, nome, categoria, descricao, valor_compra, valor_venda, foto, nivel_estoque, tem_estoque, guarnicoes, promocao, combo, preparado, delivery, val_promocional) {
		$('#id').val(id);
		$('#nome').val(nome);
		$('#valor_venda').val(valor_venda);
		$('#valor_compra').val(valor_compra);
		$('#val_promocional').val(val_promocional || '');
		$('#categoria').val(categoria).change();
		$('#descricao').val(descricao);
		$('#nivel_estoque').val(nivel_estoque);
		$('#tem_estoque').val(tem_estoque).change();
		$('#guarnicoes').val(guarnicoes || 0);
		$('#promocao').val(promocao || 'Não').change();
		$('#combo').val(combo || 'Não').change();
		$('#preparado').val(preparado || 'Sim').change();
		$('#delivery').val(delivery || 'Sim').change();

		$('#titulo_inserir').text('Editar Registro');
		$('#modalForm').modal('show');
		$('#foto').val('');
		$('#target').attr('src', basePainelAssets + '/images/produtos/' + foto);
	}

	function limparCampos() {
		$('#id').val('');
		$('#nome').val('');
		$('#guarnicoes').val('0');
		$('#promocao').val('Não').change();
		$('#val_promocional').val('');
		$('#combo').val('Não').change();
		$('#preparado').val('Sim').change();
		$('#delivery').val('Sim').change();
		$('#valor_compra').val('');
		$('#valor_venda').val('');
		$('#descricao').val('');
		$('#nivel_estoque').val('');
		$('#foto').val('');
		$('#target').attr('src', basePainelAssets + '/images/produtos/sem-foto.jpg');
	}

	function mostrar(nome, categoria, descricao, valor_compra, valor_venda, estoque, foto, nivel_estoque, tem_estoque, promocao, val_promocional, combo, preparado, delivery) {
		$('#nome_dados').text(nome);
		$('#valor_compra_dados').text(valor_compra);
		$('#categoria_dados').text(categoria);
		$('#valor_venda_dados').text(valor_venda);
		$('#descricao_dados').text(descricao);
		$('#estoque_dados').text(estoque);
		$('#nivel_estoque_dados').text(nivel_estoque);
		$('#tem_estoque_dados').text(tem_estoque);
		$('#promocao_dados').text(promocao || 'Não');
		$('#val_promocional_dados').text('R$ ' + (val_promocional || '0,00'));
		$('#combo_dados').text(combo || 'Não');
		$('#preparado_dados').text(preparado || 'Sim');
		$('#delivery_dados').text(delivery || 'Sim');

		$('#target_mostrar').attr('src', basePainelAssets + '/images/produtos/' + foto);
		$('#modalDados').modal('show');
	}

	function saida(id, nome, estoque) {
		$('#nome_saida').text(nome);
		$('#estoque_saida').val(estoque);
		$('#id_saida').val(id);
		$('#modalSaida').modal('show');
	}

	function entrada(id, nome, estoque) {
		$('#nome_entrada').text(nome);
		$('#estoque_entrada').val(estoque);
		$('#id_entrada').val(id);
		$('#modalEntrada').modal('show');
	}

	function variacoes(id, nome, categoria) {
		$('#titulo_nome_var').text(nome);
		$('#id_var').val(id);
		listarVariacoes(id);
		listarVarCat(categoria);
		$('#modalVariacoes').modal('show');
		limparCamposVar();
	}

	function ingredientes(id, nome) {
		$('#titulo_nome_ing').text(nome);
		$('#id_ing').val(id);
		listarIngredientes(id);
		$('#modalIngredientes').modal('show');
		limparCamposIng();
	}

	function adicionais(id, nome) {
		$('#titulo_nome_adc').text(nome);
		$('#id_adc').val(id);
		listarAdicionais(id);
		$('#modalAdicionais').modal('show');
		limparCamposAdc();
	}

	function grades(id, nome) {
		$('#titulo_nome_grades').text(nome);
		$('#id_grades').val(id);
		listarGrades(id);
		$('#modalGrades').modal('show');
		limparCamposGrades();
	}
</script>
