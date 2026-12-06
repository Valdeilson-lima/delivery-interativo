<?php if (!empty($acessos)): ?>
	<small>
	<table class="table table-hover" id="tabela">
	<thead>
	<tr>
	<th>Nome</th>
	<th class="esc">Chave</th>
	<th class="esc">Grupo</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($acessos as $a): ?>
		<?php
		$id = (int) $a['id'];
		$nome = (string) ($a['nome'] ?? '');
		$chave = (string) ($a['chave'] ?? '');
		$grupo = (int) ($a['grupo'] ?? 0);
		$nomeGrupo = (string) ($a['nome_grupo'] ?? 'Nenhum!');
		?>
		<tr>
			<td><?= $e($nome) ?></td>
			<td class="esc"><?= $e($chave) ?></td>
			<td class="esc"><?= $e($nomeGrupo) ?></td>
			<td>
				<big><a href="#" onclick="editar(<?= $js($id) ?>, <?= $js($nome) ?>, <?= $js($chave) ?>, <?= $js($grupo) ?>)" title="Editar Dados"><i class="fa fa-edit text-primary"></i></a></big>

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

	function editar(id, nome, chave, grupo) {
		$('#id').val(id);
		$('#nome').val(nome);
		$('#chave').val(chave);
		$('#grupo').val(grupo).change();

		$('#titulo_inserir').text('Editar Registro');
		$('#modalForm').modal('show');
	}

	function limparCampos() {
		$('#id').val('');
		$('#nome').val('');
		$('#chave').val('');
		$('#grupo').val('0').change();
	}
</script>
