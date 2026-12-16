<?php if (!empty($mesas)): ?>
	<small>
	<table class="table table-hover" id="tabela">
	<thead>
	<tr>
	<th>Nome</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($mesas as $m): ?>
		<?php
		$id = (int) $m['id'];
		$nome = (string) ($m['nome'] ?? '');
		$ativo = (string) ($m['ativo'] ?? 'Sim');
		if ($ativo === 'Sim') {
			$icone = 'fa-check-square';
			$tituloLink = 'Tornar Indisponível';
			$acao = 'Não';
			$classeLinha = '';
		} else {
			$icone = 'fa-square-o';
			$tituloLink = 'Mesa Disponível';
			$acao = 'Sim';
			$classeLinha = 'text-muted';
		}
		?>
		<tr class="<?= $e($classeLinha) ?>">
			<td><?= $e($nome) ?></td>
			<td>
				<big><a href="#" onclick="editar(<?= $js($id) ?>, <?= $js($nome) ?>); return false;" title="Editar Dados"><i class="fa fa-edit text-primary"></i></a></big>

				<big><a href="#" onclick="ativar(<?= $js($id) ?>, <?= $js($acao) ?>); return false;" title="<?= $e($tituloLink) ?>"><i class="fa <?= $e($icone) ?> text-success"></i></a></big>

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

	function editar(id, nome) {
		$('#id').val(id);
		$('#nome').val(nome);
		$('#titulo_inserir').text('Editar Registro');
		$('#modalForm').modal('show');
	}

	function limparCampos() {
		$('#nome').val('');
		$('#id').val('');
	}
</script>
