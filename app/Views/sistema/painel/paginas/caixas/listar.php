<?php if (!empty($caixas)): ?>
	<small>
		<table class="table table-hover" id="tabela">
			<thead>
				<tr>
					<th>Operador</th>
					<th>Data Abertura</th>
					<th>Valor Abertura</th>
					<th>Valor Fechamento</th>
					<th>Sangrias</th>
					<th>Quebra</th>
					<th>Aberto Por</th>
					<th>Fechado Por</th>
					<th>Ações</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($caixas as $c): ?>
					<?php
					$id = (int) ($c['id'] ?? 0);
					$fechado = !empty($c['fechado']);
					$operadorId = (int) ($c['operador'] ?? 0);
					$nomeOp = (string) ($c['nome_operador'] ?? '');
					$dataAb = (string) ($c['data_abertura'] ?? '');
					$valAb = (string) ($c['valor_abertura'] ?? '0.00');
					$totalCaixa = number_format((float) ($c['total_caixa_dinheiro'] ?? $c['total_caixa'] ?? 0), 2, '.', '');
					$obs = (string) ($c['obs'] ?? '');
					?>
					<tr>
						<td><i class="fa fa-square <?= $e((string) ($c['classe_status'] ?? '')) ?>"></i> <?= $e($nomeOp) ?></td>
						<td><?= $e((string) ($c['data_abertura_br'] ?? '')) ?></td>
						<td>R$ <?= $e((string) ($c['valor_abertura_f'] ?? '0,00')) ?></td>
						<td><?= $fechado ? 'R$ ' . $e((string) ($c['valor_fechamento_f'] ?? '0,00')) : '<span class="text-danger">Aberto</span>' ?></td>
						<td>R$ <?= $e((string) ($c['total_sangrias_f'] ?? '0,00')) ?></td>
						<td class="<?= $e((string) ($c['classe_quebra'] ?? '')) ?>"><?= $fechado ? 'R$ ' . $e((string) ($c['quebra_f'] ?? '0,00')) : '-' ?></td>
						<td><?= $e((string) ($c['nome_usuario_abertura'] ?? '')) ?></td>
						<td><?= $e((string) ($c['nome_usuario_fechamento'] ?? '-')) ?></td>
						<td>
							<?php if (!$fechado): ?>
								<big><a href="#" onclick="editarCaixa(<?= $js($id) ?>, <?= $js($operadorId) ?>, <?= $js($dataAb) ?>, <?= $js($valAb) ?>, <?= $js($obs) ?>); return false;" title="Editar Caixa"><i class="fa fa-edit text-primary"></i></a></big>
								<big><a href="#" onclick="abrirFecharCaixa(<?= $js($id) ?>, <?= $js($nomeOp) ?>, <?= $js($valAb) ?>, <?= $js($totalCaixa) ?>); return false;" title="Fechar Caixa"><i class="fa fa-check-square text-verde"></i></a></big>
								<big><a href="#" onclick="abrirSangria(<?= $js($id) ?>, <?= $js($nomeOp) ?>); return false;" title="Registrar Sangria"><i class="fa fa-money text-warning"></i></a></big>
							<?php endif; ?>

							<big><a href="<?= $e($url('sistema/painel/rel/detalhamento-caixa?id=' . $id)) ?>" target="_blank" title="Detalhamento PDF"><i class="fa fa-file-pdf-o text-danger"></i></a></big>

							<li class="dropdown head-dpdn2" style="display:inline-block;">
								<a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-trash-o text-danger"></i></big></a>
								<ul class="dropdown-menu" style="margin-left:-230px;">
									<li>
										<div class="notification_desc2">
											<p>Confirmar Exclusão? <a href="#" onclick="excluirCaixa(<?= $js($id) ?>); return false;"><span class="text-danger">Sim</span></a></p>
										</div>
									</li>
								</ul>
							</li>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<small><div align="center" id="mensagem-excluir"></div></small>
	</small>
<?php else: ?>
	<small>Nenhum caixa encontrado no período!</small>
<?php endif; ?>

<script type="text/javascript">
	$(document).ready(function() {
		if ($('#tabela').length) {
			$('#tabela').DataTable({ "ordering": false, "stateSave": true });
		}
	});

	function editarCaixa(id, operador, data_abertura, valor_abertura, obs) {
		$('#id').val(id);
		$('#operador').val(operador);
		$('#data_abertura').val(data_abertura);
		$('#valor_abertura').val(valor_abertura);
		$('#obs').val(obs);
		$('#titulo_inserir').text('Editar Caixa');
		$('#modalForm').modal('show');
	}

	function abrirFecharCaixa(id, nome_operador, valor_abertura, total_caixa) {
		$('#id_fechar').val(id);
		$('#nome_operador').val(nome_operador);
		$('#valor_abertura_fechar').val(valor_abertura);
		$('#total_caixa_fechar').val(total_caixa);
		$('#tituloModalFechar').text('Fechar Caixa - ' + nome_operador);
		$('#mensagem_fechar').text('');
		$('#modalFechar').modal('show');
	}

	function abrirSangria(id, nome_operador) {
		$('#id_sangria').val(id);
		$('#valor_sangria').val('');
		$('#tituloModalSangria').text('Sangria - Caixa de ' + nome_operador);
		$('#mensagem_sangria').text('');
		$('#modalSangria').modal('show');
	}

	function excluirCaixa(id) {
		$.ajax({
			url: basePainelUrl + '/' + pag + '/excluir',
			method: 'POST',
			data: { id: id },
			dataType: 'text',
			success: function(msg) {
				if (msg.trim() === 'Excluído com Sucesso') {
					buscar();
				} else {
					$('#mensagem-excluir').addClass('text-danger').text(msg);
				}
			}
		});
	}
</script>
