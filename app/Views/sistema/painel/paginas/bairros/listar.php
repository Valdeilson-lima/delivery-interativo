<?php if (!empty($bairros)): ?>
	<small>
	<table class="table table-hover" id="tabela">
	<thead>
	<tr>
	<th>Nome</th>
	<th>Valor</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($bairros as $b): ?>
		<?php
		$id = (int) $b['id'];
		$nome = (string) ($b['nome'] ?? '');
		$valor = (string) ($b['valor'] ?? '0.00');
		$valorF = (string) ($b['valor_formatado'] ?? '0,00');
		?>
		<tr>
			<td><?= $e($nome) ?></td>
			<td><?= $e($valorF) ?></td>
			<td>
				<big><a href="#" onclick="editar(<?= $js($id) ?>, <?= $js($nome) ?>, <?= $js($valor) ?>)" title="Editar Dados"><i class="fa fa-edit text-primary"></i></a></big>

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

	function editar(id, nome, valor) {
		$('#id').val(id);
		$('#nome').val(nome);
		$('#valor').val(valor);

		$('#titulo_inserir').text('Editar Registro');
		$('#modalForm').modal('show');
	}

	function limparCampos() {
		$('#id').val('');
		$('#nome').val('');
		$('#valor').val('');
	}
</script>
