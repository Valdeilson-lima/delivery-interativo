<?php
$pag = 'novo_pedido';
$garconsLista = is_array($garcons ?? null) ? $garcons : [];
$gerentesLista = is_array($gerentes ?? null) ? $gerentes : [];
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
					<input type="hidden" name="pedido_balcao" value="">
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

						<div class="col-md-2">
							<div class="form-group">
								<label for="total_valor_fechamento" title="Valor Adiantado">AV</label>
								<input style="color:red;" readonly type="text" class="form-control" id="total_valor_fechamento" name="total_valor_fechamento" value="0.00">
							</div>
						</div>

						<div class="col-md-3">
							<div class="form-group">
								<label for="subtotal_fechamento">Subtotal</label>
								<input type="text" class="form-control" id="subtotal_fechamento" name="subtotal">
							</div>
						</div>

						<div class="col-md-4">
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

<!-- Modal Adiantamento de Valores (Módulo 17) -->
<div class="modal fade" id="modalValores" tabindex="-1" role="dialog" aria-labelledby="modalValoresLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title">Lançar Valor - Mesa <span id="nome_valor"></span></h4>
				<button id="btn-fechar-valor" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<form id="form-valor" method="post">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-5">
							<div class="form-group">
								<label for="nome_ad">Nome</label>
								<input class="form-control" type="text" name="nome" id="nome_ad" placeholder="Nome / Descrição">
							</div>
						</div>
						<div class="col-md-3">
							<div class="form-group">
								<label for="valor_ad">Valor</label>
								<input class="form-control" type="text" name="valor" id="valor_ad" placeholder="0,00" required>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label for="forma_pgto_ad">Forma Pgto</label>
								<select class="form-control" name="forma_pgto" id="forma_pgto_ad">
									<?php if (!empty($formasPgtoLista)): ?>
										<?php foreach ($formasPgtoLista as $fpAd): ?>
											<?php $nomeFpAd = (string) ($fpAd['nome'] ?? ''); ?>
											<option value="<?= $e($nomeFpAd) ?>"><?= $e($nomeFpAd) ?></option>
										<?php endforeach; ?>
									<?php else: ?>
										<option value="Dinheiro">Dinheiro</option>
									<?php endif; ?>
								</select>
							</div>
						</div>
					</div>
					<div class="row" style="margin-bottom: 10px;">
						<div class="col-md-12 text-right">
							<button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Inserir Adiantamento</button>
						</div>
					</div>

					<hr>
					<small><div id="listar-valor"></div></small>
					<br>
					<small><div align="center" id="mensagem-valor"></div></small>

					<input type="hidden" name="id" id="id_valor">
				</div>
			</form>
		</div>
	</div>
</div>

<!-- Modal Excluir Item com Senha do Gerente (Módulo 17) -->
<div class="modal fade" id="modalExcluir" tabindex="-1" role="dialog" aria-labelledby="modalExcluirLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title">Excluir Registro - <span id="nome_modal"></span></h4>
				<button id="btn-fechar-excluir" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<div class="row">
					<div class="col-md-7">
						<label for="gerente">Gerente</label>
						<select class="form-control sel40" id="gerente" name="gerente" style="width:100%;">
							<option value="">Selecione um Gerente</option>
							<?php foreach ($gerentesLista as $ger): ?>
								<option value="<?= (int) ($ger['id'] ?? 0) ?>"><?= $e((string) ($ger['nome'] ?? '')) ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col-md-3" style="padding:0 5px">
						<div class="form-group">
							<label for="senha_gerente">Senha</label>
							<input type="password" class="form-control" id="senha_gerente" name="senha" placeholder="Senha">
						</div>
					</div>
					<div class="col-md-2" style="margin-top: 23px">
						<button type="button" class="btn btn-primary" onclick="confirmarExclusaoItemMesa()">Ok</button>
					</div>
				</div>

				<br>
				<small><div align="center" id="mensagem-excluir-modal"></div></small>
				<input type="hidden" name="id_car_excluir" id="id_car_excluir">
			</div>
		</div>
	</div>
</div>

<script type="text/javascript">var pag = "<?= $e($pag) ?>";</script>
<script src="<?= $e($asset('painel/js/ajax.js')) ?>"></script>

<script type="text/javascript">
	$(document).ready(function() {
		setInterval(listar, 20000);
		setInterval(function() {
			if ($('#modalItens').hasClass('in') || $('#modalItens').is(':visible')) {
				listarCarrinho();
			}
		}, 20000);

		$('.sel2').select2({ dropdownParent: $('#modalAbertura') });
		$('.sel3').select2({ dropdownParent: $('#modalFechamento') });
		$('.sel40').select2({ dropdownParent: $('#modalExcluir') });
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

	function listarValores() {
		var id = $('#id_valor').val();
		if (!id) {
			return;
		}
		$.ajax({
			url: painelEndpoint('listar-valores'),
			method: 'POST',
			data: { id: id },
			dataType: 'html',
			success: function(result) {
				$('#listar-valor').html(result);
			}
		});
	}

	function calcularFechamento() {
		var comissao = parseFloat(String($('#comissao_fechamento').val() || '0').replace(',', '.')) || 0;
		var couvert = parseFloat(String($('#couvert_fechamento').val() || '0').replace(',', '.')) || 0;
		var totalItens = parseFloat(String($('#total_itens_fechamento').val() || '0').replace(',', '.')) || 0;
		var totalValor = parseFloat(String($('#total_valor_fechamento').val() || '0').replace(',', '.')) || 0;
		var subtotal = Math.max(0, comissao + couvert + totalItens - totalValor);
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

	$('#form-valor').submit(function(event) {
		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: painelEndpoint('salvar-valor'),
			type: 'POST',
			data: formData,
			success: function(mensagem) {
				$('#mensagem-valor').text('').removeClass();
				if (mensagem.trim() === 'Salvo com Sucesso') {
					$('#nome_ad').val('');
					$('#valor_ad').val('');
					listarValores();
					listar();
				} else {
					$('#mensagem-valor').addClass('text-danger').text(mensagem);
				}
			},
			cache: false,
			contentType: false,
			processData: false
		});
	});

	function confirmarExclusaoItemMesa() {
		var id = $('#id_car_excluir').val();
		var gerente = $('#gerente').val();
		var senha = $('#senha_gerente').val();

		if (!gerente || !senha) {
			alert('Selecione um Gerente e preencha a senha!');
			return;
		}

		$.ajax({
			url: painelEndpoint('excluir-carrinho'),
			method: 'POST',
			data: { id: id, gerente: gerente, senha: senha },
			dataType: 'text',
			success: function(mensagem) {
				$('#mensagem-excluir-modal').text('').removeClass();
				if (mensagem.trim() === 'Excluído com Sucesso') {
					$('#btn-fechar-excluir').click();
					$('#senha_gerente').val('');
					listar();
					listarCarrinho();
				} else {
					$('#mensagem-excluir-modal').addClass('text-danger').text(mensagem);
				}
			}
		});
	}
</script>
