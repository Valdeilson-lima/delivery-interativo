<input type="hidden" id="resumo_total_pagar" value="<?= $e($totalAPagarFormatado ?? '0,00') ?>">
<input type="hidden" id="resumo_qtd_pendentes" value="<?= (int) ($qtdPendentes ?? 0) ?>">

<?php if (!empty($comissoes)): ?>
	<small>
		<table class="table table-hover" id="tabela">
			<thead>
				<tr>
					<th>Descrição</th>
					<th>Valor</th>
					<th>Funcionário</th>
					<th>Data Serviço</th>
					<th>Vencimento</th>
					<th>Ações</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($comissoes as $c): ?>
					<?php
					$id = (int) ($c['id'] ?? 0);
					$desc = (string) ($c['descricao'] ?? '');
					$valorF = (string) ($c['valor_f'] ?? '0,00');
					$nomeFunc = (string) ($c['nome_funcionario'] ?? '');
					?>
					<tr>
						<td><i class="fa fa-square <?= $e((string) ($c['classe_alerta'] ?? '')) ?>"></i> <?= $e($desc) ?></td>
						<td>R$ <?= $e($valorF) ?></td>
						<td><?= $e($nomeFunc) ?></td>
						<td><?= $e((string) ($c['data_lanc_br'] ?? '')) ?></td>
						<td><?= $e((string) ($c['data_venc_br'] ?? '')) ?></td>
						<td>
							<big><a href="#" onclick="mostrarComissao(<?= $js($desc) ?>, <?= $js($valorF) ?>, <?= $js((string) ($c['data_lanc_br'] ?? '')) ?>, <?= $js((string) ($c['data_venc_br'] ?? '')) ?>, <?= $js((string) ($c['data_pgto_br'] ?? '')) ?>, <?= $js((string) ($c['nome_usuario_lanc'] ?? '')) ?>, <?= $js((string) ($c['nome_usuario_baixa'] ?? '')) ?>, <?= $js($nomeFunc) ?>, <?= $js((string) ($c['telefone_funcionario'] ?? '')) ?>, <?= $js((string) ($c['chave_pix_funcionario'] ?? '')) ?>); return false;" title="Ver Dados"><i class="fa fa-info-circle text-secondary"></i></a></big>

							<big><a class="<?= $e((string) ($c['visivel_baixa'] ?? '')) ?>" href="#" onclick="baixarComissao(<?= $js($id) ?>); return false;" title="Baixar Comissão"><i class="fa fa-check-square text-verde"></i></a></big>

							<li class="dropdown head-dpdn2" style="display:inline-block;">
								<a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-trash-o text-danger"></i></big></a>
								<ul class="dropdown-menu" style="margin-left:-230px;">
									<li>
										<div class="notification_desc2">
											<p>Confirmar Exclusão? <a href="#" onclick="excluirComissao(<?= $js($id) ?>); return false;"><span class="text-danger">Sim</span></a></p>
										</div>
									</li>
								</ul>
							</li>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<div align="right">
			<span style="margin-right:20px;"><b>Total Pago:</b> <span class="text-verde">R$ <?= $e($totalPagoFormatado ?? '0,00') ?></span></span>
			<span><b>Total à Pagar:</b> <span class="text-danger">R$ <?= $e($totalAPagarFormatado ?? '0,00') ?></span></span>
		</div>
	</small>
<?php else: ?>
	<small>Nenhuma comissão encontrada no período!</small>
<?php endif; ?>

<script type="text/javascript">
	$(document).ready(function() {
		if ($('#tabela').length) {
			$('#tabela').DataTable({ "ordering": false, "stateSave": true });
		}
	});

	function mostrarComissao(desc, valor, dl, dv, dp, ul, ub, func, tel, pix) {
		$('#nome_dados').text(desc);
		$('#valor_dados').text('R$ ' + valor);
		$('#data_lanc_dados').text(dl);
		$('#data_venc_dados').text(dv);
		$('#data_pgto_dados').text(dp);
		$('#usuario_lanc_dados').text(ul);
		$('#usuario_baixa_dados').text(ub);
		$('#nome_func_dados').text(func);
		$('#telefone_dados').text(tel);
		$('#chave_pix_dados').text(pix);
		$('#modalDados').modal('show');
	}

	function baixarComissao(id) {
		$.ajax({
			url: basePainelUrl + '/comissoes/baixar',
			method: 'POST',
			data: { id: id },
			dataType: 'text',
			success: function(msg) {
				if (msg.trim() === 'Baixado com Sucesso') { listar(); }
			}
		});
	}

	function excluirComissao(id) {
		$.ajax({
			url: basePainelUrl + '/comissoes/excluir',
			method: 'POST',
			data: { id: id },
			dataType: 'text',
			success: function(msg) {
				if (msg.trim() === 'Excluído com Sucesso') { listar(); }
			}
		});
	}
</script>
