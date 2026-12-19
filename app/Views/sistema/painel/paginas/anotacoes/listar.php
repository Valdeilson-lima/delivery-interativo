<?php if (!empty($anotacoes)): ?>
	<small>
		<table class="table table-hover" id="tabela">
			<thead>
				<tr>
					<th>Data</th>
					<th>Título</th>
					<th>Usuário</th>
					<th>Mostrar Home</th>
					<th>Privado</th>
					<th>Ações</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($anotacoes as $a): ?>
					<?php
					$id = (int) ($a['id'] ?? 0);
					$titulo = (string) ($a['titulo'] ?? '');
					$msg = (string) ($a['msg'] ?? '');
					$mostrarHome = (string) ($a['mostrar_home'] ?? 'Não');
					$privado = (string) ($a['privado'] ?? 'Não');
					$dataBr = (string) ($a['data_br'] ?? '');
					$usuarioNome = (string) ($a['nome_usuario'] ?? '');
					?>
					<tr>
						<td><?= $e($dataBr) ?></td>
						<td><?= $e($titulo) ?></td>
						<td><?= $e($usuarioNome) ?></td>
						<td><?= $e($mostrarHome) ?></td>
						<td><?= $e($privado) ?></td>
						<td>
							<big><a href="#" onclick="editar(<?= $js($id) ?>, <?= $js($titulo) ?>, <?= $js($msg) ?>, <?= $js($mostrarHome) ?>, <?= $js($privado) ?>); return false;" title="Editar"><i class="fa fa-edit text-primary"></i></a></big>
							<big><a href="#" onclick="mostrarAnotacao(<?= $js($titulo) ?>, <?= $js($msg) ?>, <?= $js($dataBr) ?>, <?= $js($usuarioNome) ?>); return false;" title="Visualizar"><i class="fa fa-info-circle text-secondary"></i></a></big>
							<big><a href="<?= $e($url('sistema/painel/rel/anotacoes?id=' . $id)) ?>" target="_blank" title="Imprimir PDF"><i class="fa fa-file-pdf-o text-danger"></i></a></big>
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
	Nenhuma anotação cadastrada!
<?php endif; ?>

<script type="text/javascript">
	$(document).ready(function() {
		if ($('#tabela').length) {
			$('#tabela').DataTable({ "ordering": false, "stateSave": true });
		}
	});

	function editar(id, titulo, msg, mostrar_home, privado) {
		$('#id').val(id);
		$('#titulo').val(titulo);
		$('#msg').val(msg);
		$('#mostrar_home').val(mostrar_home || 'Não');
		$('#privado').val(privado || 'Não');
		$('#titulo_inserir').text('Editar Anotação');
		$('#modalForm').modal('show');
	}

	function limparCampos() {
		$('#id').val('');
		$('#titulo').val('');
		$('#msg').val('');
		$('#mostrar_home').val('Não');
		$('#privado').val('Não');
	}

	function mostrarAnotacao(titulo, msg, dataBr, usuario) {
		$('#titulo_dados').text(titulo);
		$('#msg_dados').text(msg);
		$('#data_dados').text(dataBr);
		$('#usuario_dados').text(usuario);
		$('#modalDados').modal('show');
	}
</script>
