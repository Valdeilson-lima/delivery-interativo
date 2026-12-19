<?php if (!empty($formas)): ?>
	<small>
		<table class="table table-hover" id="tabela">
			<thead>
				<tr>
					<th>Nome</th>
					<th>Taxa %</th>
					<th>Ações</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($formas as $f): ?>
					<?php
					$id = (int) ($f['id'] ?? 0);
					$nome = (string) ($f['nome'] ?? '');
					$taxa = (float) ($f['taxa'] ?? 0);
					$taxaF = rtrim(rtrim(number_format($taxa, 2, ',', '.'), '0'), ',');
					?>
					<tr>
						<td><?= $e($nome) ?></td>
						<td><?= $e($taxaF) ?>%</td>
						<td>
							<big><a href="#" onclick="editar(<?= $js($id) ?>, <?= $js($nome) ?>, <?= $js($taxa) ?>); return false;" title="Editar Dados"><i class="fa fa-edit text-primary"></i></a></big>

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
	$(document).ready(function() {
		$('#tabela').DataTable({
			"ordering": false,
			"stateSave": true
		});
		$('#tabela_filter label input').focus();
	});

	function editar(id, nome, taxa) {
		$('#id').val(id);
		$('#nome').val(nome);
		$('#taxa').val(taxa || 0);
		$('#titulo_inserir').text('Editar Registro');
		$('#modalForm').modal('show');
	}

	function limparCampos() {
		$('#id').val('');
		$('#nome').val('');
		$('#taxa').val('0');
	}
</script>
