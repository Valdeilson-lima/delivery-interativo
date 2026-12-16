<?php
$e = static function ($valor) {
	return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
};
$js = static function ($valor) {
	return json_encode($valor, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
};
?>
<?php if (!empty($cupons)): ?>
	<small>
		<table class="table table-hover" id="tabela">
			<thead>
				<tr>
					<th>Código</th>
					<th>Valor</th>
					<th>Data</th>
					<th>Quantidade</th>
					<th>Valor Mínimo</th>
					<th>Ações</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($cupons as $c): ?>
					<?php
					$id = (int) $c['id'];
					$codigo = (string) ($c['codigo'] ?? '');
					$valor = (string) ($c['valor'] ?? '0.00');
					$valorF = (string) ($c['valor_formatado'] ?? '0,00');
					$data = (string) ($c['data'] ?? '');
					$dataF = (string) ($c['data_formatada'] ?? '');
					$quantidade = (int) ($c['quantidade'] ?? 0);
					$valorMinimo = (string) ($c['valor_minimo'] ?? '0.00');
					$valorMinimoF = (string) ($c['valor_minimo_formatado'] ?? '0,00');
					$tipo = (string) ($c['tipo'] ?? 'R$');
					$valorExibicao = $tipo === '%' ? ($valorF . ' %') : ('R$ ' . $valorF);
					?>
					<tr>
						<td><?= $e($codigo) ?></td>
						<td><?= $e($valorExibicao) ?></td>
						<td><?= $e($dataF) ?></td>
						<td><?= $quantidade ?></td>
						<td>R$ <?= $e($valorMinimoF) ?></td>
						<td>
							<big><a href="#" onclick="editar(<?= $js($id) ?>, <?= $js($codigo) ?>, <?= $js($valor) ?>, <?= $js($data) ?>, <?= $js($quantidade) ?>, <?= $js($valorMinimo) ?>, <?= $js($tipo) ?>); return false;" title="Editar Dados"><i class="fa fa-edit text-primary"></i></a></big>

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
			<small>
				<div align="center" id="mensagem-excluir"></div>
			</small>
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

	function editar(id, codigo, valor, data, quantidade, valor_minimo, tipo) {
		$('#id').val(id);
		$('#codigo').val(codigo);
		$('#valor').val(valor);
		$('#data').val(data || '');
		$('#quantidade').val(quantidade !== undefined ? quantidade : '1');
		$('#valor_minimo').val(valor_minimo || '');
		$('#tipo').val(tipo === '%' ? '%' : 'R$');

		$('#titulo_inserir').text('Editar Registro');
		$('#modalForm').modal('show');
	}

	function limparCampos() {
		$('#id').val('');
		$('#codigo').val('');
		$('#valor').val('');
		$('#data').val('');
		$('#quantidade').val('1');
		$('#valor_minimo').val('');
		$('#tipo').val('R$');
	}
</script>