<?php
$res = is_array($resumo ?? null) ? $resumo : ['atrasadas' => 0, 'pendentes' => 0, 'hoje' => 0];
?>

<div class="row" style="margin-bottom:15px;">
	<div class="col-md-4">
		<div class="alert alert-danger" style="margin-bottom:0; padding:10px;">
			<b>Tarefas Atrasadas:</b> <?= (int) ($res['atrasadas'] ?? 0) ?>
		</div>
	</div>
	<div class="col-md-4">
		<div class="alert alert-warning" style="margin-bottom:0; padding:10px;">
			<b>Total Pendentes:</b> <?= (int) ($res['pendentes'] ?? 0) ?>
		</div>
	</div>
	<div class="col-md-4">
		<div class="alert alert-info" style="margin-bottom:0; padding:10px;">
			<b>Pendentes em <?= $e($dataSelecionadaBr ?? '') ?>:</b> <?= (int) ($res['hoje'] ?? 0) ?>
		</div>
	</div>
</div>

<?php if (!empty($tarefas)): ?>
	<div class="row">
		<?php foreach ($tarefas as $t): ?>
			<?php
			$id = (int) ($t['id'] ?? 0);
			$concluida = ((string) ($t['status'] ?? '')) === 'Concluída';
			$bordaCor = $concluida ? '#16a34a' : '#dc2626';
			$hora = (string) ($t['hora_curta'] ?? '');
			$horaAlerta = (string) ($t['hora_alerta_curta'] ?? '');
			$prio = (string) ($t['prioridade'] ?? 'Baixa');
			$corPrio = (string) ($t['cor_prioridade'] ?? '#16a34a');
			$desc = (string) ($t['descricao'] ?? '');
			$dataIso = (string) ($t['data'] ?? '');
			$userId = (int) ($t['usuario'] ?? 0);
			?>
			<div class="col-md-4" style="margin-bottom:12px;">
				<div style="border-left:4px solid <?= $e($bordaCor) ?>; background:#fff; padding:12px; border-radius:6px; box-shadow:0 1px 6px rgba(0,0,0,0.08);">
					<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
						<b><i class="fa fa-clock-o"></i> <?= $e($hora) ?></b>
						<span style="font-size:11px; font-weight:700; color:<?= $e($corPrio) ?>;"><?= $e($prio) ?></span>
					</div>
					<div style="font-size:13px; margin-bottom:8px; <?= $concluida ? 'text-decoration:line-through; color:#6b7280;' : '' ?>">
						<?= $e($desc) ?>
					</div>
					<div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid #eee; padding-top:6px;">
						<small class="<?= $concluida ? 'text-verde' : 'text-danger' ?>"><b><?= $e((string) ($t['status'] ?? 'Agendada')) ?></b></small>
						<span>
							<?php if (!$concluida): ?>
								<a href="#" onclick="concluirTarefa(<?= $js($id) ?>); return false;" title="Concluir Tarefa" style="margin-right:6px;"><i class="fa fa-check-square text-verde"></i></a>
							<?php endif; ?>
							<a href="#" onclick="editarTarefa(<?= $js($id) ?>, <?= $js($dataIso) ?>, <?= $js($hora) ?>, <?= $js($horaAlerta) ?>, <?= $js($prio) ?>, <?= $js($desc) ?>, <?= $js($userId) ?>); return false;" title="Editar" style="margin-right:6px;"><i class="fa fa-edit text-primary"></i></a>
							<a href="#" onclick="excluirTarefa(<?= $js($id) ?>); return false;" title="Excluir"><i class="fa fa-trash-o text-danger"></i></a>
						</span>
					</div>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
<?php else: ?>
	<small>Nenhuma tarefa agendada para esta data!</small>
<?php endif; ?>

<script type="text/javascript">
	function editarTarefa(id, data, hora, horaAlerta, prioridade, descricao, usuario) {
		$('#id_tarefa').val(id);
		$('#data_tarefa').val(data);
		$('#hora_tarefa').val(hora);
		$('#hora_alerta').val(horaAlerta);
		$('#prioridade').val(prioridade);
		$('#descricao_tarefa').val(descricao);
		$('#usuario_tarefa').val(usuario);
		$('#titulo_inserir').text('Editar Tarefa');
		$('#modalForm').modal('show');
	}

	function concluirTarefa(id) {
		$.ajax({
			url: basePainelUrl + '/tarefas/concluir',
			method: 'POST',
			data: { id: id },
			dataType: 'text',
			success: function() { buscarTarefas(); }
		});
	}

	function excluirTarefa(id) {
		if (!confirm('Confirmar exclusão desta tarefa?')) { return; }
		$.ajax({
			url: basePainelUrl + '/tarefas/excluir',
			method: 'POST',
			data: { id: id },
			dataType: 'text',
			success: function() { buscarTarefas(); }
		});
	}
</script>
