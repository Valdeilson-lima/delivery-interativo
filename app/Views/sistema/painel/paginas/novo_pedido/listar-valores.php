<?php if (!empty($valores)): ?>
	<small>
		<table class="table table-hover">
			<thead>
				<tr>
					<th>Nome</th>
					<th>Forma de Pagamento</th>
					<th>Valor</th>
					<th>Excluir</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($valores as $v): ?>
					<?php
					$idVal = (int) ($v['id'] ?? 0);
					$nomeVal = trim((string) ($v['nome'] ?? '')) !== '' ? (string) $v['nome'] : 'Adiantamento';
					$formaPgtoVal = trim((string) ($v['nome_forma_pgto'] ?? $v['forma_pgto'] ?? ''));
					$valorF = (string) ($v['valor_formatado'] ?? '0,00');
					?>
					<tr>
						<td><?= $e($nomeVal) ?></td>
						<td><?= $e($formaPgtoVal !== '' ? $formaPgtoVal : '-') ?></td>
						<td>R$ <?= $e($valorF) ?></td>
						<td>
							<li class="dropdown head-dpdn2" style="display: inline-block;">
								<a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-trash-o text-danger"></i></big></a>
								<ul class="dropdown-menu" style="margin-left:-230px;">
									<li>
										<div class="notification_desc2">
											<p>Confirmar Exclusão? <a title="Excluir Valor" href="#" onclick="excluirValor(<?= $js($idVal) ?>); return false;"><span class="text-danger">Sim</span></a></p>
										</div>
									</li>
								</ul>
							</li>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<div align="center" id="mensagem-excluir-valor"></div>
		<div align="right"><b>Total R$ </b><span style="color:green; font-weight:700;"><?= $e($totalValorFormatado ?? '0,00') ?></span></div>
	</small>
<?php else: ?>
	Não possui valores lançados!
<?php endif; ?>

<script type="text/javascript">
	function excluirValor(id) {
		$.ajax({
			url: painelEndpoint('excluir-valor'),
			method: 'POST',
			data: { id: id },
			dataType: 'text',
			success: function(mensagem) {
				if (mensagem.trim() === 'Excluído com Sucesso') {
					listarValores();
					listar();
				} else {
					$('#mensagem-valor').addClass('text-danger').text(mensagem);
				}
			}
		});
	}
</script>
