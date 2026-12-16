<?php
$pag = 'novo_pedido';
$garconsLista = is_array($garcons ?? null) ? $garcons : [];
$formasPgtoLista = is_array($formasPgto ?? null) ? $formasPgto : [];
$idUserAtual = (int) ($idUsuarioLogado ?? 0);
?>

<div style="padding: 5px;" id="listar">

</div>

<!-- Modal Abertura / Edição de Mesa -->
<div class="modal fade" id="modalAbertura" tabindex="-1" role="dialog" aria-labelledby="modalAberturaLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title"><span id="titulo_abertura">Abrir Mesa</span> <span id="nome_da_mesa"></span></h4>
				<button id="btn-fechar" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<form id="form">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label for="nome">Nome Cliente</label>
								<input type="text" class="form-control" id="nome" name="nome" placeholder="Nome do Cliente" required>
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">
								<label for="garcon">Garçon</label>
								<select class="form-control sel2" id="garcon" name="garcon" style="width:100%;">
									<?php if (!empty($garconsLista)): ?>
										<?php foreach ($garconsLista as $g): ?>
											<?php $gid = (int) ($g['id'] ?? 0); ?>
											<option value="<?= $gid ?>" <?= $gid === $idUserAtual ? 'selected' : '' ?>><?= $e((string) ($g['nome'] ?? '')) ?></option>
										<?php endforeach; ?>
									<?php else: ?>
										<option value="0">Cadastre um Garçon</option>
									<?php endif; ?>
								</select>
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-3">
							<div class="form-group">
								<label for="pessoas">Pessoas</label>
								<input type="number" class="form-control" id="pessoas" name="pessoas" min="1" value="1" placeholder="Pessoas">
							</div>
						</div>
						<div class="col-md-9">
							<div class="form-group">
								<label for="obs">Observações</label>
								<input type="text" class="form-control" id="obs" name="obs" placeholder="Observações">
							</div>
						</div>
					</div>

					<input type="hidden" name="id" id="id_abertura">
					<input type="hidden" name="id_ab" id="id">

					<br>
					<small><div id="mensagem" align="center"></div></small>
				</div>

				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Salvar</button>
				</div>
			</form>
		</div>
	</div>
</div>

<!-- Modal Itens da Mesa -->
<div class="modal fade" id="modalItens" tabindex="-1" role="dialog" aria-labelledby="modalItensLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title">Mesa <span id="nome_da_mesa_itens"></span> <small><span id="obs_da_mesa_itens"></span></small></h4>
				<button id="btn-fechar-itens" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>

			<div class="modal-body">
				<div id="listar_carrinho"></div>
				<br>
				<small><div id="mensagem_itens" align="center"></div></small>
			</div>

			<div class="modal-footer">
				<form method="POST" action="<?= $e($url('index')) ?>" target="_blank">
					<input type="hidden" name="id_mesa" id="id_itens">
					<input type="hidden" name="id_abertura_mesa" id="id_abertura_mesa">
					<button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Adicionar Itens</button>
				</form>
			</div>
		</div>
	</div>
</div>

<!-- Modal Fechamento da Mesa -->
<div class="modal fade" id="modalFechamento" tabindex="-1" role="dialog" aria-labelledby="modalFechamentoLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title">Fechar Mesa <span id="nome_da_mesa_fechamento"></span></h4>
				<button id="btn-fechar-fechamento" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<form id="form_fechamento">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label for="garcon_fechamento">Garçon</label>
								<select class="form-control sel3" id="garcon_fechamento" name="garcon" style="width:100%;">
									<?php if (!empty($garconsLista)): ?>
										<?php foreach ($garconsLista as $g): ?>
											<option value="<?= (int) ($g['id'] ?? 0) ?>"><?= $e((string) ($g['nome'] ?? '')) ?></option>
										<?php endforeach; ?>
									<?php else: ?>
										<option value="0">Cadastre um Garçon</option>
									<?php endif; ?>
								</select>
							</div>
						</div>

						<div class="col-md-3">
							<div class="form-group">
								<label for="total_itens_fechamento">Total Itens</label>
								<input readonly type="text" class="form-control" id="total_itens_fechamento" name="total_itens">
							</div>
						</div>

						<div class="col-md-3">
							<div class="form-group">
								<label for="comissao_fechamento">Comissão R$</label>
								<input onkeyup="calcularFechamento()" type="text" class="form-control" id="comissao_fechamento" name="comissao">
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-3">
							<div class="form-group">
								<label for="couvert_fechamento">Couvert</label>
								<input onkeyup="calcularFechamento()" type="text" class="form-control" id="couvert_fechamento" name="couvert">
							</div>
						</div>

						<div class="col-md-3">
							<div class="form-group">
								<label for="subtotal_fechamento">Subtotal</label>
								<input type="text" class="form-control" id="subtotal_fechamento" name="subtotal">
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label for="forma_pgto">Forma de Pagamento</label>
								<select class="form-control" id="forma_pgto" name="forma_pgto">
									<?php if (!empty($formasPgtoLista)): ?>
										<?php foreach ($formasPgtoLista as $fp): ?>
											<option value="<?= $e((string) ($fp['nome'] ?? '')) ?>"><?= $e((string) ($fp['nome'] ?? '')) ?></option>
										<?php endforeach; ?>
									<?php else: ?>
										<option value="Dinheiro">Dinheiro</option>
									<?php endif; ?>
								</select>
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-12">
							<div class="form-group">
								<label for="obs_fechamento">Observações</label>
								<input type="text" class="form-control" id="obs_fechamento" name="obs" placeholder="Observações">
							</div>
						</div>
					</div>

					<input type="hidden" name="id" id="id_fechamento">
					<input type="hidden" name="id_ab" id="id_ab_fechamento">

					<br>
					<small><div id="mensagem_fechamento" align="center"></div></small>
				</div>

				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Fechar Mesa</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script type="text/javascript">var pag = "<?= $e($pag) ?>";</script>
<script src="<?= $e($asset('painel/js/ajax.js')) ?>"></script>

<script type="text/javascript">
	$(document).ready(function() {
		setInterval(listar, 60000);
		setInterval(function() {
			if ($('#modalItens').hasClass('in') || $('#modalItens').is(':visible')) {
				listarCarrinho();
			}
		}, 15000);

		$('.sel2').select2({ dropdownParent: $('#modalAbertura') });
		$('.sel3').select2({ dropdownParent: $('#modalFechamento') });
	});

	function listarCarrinho() {
		var id = $('#id_abertura_mesa').val();
		if (!id) {
			return;
		}
		$.ajax({
			url: painelEndpoint('listar-carrinho'),
			method: 'POST',
			data: { id: id },
			dataType: 'html',
			success: function(result) {
				$('#listar_carrinho').html(result);
				$('#mensagem_itens').text('');
			}
		});
	}

	function calcularFechamento() {
		var comissao = parseFloat(String($('#comissao_fechamento').val() || '0').replace(',', '.')) || 0;
		var couvert = parseFloat(String($('#couvert_fechamento').val() || '0').replace(',', '.')) || 0;
		var totalItens = parseFloat(String($('#total_itens_fechamento').val() || '0').replace(',', '.')) || 0;
		var subtotal = comissao + couvert + totalItens;
		$('#subtotal_fechamento').val(subtotal.toFixed(2));
	}

	$('#form_fechamento').submit(function(event) {
		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: painelEndpoint('fechamento'),
			type: 'POST',
			data: formData,
			success: function(mensagem) {
				$('#mensagem_fechamento').text('').removeClass();
				if (mensagem.trim() === 'Salvo com Sucesso') {
					$('#btn-fechar-fechamento').click();
					listar();
				} else {
					$('#mensagem_fechamento').addClass('text-danger').text(mensagem);
				}
			},
			cache: false,
			contentType: false,
			processData: false
		});
	});
</script>
