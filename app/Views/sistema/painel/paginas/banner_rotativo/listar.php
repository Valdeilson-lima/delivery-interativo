<?php if (!empty($banners)): ?>
	<small>
	<table class="table table-hover" id="tabela">
	<thead>
	<tr>
	<th>Categoria</th>
	<th class="esc">Foto</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($banners as $b): ?>
		<?php
		$id = (int) $b['id'];
		$categoria = (int) ($b['categoria'] ?? 0);
		$nomeCat = (string) ($b['nome_categoria'] ?? 'Sem Categoria!');
		$foto = (string) ($b['foto'] ?: 'sem-foto.jpg');
		?>
		<tr>
			<td><?= $e($nomeCat) ?></td>
			<td class="esc"><img src="<?= $e($asset('painel/images/banner_rotativo/' . $foto)) ?>" width="30px"></td>
			<td>
				<big><a href="#" onclick="editar(<?= $js($id) ?>, <?= $js($categoria) ?>, <?= $js($foto) ?>)" title="Editar Dados"><i class="fa fa-edit text-primary"></i></a></big>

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

	function editar(id, cat, foto) {
		$('#id').val(id);
		$('#categoria').val(cat).change();

		$('#titulo_inserir').text('Editar Registro');
		$('#modalForm').modal('show');
		$('#foto').val('');
		$('#target').attr('src', basePainelAssets + '/images/banner_rotativo/' + foto);
	}

	function limparCampos() {
		$('#id').val('');
		$('#categoria').val('0').change();
		$('#foto').val('');
		$('#target').attr('src', basePainelAssets + '/images/banner_rotativo/sem-foto.jpg');
	}
</script>
