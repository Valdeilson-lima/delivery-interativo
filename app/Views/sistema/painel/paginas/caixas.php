<?php
$pag = 'caixas';
$operadoresLista = is_array($operadoresCaixa ?? null) ? $operadoresCaixa : [];
$idLogado = (int) ($idUsuarioLogado ?? 0);
$ultimoFechamento = number_format((float) ($ultimoValorFechamento ?? 0), 2, '.', '');
?>

<?php if (!empty($alertaCaixa)): ?>
	<div class="alert alert-warning">
		<i class="fa fa-exclamation-triangle"></i> <b>Atenção:</b> É necessário abrir o seu caixa antes de acessar os módulos operacionais/financeiros.
	</div>
<?php endif; ?>

<div class="bs-example widget-shadow" style="padding:15px; margin-bottom:15px;">
	<form action="<?= $e($url('sistema/painel/rel/caixas')) ?>" method="POST" target="_blank">
		<div class="row">
			<div class="col-md-2" style="margin-bottom:8px;">
				<button onclick="abrirModalCaixa()" type="button" class="btn btn-primary btn-block"><i class="fa fa-plus"></i> Abrir Caixa</button>
			</div>
			<div class="col-md-3" style="margin-bottom:8px;">
				<input type="date" class="form-control" name="dataInicial" id="data-inicial" value="<?= $e($dataAtual ?? date('Y-m-d')) ?>" required onchange="buscar()">
			</div>
			<div class="col-md-3" style="margin-bottom:8px;">
				<input type="date" class="form-control" name="dataFinal" id="data-final" value="<?= $e($dataAtual ?? date('Y-m-d')) ?>" required onchange="buscar()">
			</div>
			<div class="col-md-3" style="margin-bottom:8px;">
				<select class="form-control" name="operador" id="operador-busca" onchange="buscar()">
					<?php if (!empty($ehAdminOuGerente)): ?>
						<option value="0">Todos os Operadores</option>
					<?php endif; ?>
					<?php foreach ($operadoresLista as $op): ?>
						<option value="<?= (int) ($op['id'] ?? 0) ?>"><?= $e((string) ($op['nome'] ?? '')) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-1" style="margin-bottom:8px;">
				<button type="submit" class="btn btn-danger btn-block" title="Gerar Relatório PDF"><i class="fa fa-file-pdf-o"></i></button>
			</div>
		</div>
	</form>
</div>

<div class="bs-example widget-shadow" style="padding:15px" id="listar"></div>

<!-- Modal Abrir / Editar Caixa -->
<div class="modal fade" id="modalForm" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title"><span id="titulo_inserir">Abrir Caixa</span></h4>
				<button id="btn-fechar" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top:-20px"><span aria-hidden="true">&times;</span></button>
			</div>
			<form id="form-caixa" method="post">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-5">
							<div class="form-group">
								<label>Operador</label>
								<select class="form-control" name="operador" id="operador" required>
									<?php foreach ($operadoresLista as $op): ?>
										<?php $opId = (int) ($op['id'] ?? 0); ?>
										<option value="<?= $opId ?>" <?= $opId === $idLogado ? 'selected' : '' ?>><?= $e((string) ($op['nome'] ?? '')) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
						<div class="col-md-3">
							<div class="form-group">
								<label>Valor Abertura (R$)</label>
								<input type="text" class="form-control" name="valor_abertura" id="valor_abertura" value="<?= $e($ultimoFechamento) ?>" required>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label>Data Abertura</label>
								<input type="date" class="form-control" name="data_abertura" id="data_abertura" value="<?= $e($dataAtual ?? date('Y-m-d')) ?>" required>
							</div>
						</div>
					</div>
					<div class="row">
						<div class="col-md-12">
							<div class="form-group">
								<label>Observações</label>
								<input type="text" class="form-control" name="obs" id="obs" placeholder="Observações">
							</div>
						</div>
					</div>
					<input type="hidden" name="id" id="id">
					<small><div id="mensagem" align="center"></div></small>
				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Salvar / Abrir</button>
				</div>
			</form>
		</div>
	</div>
</div>

<!-- Modal Fechar Caixa -->
<div class="modal fade" id="modalFechar" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title"><span id="tituloModalFechar">Fechar Caixa</span></h4>
				<button id="btn-fechar_fechamento" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top:-20px"><span aria-hidden="true">&times;</span></button>
			</div>
			<form id="form-fechamento" method="post">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-5">
							<label>Operador</label>
							<input type="text" class="form-control" name="nome_operador" id="nome_operador" readonly>
						</div>
						<div class="col-md-3">
							<label>Valor Abertura</label>
							<input type="text" class="form-control" name="valor_abertura_fechar" id="valor_abertura_fechar" readonly>
						</div>
						<div class="col-md-4">
							<label>R$ Valor do Caixa</label>
							<input type="text" class="form-control" name="total_caixa_fechar" id="total_caixa_fechar" required>
						</div>
					</div>
					<input type="hidden" name="id" id="id_fechar">
					<br><small><div id="mensagem_fechar" align="center"></div></small>
				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-success">Fechar Caixa</button>
				</div>
			</form>
		</div>
	</div>
</div>

<!-- Modal Sangria -->
<div class="modal fade" id="modalSangria" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title"><span id="tituloModalSangria">Registrar Sangria</span></h4>
				<button id="btn-fechar_sangria" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top:-20px"><span aria-hidden="true">&times;</span></button>
			</div>
			<form id="form-sangria" method="post">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-7">
							<div class="form-group">
								<label>Feita Por</label>
								<select class="form-control" name="nome_operador_sangria" id="nome_operador_sangria" required>
									<?php foreach ($operadoresLista as $op): ?>
										<?php $opId = (int) ($op['id'] ?? 0); ?>
										<option value="<?= $opId ?>" <?= $opId === $idLogado ? 'selected' : '' ?>><?= $e((string) ($op['nome'] ?? '')) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
						<div class="col-md-5">
							<div class="form-group">
								<label>Valor Sangria (R$)</label>
								<input type="text" class="form-control" name="valor_sangria" id="valor_sangria" placeholder="0,00" required>
							</div>
						</div>
					</div>
					<input type="hidden" name="id" id="id_sangria">
					<br><small><div id="mensagem_sangria" align="center"></div></small>
				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-warning">Confirmar Sangria</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script type="text/javascript">var pag = <?= $json($pag) ?>;</script>
<script type="text/javascript">
	var ultimoValorFechamento = <?= $json($ultimoFechamento) ?>;

	$(document).ready(function() {
		buscar();
	});

	function buscar() {
		var p1 = $('#data-inicial').val();
		var p2 = $('#data-final').val();
		var p3 = $('#operador-busca').val();
		$.ajax({
			url: basePainelUrl + '/' + pag + '/listar',
			method: 'POST',
			data: { p1: p1, p2: p2, p3: p3 },
			dataType: 'html',
			success: function(res) {
				$('#listar').html(res);
			}
		});
	}

	function abrirModalCaixa() {
		$('#id').val('');
		$('#valor_abertura').val(ultimoValorFechamento);
		$('#obs').val('');
		$('#mensagem').text('');
		$('#titulo_inserir').text('Abrir Caixa');
		$('#modalForm').modal('show');
	}

	$('#form-caixa').submit(function(e) {
		e.preventDefault();
		var formData = new FormData(this);
		$.ajax({
			url: basePainelUrl + '/' + pag + '/salvar',
			type: 'POST',
			data: formData,
			success: function(msg) {
				$('#mensagem').text('').removeClass();
				if (msg.trim() === 'Salvo com Sucesso') {
					$('#btn-fechar').click();
					buscar();
				} else {
					$('#mensagem').addClass('text-danger').text(msg);
				}
			},
			cache: false, contentType: false, processData: false
		});
	});

	$('#form-fechamento').submit(function(e) {
		e.preventDefault();
		var formData = new FormData(this);
		$.ajax({
			url: basePainelUrl + '/' + pag + '/fechar',
			type: 'POST',
			data: formData,
			success: function(msg) {
				$('#mensagem_fechar').text('').removeClass();
				if (msg.trim() === 'Salvo com Sucesso') {
					$('#btn-fechar_fechamento').click();
					buscar();
				} else {
					$('#mensagem_fechar').addClass('text-danger').text(msg);
				}
			},
			cache: false, contentType: false, processData: false
		});
	});

	$('#form-sangria').submit(function(e) {
		e.preventDefault();
		var formData = new FormData(this);
		$.ajax({
			url: basePainelUrl + '/' + pag + '/sangria',
			type: 'POST',
			data: formData,
			success: function(msg) {
				$('#mensagem_sangria').text('').removeClass();
				if (msg.trim() === 'Salvo com Sucesso') {
					$('#btn-fechar_sangria').click();
					buscar();
				} else {
					$('#mensagem_sangria').addClass('text-danger').text(msg);
				}
			},
			cache: false, contentType: false, processData: false
		});
	});
</script>
