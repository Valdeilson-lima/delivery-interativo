<?php if (!empty($frequencias)): ?>
	<small>
		<table class="table table-hover" id="tabela">
			<thead>
				<tr>
					<th>Frequência</th>
					<th>Dias</th>
					<th>Ações</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($frequencias as $f): ?>
					<?php
					$id = (int) ($f['id'] ?? 0);
					$nome = (string) ($f['frequencia'] ?? '');
					$dias = (int) ($f['dias'] ?? 0);
					?>
					<tr>
						<td><?= $e($nome) ?></td>
						<td><?= $dias ?></td>
						<td>
							<big><a href="#" onclick="editar(<?= $js($id) ?>, <?= $js($nome) ?>, <?= $js($dias) ?>); return false;" title="Editar Dados"><i class="fa fa-edit text-primary"></i></a></big>
							<li class="dropdown head-dpdn2" style="display:inline-block;">
								<a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-trash-o text-danger"></i></big></a>
								<ul class="dropdown-menu" style="margin-left:-230px;">
									<li>
										<div class="notification_desc2">
											<p>Confirmar Exclusão? <a href="#" onclick="excluir(<?= $js($id) ?>); return false;"><span class="text-danger">Sim</span></a></p>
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
	$(document).ready(function() {
		if ($('#tabela').length) {
			$('#tabela').DataTable({ "ordering": false, "stateSave": true });
		}
	});

	function editar(id, frequencia, dias) {
		$('#id').val(id);
		$('#frequencia').val(frequencia);
		$('#dias').val(dias);
		$('#titulo_inserir').text('Editar Registro');
		$('#modalForm').modal('show');
	}

	function limparCampos() {
		$('#id').val('');
		$('#frequencia').val('');
		$('#dias').val('0');
	}
</script>
