<?php if (!empty($categorias)): ?>
	<small>
	<table class="table table-hover" id="tabela">
	<thead>
	<tr>
	<th>Nome</th>
	<th class="esc">Descrição</th>
	<th class="esc">Cor</th>
	<th class="esc">Mais Sabores</th>
	<th class="esc">Delivery</th>
	<th class="esc">Foto</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($categorias as $c): ?>
		<?php
		$id = (int) $c['id'];
		$nome = (string) ($c['nome'] ?? '');
		$descricao = (string) ($c['descricao'] ?? '');
		$descricaoF = (string) ($c['descricao_resumida'] ?? '');
		$cor = (string) ($c['cor'] ?? 'azul');
		$maisSabores = (string) ($c['mais_sabores'] ?? 'Não');
		$delivery = (string) ($c['delivery'] ?? 'Sim');
		$ocultarAd = $maisSabores === 'Sim' ? '' : 'ocultar';
		$foto = (string) ($c['foto'] ?: 'sem-foto.jpg');
		$ativo = (string) ($c['ativo'] ?? 'Sim');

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
		<tr class="<?= $e($classeLinha) ?>">
			<td><?= $e($nome) ?></td>
			<td class="esc"><?= $e($descricaoF) ?></td>
			<td class="esc"><div class="divcor <?= $e($cor) ?>"></div></td>
			<td class="esc"><?= $e($maisSabores) ?></td>
			<td class="esc"><?= $e($delivery) ?></td>
			<td class="esc"><img src="<?= $e($asset('painel/images/categorias/' . $foto)) ?>" width="30px"></td>
			<td>
				<big><a href="#" onclick="editar(<?= $js($id) ?>, <?= $js($nome) ?>, <?= $js($descricao) ?>, <?= $js($foto) ?>, <?= $js($cor) ?>, <?= $js($maisSabores) ?>, <?= $js($delivery) ?>)" title="Editar Dados"><i class="fa fa-edit text-primary"></i></a></big>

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

				<a href="#" onclick="variacoes(<?= $js($id) ?>, <?= $js($nome) ?>)" title="Variações da Categoria"><i class="fa fa-list text-primary"></i></a>

				<a class="<?= $e($ocultarAd) ?>" href="#" onclick="adicionais(<?= $js($id) ?>, <?= $js($nome) ?>)" title="Adicionais da Categoria"><i class="fa fa-plus text-verde"></i></a>

				<a class="<?= $e($ocultarAd) ?>" href="#" onclick="bordas(<?= $js($id) ?>, <?= $js($nome) ?>)" title="Opções de Bordas"><i class="fa fa-plus-circle text-primary"></i></a>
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

	function editar(id, nome, descricao, foto, cor, mais_sabores, delivery) {
		$('#id').val(id);
		$('#nome').val(nome);
		$('#descricao').val(descricao);
		$('#cor').val(cor).change();
		$('#mais_sabores').val(mais_sabores || 'Não').change();
		$('#delivery').val(delivery || 'Sim').change();

		$('#titulo_inserir').text('Editar Registro');
		$('#modalForm').modal('show');
		$('#foto').val('');
		$('#target').attr('src', basePainelAssets + '/images/categorias/' + foto);
	}

	function limparCampos() {
		$('#id').val('');
		$('#nome').val('');
		$('#descricao').val('');
		$('#delivery').val('Sim').change();
		$('#foto').val('');
		$('#target').attr('src', basePainelAssets + '/images/categorias/sem-foto.jpg');
	}

	function variacoes(id, nome) {
		$('#titulo_nome_var').text(nome);
		$('#id_var').val(id);
		listarVariacoes(id);
		$('#modalVariacoes').modal('show');
		limparCamposVar();
	}

	function adicionais(id, nome) {
		$('#titulo_nome_adc').text(nome);
		$('#id_adc').val(id);
		listarAdicionais(id);
		$('#modalAdicionais').modal('show');
		limparCamposAdc();
	}

	function bordas(id, nome) {
		$('#titulo_nome_bordas').text(nome);
		$('#id_bordas').val(id);
		listarBordas(id);
		$('#modalBordas').modal('show');
		limparCamposBordas();
	}
</script>
