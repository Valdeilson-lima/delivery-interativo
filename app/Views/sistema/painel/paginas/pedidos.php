<?php
$pag = 'pedidos';
$segundos = (int) ($segundosAtualizar ?? 30000);
$entregadoresLista = is_array($entregadores ?? null) ? $entregadores : [];
$formasPgtoLista = is_array($formasPgto ?? null) ? $formasPgto : [];
?>

<div class="bs-example widget-shadow" style="padding:15px; margin-top: -5px">

	<div class="row">
		<div class="col-md-12" align="center">
			<div>
				<small>
					<a title="Todos os Pedidos" class="text-muted" href="#" onclick="buscarContas(''); return false;"><span>Todos(<span id="todos_pedidos"></span>)</span></a> /
					<a title="Pedidos Iniciados" class="text-muted" href="#" onclick="buscarContas('Iniciado'); return false;"><i class="fa fa-square text-primary"></i> <span>Iniciado(<span id="ini_pedidos"></span>)</span></a> /
					<a title="Pedidos Aceitos" class="text-muted" href="#" onclick="buscarContas('Aceito'); return false;"><i class="fa fa-square text-info"></i> <span>Aceito(<span id="ace_pedidos"></span>)</span></a> /
					<a title="Pedidos em Preparo" class="text-muted" href="#" onclick="buscarContas('Preparando'); return false;"><i class="fa fa-square text-danger"></i> <span>Preparando(<span id="prep_pedidos"></span>)</span></a> /
					<a title="Pedidos em Rota de Entrega" class="text-muted" href="#" onclick="buscarContas('Entrega'); return false;"><i class="fa fa-square text-laranja"></i> <span>Em Rota Entrega(<span id="ent_pedidos"></span>)</span></a>
				</small>
			</div>
		</div>

		<input type="hidden" id="buscar-contas">
		<input type="hidden" id="id_pedido">
	</div>

	<hr>
	<div id="listar">

	</div>

</div>

<!-- Modal Dados (Detalhamento do Pedido)-->
<div class="modal fade" id="modalDados" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="exampleModalLabel"><span id="nome_dados"></span></h4>
				<button id="btn-fechar-dados" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>

			<div class="modal-body" id="listar-pedido">

			</div>
		</div>
	</div>
</div>

<!-- Modal Baixar-->
<div class="modal fade" id="modalBaixar" tabindex="-1" role="dialog" aria-labelledby="modalBaixarLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="modalBaixarLabel"><span id="nome_baixar"></span></h4>
				<button id="btn-fechar-baixar" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>

			<div class="modal-body">
				<form id="form-baixar">
					<div class="row">
						<div class="col-md-8">
							<select class="form-control" id="pgto" name="pgto" style="width:100%;">
								<?php if (!empty($formasPgtoLista)): ?>
									<?php foreach ($formasPgtoLista as $fp): ?>
										<?php $nomeFp = (string) ($fp['nome'] ?? ''); ?>
										<option value="<?= $e($nomeFp) ?>"><?= $e($nomeFp) ?></option>
									<?php endforeach; ?>
								<?php else: ?>
									<option value="Pix">Pix</option>
									<option value="Dinheiro">Dinheiro</option>
									<option value="Cartão de Débito">Cartão de Débito</option>
									<option value="Cartão de Crédito">Cartão de Crédito</option>
								<?php endif; ?>
							</select>
							<input type="hidden" name="id" id="id_baixar">
						</div>
						<div class="col-md-4">
							<button type="submit" class="btn btn-primary">Confirmar</button>
						</div>
					</div>
				</form>
				<br><small><div align="center" id="mensagem-baixar"></div></small>
			</div>
		</div>
	</div>
</div>

<!-- Modal Entregador-->
<div class="modal fade" id="modalEntregador" tabindex="-1" role="dialog" aria-labelledby="modalEntregadorLabel" aria-hidden="true" data-backdrop="static">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="modalEntregadorLabel">Selecionar Entregador</h4>
				<button id="btn-fechar-entregador" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>

			<div class="modal-body">
				<form id="form-entregador">
					<div class="row">
						<div class="col-md-8">
							<select class="form-control" id="entregador" name="entregador" style="width:100%;">
								<?php if (!empty($entregadoresLista)): ?>
									<?php foreach ($entregadoresLista as $ent): ?>
										<option value="<?= (int) $ent['id'] ?>"><?= $e((string) ($ent['nome'] ?? '')) ?></option>
									<?php endforeach; ?>
								<?php else: ?>
									<option value="0">Cadastre um Entregador</option>
								<?php endif; ?>
							</select>
							<input type="hidden" name="id" id="id_entregador">
						</div>
						<div class="col-md-4">
							<button type="submit" class="btn btn-primary">Selecionar</button>
						</div>
					</div>
				</form>
				<br><small><div align="center" id="mensagem-entregador"></div></small>
			</div>
		</div>
	</div>
</div>

<!-- Modal Desconto (Módulo 18)-->
<div class="modal fade" id="modalDesconto" tabindex="-1" role="dialog" aria-labelledby="modalDescontoLabel" aria-hidden="true">
	<div class="modal-dialog modal-sm" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="modalDescontoLabel">Dar Desconto</h4>
				<button id="btn-fechar-desconto" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>

			<div class="modal-body">
				<form id="form-desconto">
					<div class="form-group">
						<label for="desconto_valor">Valor do Desconto (R$)</label>
						<input type="text" class="form-control" id="desconto_valor" name="valor" placeholder="0,00" required>
					</div>
					<input type="hidden" name="id" id="id_desconto">
					<button type="submit" class="btn btn-success btn-block">Aplicar Desconto</button>
				</form>
				<br><small><div align="center" id="mensagem-desconto"></div></small>
			</div>
		</div>
	</div>
</div>

<script type="text/javascript">var pag = <?= $json($pag) ?>;</script>
<script src="<?= $e($asset('painel/js/ajax.js')) ?>"></script>

<script type="text/javascript">
	var seg = <?= $json($segundos) ?>;
	$(document).ready(function() {
		setInterval(function() {
			listar();
		}, seg);
	});

	function listar() {
		var status = $('#buscar-contas').val();
		var ult_pedido = $('#id_pedido').val();

		$.ajax({
			url: painelEndpoint('listar'),
			method: 'POST',
			data: { status: status, ult_pedido: ult_pedido },
			dataType: "html",
			success: function(result) {
				$("#listar").html(result);
				$('#mensagem-excluir').text('');
			}
		});
	}

	function listarPedido(id) {
		$.ajax({
			url: basePainelUrl + '/' + pag + '/listar-pedido',
			method: 'POST',
			data: { id: id },
			dataType: "html",
			success: function(result) {
				$("#listar-pedido").html(result);
			}
		});
	}

	function buscarContas(status) {
		$('#buscar-contas').val(status);
		listar();
	}

	function darDesconto(id) {
		$('#id_desconto').val(id);
		$('#desconto_valor').val('');
		$('#mensagem-desconto').text('');
		$('#modalDesconto').modal('show');
	}

	$("#form-baixar").submit(function(event) {
		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: basePainelUrl + '/' + pag + '/baixar',
			type: 'POST',
			data: formData,
			success: function(mensagem) {
				$('#mensagem-baixar').text('').removeClass();
				if (mensagem.trim() === "Baixado com Sucesso") {
					$('#btn-fechar-baixar').click();
					listar();
				} else {
					$('#mensagem-baixar').addClass('text-danger').text(mensagem);
				}
			},
			cache: false,
			contentType: false,
			processData: false
		});
	});

	$("#form-entregador").submit(function(event) {
		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: basePainelUrl + '/' + pag + '/entregador',
			type: 'POST',
			data: formData,
			success: function(mensagem) {
				$('#mensagem-entregador').text('').removeClass();
				if (mensagem.trim() === "Salvo com Sucesso") {
					$('#btn-fechar-entregador').click();
					listar();
				} else {
					$('#mensagem-entregador').addClass('text-danger').text(mensagem);
				}
			},
			cache: false,
			contentType: false,
			processData: false
		});
	});

	$("#form-desconto").submit(function(event) {
		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: basePainelUrl + '/' + pag + '/desconto',
			type: 'POST',
			data: formData,
			success: function(mensagem) {
				$('#mensagem-desconto').text('').removeClass();
				if (mensagem.trim() === "Baixado com Sucesso") {
					$('#btn-fechar-desconto').click();
					listar();
				} else {
					$('#mensagem-desconto').addClass('text-danger').text(mensagem);
				}
			},
			cache: false,
			contentType: false,
			processData: false
		});
	});
</script>
