<?php
$pag = 'tarefas';
$usuariosLista = is_array($usuariosTarefa ?? null) ? $usuariosTarefa : [];
$idLogado = (int) ($idUsuarioLogado ?? 0);
$podeLancar = !empty($podeLancarTarefas);
?>

<div class="bs-example widget-shadow" style="padding:15px; margin-bottom:15px;">
	<div class="row">
		<div class="col-md-3" style="margin-bottom:8px;">
			<button type="button" class="btn btn-primary btn-block" onclick="abrirModalTarefa()"><i class="fa fa-plus"></i> Nova Tarefa</button>
		</div>
		<div class="col-md-4" style="margin-bottom:8px;">
			<input type="date" class="form-control" id="data_tarefa_filtro" value="<?= $e($dataAtual ?? date('Y-m-d')) ?>" onchange="buscarTarefas()">
		</div>
		<div class="col-md-5" style="margin-bottom:8px;">
			<select class="form-control" id="usuario_selecionado" onchange="buscarTarefas()" <?= !$podeLancar ? 'disabled' : '' ?>>
				<?php foreach ($usuariosLista as $u): ?>
					<?php $uId = (int) ($u['id'] ?? 0); ?>
					<option value="<?= $uId ?>" <?= $uId === $idLogado ? 'selected' : '' ?>><?= $e((string) ($u['nome'] ?? '')) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
	</div>
</div>

<div class="bs-example widget-shadow" style="padding:15px" id="listar"></div>

<!-- Modal Tarefa -->
<div class="modal fade" id="modalForm" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title"><span id="titulo_inserir">Nova Tarefa</span></h4>
				<button id="btn-fechar" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top:-20px"><span aria-hidden="true">&times;</span></button>
			</div>
			<form id="form-tarefa">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-4">
							<div class="form-group">
								<label>Data</label>
								<input type="date" class="form-control" name="data" id="data_tarefa" value="<?= $e($dataAtual ?? date('Y-m-d')) ?>" required>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label>Hora</label>
								<input type="time" class="form-control" name="hora" id="hora_tarefa" required>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label>Hora Alerta</label>
								<input type="time" class="form-control" name="hora_alerta" id="hora_alerta">
							</div>
						</div>
					</div>
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label>Prioridade</label>
								<select class="form-control" name="prioridade" id="prioridade">
									<option value="Baixa">Baixa</option>
									<option value="Média">Média</option>
									<option value="Alta">Alta</option>
								</select>
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">
								<label>Usuário</label>
								<select class="form-control" name="usuario_tarefa" id="usuario_tarefa">
									<?php foreach ($usuariosLista as $u): ?>
										<?php $uId = (int) ($u['id'] ?? 0); ?>
										<option value="<?= $uId ?>" <?= $uId === $idLogado ? 'selected' : '' ?>><?= $e((string) ($u['nome'] ?? '')) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
					</div>
					<div class="form-group">
						<label>Descrição</label>
						<input type="text" maxlength="255" class="form-control" name="descricao" id="descricao_tarefa" placeholder="Descrição da tarefa" required>
					</div>
					<input type="hidden" name="id" id="id_tarefa">
					<small><div id="mensagem" align="center"></div></small>
				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Salvar Tarefa</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script type="text/javascript">
	$(document).ready(function() {
		buscarTarefas();
	});

	function buscarTarefas() {
		var p1 = $('#data_tarefa_filtro').val();
		var p2 = $('#usuario_selecionado').val();
		$.ajax({
			url: basePainelUrl + '/tarefas/listar',
			method: 'POST',
			data: { p1: p1, p2: p2 },
			dataType: 'html',
			success: function(res) {
				$('#listar').html(res);
			}
		});
	}

	function abrirModalTarefa() {
		$('#id_tarefa').val('');
		$('#data_tarefa').val($('#data_tarefa_filtro').val());
		$('#hora_tarefa').val('');
		$('#hora_alerta').val('');
		$('#prioridade').val('Baixa');
		$('#usuario_tarefa').val($('#usuario_selecionado').val());
		$('#descricao_tarefa').val('');
		$('#mensagem').text('');
		$('#titulo_inserir').text('Nova Tarefa');
		$('#modalForm').modal('show');
	}

	$('#form-tarefa').submit(function(e) {
		e.preventDefault();
		var formData = new FormData(this);
		$.ajax({
			url: basePainelUrl + '/tarefas/salvar',
			type: 'POST',
			data: formData,
			success: function(msg) {
				$('#mensagem').text('').removeClass();
				if (msg.trim() === 'Salvo com Sucesso') {
					$('#btn-fechar').click();
					buscarTarefas();
				} else {
					$('#mensagem').addClass('text-danger').text(msg);
				}
			},
			cache: false, contentType: false, processData: false
		});
	});
</script>
