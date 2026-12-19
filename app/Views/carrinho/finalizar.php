<?php $partial('layouts/cabecalho'); ?>
<?php
$nomeCliente = (string) ($cliente['nome'] ?? '');
$telCliente = (string) ($cliente['telefone'] ?? '');
$rua = (string) ($cliente['rua'] ?? '');
$numero = (string) ($cliente['numero'] ?? '');
$bairroCliente = (string) ($cliente['bairro'] ?? '');
$complemento = (string) ($cliente['complemento'] ?? '');
$ehModoBalcao = !empty($modoBalcao);
$mesaAtual = (string) ($mesaPedido ?? '');
?>

<div class="main-container">

	<nav class="navbar bg-light fixed-top" style="box-shadow: 0px 3px 5px rgba(0, 0, 0, 0.20);">
		<div class="container-fluid">
			<a class="navbar-brand" href="<?= $e($url('')) ?>">
				<img src="<?= $e($asset('img/' . ($configSistema['logo_sistema'] ?? 'logo.png'))) ?>" alt="" width="30" height="30" class="d-inline-block align-text-top">
				Finalizar Pedido
			</a>

			<?php $partial('partials/icone-carrinho'); ?>

		</div>
	</nav>

	<div class="accordion" id="accordionExample" style="margin-top: 55px; margin-bottom: 130px; overflow: auto; height:100%; scrollbar-width: thin; z-index: 100">
		<div class="accordion-item">
			<h2 class="accordion-header" id="headingOne">
				<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
					1 - IDENTIFICAÇÃO
				</button>
			</h2>
			<div id="collapseOne" class="accordion-collapse collapse show" aria-labelledby="headingOne" data-bs-parent="#accordionExample">
				<div class="accordion-body" align="center">
					<img src="<?= $e($asset('img/user.png')) ?>" width="50px" height="50px" alt="">
					<?php if (!$ehModoBalcao): ?>
						<div class="nome_user">
							<input onclick="buscarNomeCheckout()" type="text" class="input" name="nome" id="nome" required value="<?= $e($nomeCliente) ?>" placeholder="Seu Nome" style="width:180px; text-align: center; border:0">
						</div>
						<input onkeyup="buscarNomeCheckout()" type="text" class="input telefone_user" name="telefone" id="telefone" required value="<?= $e($telCliente) ?>" placeholder="(00) 00000-0000" style="width:180px; text-align: center; border:0; margin-top: -15px">
					<?php else: ?>
						<div class="nome_user">
							<input type="text" class="input" id="nome" value="<?= $e($nomeCliente) ?>" placeholder="Nome Cliente" style="width:180px; text-align: center; border:0">
						</div>
						<select class="input telefone_user" name="mesa" id="mesa" style="width:120px; text-align: center; border:0; margin-top: -10px">
							<option value="0">Mesa</option>
							<?php foreach ($mesas ?? [] as $m): ?>
								<?php $nomeMesa = (string) ($m['nome'] ?? ''); ?>
								<option value="<?= $e($nomeMesa) ?>" <?= $mesaAtual === $nomeMesa ? 'selected' : '' ?>><?= $e($nomeMesa) ?></option>
							<?php endforeach; ?>
						</select>
						<input type="hidden" id="telefone" value="">
					<?php endif; ?>
					<hr>
					<div><b>Finalizar seu Pedido?</b></div>
					<hr>
					<div class="row">
						<div class="col-6">
							<a href="<?= $e($url('')) ?>" class="btn btn-danger botao_nao">NÃO</a>
						</div>
						<div class="col-6">
							<a class="btn btn-success botao_sim" onclick="avancarIdentificacao()">SIM</a>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="accordion-item">
			<h2 class="accordion-header" id="headingTwo">
				<button id="colapse-2" class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
					2 - MODO DE ENTREGA
				</button>
			</h2>
			<div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#accordionExample">
				<div class="accordion-body">
					<ul class="list-group form-check">
						<li onclick="retirar()" class="list-group-item d-flex justify-content-between align-items-center">
							Retirar no Local
							<input onchange="retirar()" class="form-check-input" type="radio" name="radio_retirar" id="radio_retirar">
						</li>
						<li onclick="local()" class="list-group-item d-flex justify-content-between align-items-center">
							Consumir no Local
							<input onchange="local()" class="form-check-input" type="radio" name="radio_local" id="radio_local">
						</li>
						<li onclick="entrega()" class="list-group-item d-flex justify-content-between align-items-center <?= !empty($esconderDelivery) ? 'ocultar' : '' ?>">
							Entrega Delivery
							<input onchange="entrega()" class="form-check-input" type="radio" name="radio_entrega" id="radio_entrega">
						</li>
					</ul>
				</div>
			</div>
		</div>

		<div class="accordion-item">
			<h2 class="accordion-header" id="headingThree">
				<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree" id="colapse-3">
					3 - ENDEREÇO OU UNIDADE DE RETIRADA
				</button>
			</h2>
			<div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordionExample">
				<div class="accordion-body">

					<div id="area-retirada">
						<a href="#" data-bs-toggle="collapse" data-bs-target="#collapse4" style="text-decoration: none; color:#000">
							<div>
								<b><span id="consumir-local">Endereço da nossa Loja </span></b><br>
								<?= $e($configSistema['endereco_sistema'] ?? '') ?>
								<i class="bi bi-check-lg"></i>
							</div>
						</a>
					</div>

					<?php
					$entregaDistancia = ((string) ($configSistema['entrega_distancia'] ?? 'Não')) === 'Sim';
					$chaveApiMaps = trim((string) ($configSistema['chave_api_maps'] ?? ''));
					$usaFreteDistancia = $entregaDistancia && $chaveApiMaps !== '';
					$cepCliente = (string) ($cliente['cep'] ?? '');
					$cidadeCliente = (string) ($cliente['cidade'] ?? '');
					?>
					<div id="area-endereco">
						<?php if ($usaFreteDistancia): ?>
						<div class="row">
							<div class="col-4">
								<div class="group">
									<input type="text" class="input" name="cep" id="cep" value="<?= $e($cepCliente) ?>" required onblur="calcularFreteDistancia()">
									<span class="highlight"></span>
									<span class="bar"></span>
									<label class="label">CEP*</label>
								</div>
							</div>
						</div>
						<?php endif; ?>

						<div class="row">
							<div class="col-7">
								<div class="group">
									<input type="text" class="input" name="rua" id="rua" value="<?= $e($rua) ?>" required>
									<span class="highlight"></span>
									<span class="bar"></span>
									<label class="label">Rua*</label>
								</div>
							</div>

							<div class="col-2 d-flex align-items-center justify-content-center">
								<button type="button" onclick="localizacao()" class="btn btn-sm btn-outline-primary" title="Usar minha localização atual">
									<i class="bi bi-geo-alt"></i>
								</button>
							</div>

							<div class="col-3">
								<div class="group">
									<input type="text" class="input" name="numero" id="numero" value="<?= $e($numero) ?>" required>
									<span class="highlight"></span>
									<span class="bar"></span>
									<label class="label">Número*</label>
								</div>
							</div>
						</div>

						<div class="row">
							<div class="col-5">
								<div class="group">
									<input type="text" class="input" name="complemento" id="complemento" value="<?= $e($complemento) ?>" required>
									<span class="highlight"></span>
									<span class="bar"></span>
									<label class="label">Complemento</label>
								</div>
							</div>

							<?php if (!$usaFreteDistancia): ?>
							<div class="col-7">
								<div class="group">
									<select class="input" name="bairro" id="bairro" required style="background: transparent;" onchange="calcularFrete()">
										<option value="">Selecione um Bairro</option>
										<?php if (!empty($bairros)): ?>
											<?php foreach ($bairros as $b): ?>
												<?php
												$nomeBairro = (string) ($b['nome'] ?? '');
												$valorBairro = (float) ($b['valor'] ?? 0);
												$valorBairroF = 'R$ ' . number_format($valorBairro, 2, ',', '.');
												$selected = $nomeBairro === $bairroCliente ? 'selected' : '';
												?>
												<option value="<?= $e($nomeBairro) ?>" <?= $selected ?>><?= $e($nomeBairro) ?> - <?= $e($valorBairroF) ?></option>
											<?php endforeach; ?>
										<?php else: ?>
											<option value="">Cadastre um Bairro</option>
										<?php endif; ?>
									</select>
									<span class="highlight"></span>
									<span class="bar"></span>
								</div>
							</div>
							<?php else: ?>
							<div class="col-7">
								<div class="group">
									<input type="text" class="input" name="bairro" id="bairro" value="<?= $e($bairroCliente) ?>" required>
									<span class="highlight"></span>
									<span class="bar"></span>
									<label class="label">Bairro*</label>
								</div>
							</div>
							<div class="col-12">
								<div class="group">
									<input type="text" class="input" name="cidade" id="cidade" value="<?= $e($cidadeCliente) ?>">
									<span class="highlight"></span>
									<span class="bar"></span>
									<label class="label">Cidade*</label>
								</div>
							</div>
							<?php endif; ?>

							<div align="center" class="avancar-pgto"><a href="#" data-bs-toggle="collapse" data-bs-target="#collapse4">Avançar para Pagamento</a></div>
						</div>
					</div>

				</div>
			</div>
		</div>

		<div class="accordion-item">
			<h2 class="accordion-header" id="heading4">
				<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse4" aria-expanded="false" aria-controls="collapse4">
					4 - PAGAMENTO
				</button>
			</h2>
			<div id="collapse4" class="accordion-collapse collapse" aria-labelledby="heading4" data-bs-parent="#accordionExample">
				<div class="accordion-body">

					<div class="row">
						<div class="col-3 form-check">
							<small>Pix
								<input onchange="pix()" class="form-check-input" type="radio" name="radio_pix" id="radio_pix">
							</small>
						</div>

						<div class="col-3 form-check">
							<small>Dinheiro
								<input onchange="dinheiro()" class="form-check-input" type="radio" name="radio_dinheiro" id="radio_dinheiro">
							</small>
						</div>

						<div class="col-3 form-check">
							<small>Crédito
								<input onchange="credito()" class="form-check-input" type="radio" name="radio_credito" id="radio_credito">
							</small>
						</div>

						<div class="col-3 form-check">
							<small>Débito
								<input onchange="debito()" class="form-check-input" type="radio" name="radio_debito" id="radio_debito">
							</small>
						</div>
					</div>

					<div id="pagar_pix" style="margin-top: 15px">
						<div id="listar_pix"></div>
					</div>

					<div id="pagar_dinheiro" style="margin-top: 15px">
						<b>Dinheiro na Entrega </b><br>
						<div class="row">
							<div class="col-5">
								<small>Precisa de Troco?</small>
							</div>
							<div class="col-7" style="margin-top: -13px">
								<div class="group">
									<input type="number" step="0.01" class="input" name="troco" id="troco">
									<span class="highlight"></span>
									<span class="bar"></span>
									<label class="label">Vou precisar de troco para</label>
								</div>
							</div>
						</div>
					</div>

					<div id="pagar_credito" style="margin-top: 15px">
						<b>Pagar com Cartão de Crédito </b><br>
						<small>O Pagamento será efetuado no ato da entrega com cartão de crédito</small>
					</div>

					<div id="pagar_debito" style="margin-top: 15px">
						<b>Pagar com Cartão de Débito </b><br>
						<small>O Pagamento será efetuado no ato da entrega com cartão de débito</small>
					</div>

				</div>

				<?php if (!empty($pedidoBalcaoSessao)): ?>
					<div class="mx-4 mt-3">
						<label class="form-label small fw-bold mb-1">Situação do Pagamento (Balcão)</label>
						<select class="form-select form-select-sm" name="esta_pago" id="esta_pago">
							<option value="Não">Não está Pago</option>
							<option value="Sim">Já está Pago</option>
						</select>
					</div>
				<?php else: ?>
					<input type="hidden" id="esta_pago" name="esta_pago" value="Não">
				<?php endif; ?>

				<div class="group mt-4 mx-4" id="area-obs">
					<input type="text" class="input" name="obs" id="obs" value="">
					<span class="highlight"></span>
					<span class="bar"></span>
					<label class="label">Observações do Pedido</label>
				</div>

				<div class="row mt-3 mx-3 mb-3" id="area-cupom">
					<div class="col-8">
						<input type="text" class="form-control form-control-sm" id="cupom" name="cupom" placeholder="Código do Cupom">
					</div>
					<div class="col-4">
						<button type="button" onclick="aplicarCupom()" class="btn btn-sm btn-outline-primary w-100">Aplicar</button>
					</div>
				</div>
			</div>
		</div>
	</div>

</div>

<input type="hidden" id="entrega">
<input type="hidden" id="pagamento">
<input type="hidden" id="taxa-entrega-input" value="0">
<input type="hidden" id="cupom-valor-input" value="0">

<div class="total-finalizar">
	<div class="total-pedido">
		<span id="area-taxa">
			<span class="previsao_entrega">Taxa de Entrega: <span class="text-danger">R$ <span id="taxa-entrega"><?= $e($taxaEntregaFormatada) ?></span></span></span>
			<span class="previsao_entrega mx-2">Previsão <?= (int) ($configSistema['previsao_entrega'] ?? 50) ?> Minutos</span>
		</span>
		<br>
		<div id="desconto_div" style="display:none; font-size:13px; color:#198754;">
			<span><b>Desconto do Cupom</b></span>
			<span class="direita"><b>- R$ <span id="total_cupom">0,00</span></b></span>
		</div>
		<big>
			<span><b>TOTAL À PAGAR</b></span>
			<span class="direita"> <b>R$ <span id="total-carrinho-finalizar"><?= $e($totalCarrinhoFormatado) ?></span></b></span>
		</big>
	</div>

	<div class="d-grid gap-2 mt-4 abaixo">
		<a href="#" id="botao_finalizar" onclick="return finalizarPedido()" class="btn btn-primary botao-carrinho">Concluir Pedido</a>
		<div align="center" id="div_img" style="display:none"><img src="<?= $e($asset('img/loading.gif')) ?>" width="100%" height="40px" alt="Carregando..."></div>
	</div>
</div>


<script type="text/javascript">
	var totalCompraBase = <?= $json((float) $totalCarrinho) ?>;
	var pedidoMinimoLoja = <?= $json((float) ($configSistema['pedido_minimo'] ?? 0)) ?>;
	var statusWhatsappLoja = <?= $json((string) ($configSistema['status_whatsapp'] ?? 'Sim')) ?>;
	var whatsappSistema = <?= $json((string) ($configSistema['whatsapp_sistema'] ?? '')) ?>;
	var nomeClientePedido = <?= $json($nomeCliente) ?>;
	var urlCalcularFrete = <?= $json($url('loja/frete/calcular')) ?>;
	var urlGerarPix = <?= $json($url('loja/pix/gerar')) ?>;
	var urlInserirPedido = <?= $json($url('loja/pedido/inserir')) ?>;
	var urlHomeFinalizar = <?= $json($url('')) ?>;
	var urlPedidoBase = <?= $json($url('pedido/')) ?>;
	var urlComprovanteCliente = <?= $json($url('sistema/painel/rel/comprovante2')) ?>;
	var urlNovoPedidoPainel = <?= $json($url('sistema/painel?pagina=novo_pedido')) ?>;
	var abrirComprovanteLoja = <?= $json((string) ($configSistema['abrir_comprovante'] ?? 'Não')) ?>;
	var modoBalcaoFinalizar = <?= $json(!empty($modoBalcao)) ?>;
	var pedidoBalcaoSessao = <?= $json(!empty($pedidoBalcaoSessao)) ?>;

	$(document).ready(function() {
		if (!pedidoBalcaoSessao) {
			try {
				if (!$('#nome').val() && localStorage.nome_cli_del) {
					$('#nome').val(localStorage.nome_cli_del);
				}
				if (!$('#telefone').val() && localStorage.telefone_cli_del) {
					$('#telefone').val(localStorage.telefone_cli_del);
				}
			} catch (e) {}
		}

		document.getElementById('area-endereco').style.display = "none";
		document.getElementById('area-obs').style.display = "none";
		document.getElementById('area-taxa').style.display = "none";

		document.getElementById('pagar_pix').style.display = "none";
		document.getElementById('pagar_debito').style.display = "none";
		document.getElementById('pagar_credito').style.display = "none";
		document.getElementById('pagar_dinheiro').style.display = "none";
	});

	function retirar() {
		document.getElementById('radio_retirar').checked = true;
		document.getElementById('radio_local').checked = false;
		document.getElementById('radio_entrega').checked = false;
		$('#colapse-3').click();
		$('#entrega').val('Retirar');
		$('#consumir-local').text('Endereço de Retirada');

		document.getElementById('area-retirada').style.display = "block";
		document.getElementById('area-endereco').style.display = "none";
		document.getElementById('area-taxa').style.display = "none";
		calcularFrete();
	}

	function local() {
		document.getElementById('radio_retirar').checked = false;
		document.getElementById('radio_local').checked = true;
		document.getElementById('radio_entrega').checked = false;
		$('#colapse-3').click();
		$('#entrega').val('Consumir Local');
		$('#consumir-local').text('Endereço da nossa unidade');

		document.getElementById('area-retirada').style.display = "block";
		document.getElementById('area-endereco').style.display = "none";
		document.getElementById('area-taxa').style.display = "none";
		calcularFrete();
	}

	function entrega() {
		document.getElementById('radio_retirar').checked = false;
		document.getElementById('radio_local').checked = false;
		document.getElementById('radio_entrega').checked = true;
		$('#colapse-3').click();
		$('#entrega').val('Delivery');

		document.getElementById('area-retirada').style.display = "none";
		document.getElementById('area-endereco').style.display = "block";
		document.getElementById('area-taxa').style.display = "inline-block";
		calcularFrete();
	}

	function pix() {
		var taxaEntregaPix = $('#entrega').val() === 'Delivery' ? parseValorBr($('#taxa-entrega-input').val()) : 0;
		var cupomPix = parseFloat($('#cupom-valor-input').val() || '0') || 0;
		var valorPix = Math.max(0, parseFloat(totalCompraBase) + taxaEntregaPix - cupomPix).toFixed(2);

		$.ajax({
			url: urlGerarPix,
			method: 'POST',
			data: { valor: valorPix },
			dataType: 'html',
			success: function(result) {
				$('#listar_pix').html(result);
			}
		});

		document.getElementById('radio_credito').checked = false;
		document.getElementById('radio_debito').checked = false;
		document.getElementById('radio_dinheiro').checked = false;
		$('#pagamento').val('Pix');

		document.getElementById('pagar_pix').style.display = "block";
		document.getElementById('pagar_debito').style.display = "none";
		document.getElementById('pagar_credito').style.display = "none";
		document.getElementById('pagar_dinheiro').style.display = "none";
		document.getElementById('area-obs').style.display = "block";
	}

	function copiar() {
		var el = document.querySelector("#chave_pix_copia");
		if (!el) {
			return;
		}
		el.select();
		el.setSelectionRange(0, 99999);
		document.execCommand("copy");
		$("#chave_pix_copia").hide();
		alert('Chave Pix Copiada! Use a opção Copie e Cole para Pagar');
	}

	function dinheiro() {
		document.getElementById('radio_credito').checked = false;
		document.getElementById('radio_debito').checked = false;
		document.getElementById('radio_pix').checked = false;
		$('#pagamento').val('Dinheiro');

		document.getElementById('pagar_pix').style.display = "none";
		document.getElementById('pagar_debito').style.display = "none";
		document.getElementById('pagar_credito').style.display = "none";
		document.getElementById('pagar_dinheiro').style.display = "block";
		document.getElementById('area-obs').style.display = "block";
	}

	function debito() {
		document.getElementById('radio_credito').checked = false;
		document.getElementById('radio_pix').checked = false;
		document.getElementById('radio_dinheiro').checked = false;
		$('#pagamento').val('Cartão de Débito');

		document.getElementById('pagar_pix').style.display = "none";
		document.getElementById('pagar_debito').style.display = "block";
		document.getElementById('pagar_credito').style.display = "none";
		document.getElementById('pagar_dinheiro').style.display = "none";
		document.getElementById('area-obs').style.display = "block";
	}

	function credito() {
		document.getElementById('radio_pix').checked = false;
		document.getElementById('radio_debito').checked = false;
		document.getElementById('radio_dinheiro').checked = false;
		$('#pagamento').val('Cartão de Crédito');

		document.getElementById('pagar_pix').style.display = "none";
		document.getElementById('pagar_debito').style.display = "none";
		document.getElementById('pagar_credito').style.display = "block";
		document.getElementById('pagar_dinheiro').style.display = "none";
		document.getElementById('area-obs').style.display = "block";
	}

	function parseValorBr(valor) {
		var limpo = String(valor || '0').replace(/\./g, '').replace(',', '.');
		var num = parseFloat(limpo);
		return isNaN(num) ? 0 : num;
	}

	function finalizarPedido() {
		var pagamento = $('#pagamento').val();
		var entrega = $('#entrega').val();
		var rua = $('#rua').val().trim();
		var numero = $('#numero').val().trim();
		var complemento = $('#complemento').val().trim();
		var bairro = $('#bairro').val();
		var troco = $('#troco').val().trim();
		var obs = $('#obs').val().trim();
		var nomeClienteForm = ($('#nome').val() || '').trim();
		var telClienteForm = ($('#telefone').val() || '').trim();
		var mesaForm = ($('#mesa').val() || '').trim();
		var cupomValor = parseFloat($('#cupom-valor-input').val() || '0') || 0;
		var taxaEntrega = parseValorBr($('#taxa-entrega-input').val());
		var codigoPix = ($('#codigo_pix').val() || '').trim();
		var cep = ($('#cep').val() || '').trim();
		var cidade = ($('#cidade').val() || '').trim();
		var estaPago = ($('#esta_pago').val() || 'Não').trim();

		if (!pedidoBalcaoSessao) {
			try {
				if (nomeClienteForm !== '') { localStorage.nome_cli_del = nomeClienteForm; }
				if (telClienteForm !== '') { localStorage.telefone_cli_del = telClienteForm; }
			} catch (e) {}
		}

		if (pedidoMinimoLoja > 0 && parseFloat(totalCompraBase) < parseFloat(pedidoMinimoLoja)) {
			alert('Seu pedido precisa ser superior a R$ ' + parseFloat(pedidoMinimoLoja).toFixed(2).replace('.', ','));
			return false;
		}

		var dataAtual = new Date();
		var horas = String(dataAtual.getHours()).padStart(2, '0');
		var minutos = String(dataAtual.getMinutes()).padStart(2, '0');
		var hora = horas + ':' + minutos;

		if (entrega === "") {
			alert('Selecione uma forma de entrega');
			$('#colapse-2').click();
			return false;
		}

		if (entrega === "Delivery" && rua === "") {
			alert('Preencha o Campo Rua');
			$('#colapse-3').click();
			return false;
		}

		if (entrega === "Delivery" && numero === "") {
			alert('Preencha o Campo Número');
			$('#colapse-3').click();
			return false;
		}

		if (entrega === "Delivery" && bairro === "") {
			alert('Escolha um Bairro');
			$('#colapse-3').click();
			return false;
		}

		if (pagamento === "") {
			alert('Selecione uma forma de pagamento');
			return false;
		}

		var totalCompraFinal = Math.max(0, parseFloat(totalCompraBase) + (entrega === "Delivery" ? taxaEntrega : 0) - cupomValor);
		var totalCompraFinalF = totalCompraFinal.toFixed(2);

		if (pagamento === "Dinheiro" && troco !== "" && parseFloat(troco) < totalCompraFinal) {
			alert('Digite um valor acima do total da compra!');
			return false;
		}

		$('#botao_finalizar').hide();
		$('#div_img').show();

		$.ajax({
			url: urlInserirPedido,
			method: 'POST',
			data: {
				pagamento: pagamento,
				entrega: entrega,
				rua: rua,
				numero: numero,
				bairro: bairro,
				complemento: complemento,
				troco: troco,
				obs: obs,
				nome_cliente: nomeClienteForm,
				tel_cliente: telClienteForm,
				mesa: mesaForm,
				cupom: cupomValor,
				codigo_pix: codigoPix,
				cep: cep,
				cidade: cidade,
				taxa_entrega: taxaEntrega,
				esta_pago: estaPago
			},
			dataType: "text",
			success: function(result) {
				$('#botao_finalizar').show();
				$('#div_img').hide();
				var resposta = result.trim();

				if (resposta === '0') {
					alert('Sem Itens no Carrinho!');
					window.location = urlHomeFinalizar;
					return;
				}
				if (resposta === 'Pagamento nao realizado!!') {
					alert('Realize o Pagamento antes de Prosseguir!!');
					return;
				}

				var partes = resposta.split('*');
				var horaPrevista = (partes[0] || '').trim();
				var idPedido = (partes[2] || '').trim();

				alert('Pedido Finalizado!');

				if (statusWhatsappLoja === 'Sim' && whatsappSistema !== '') {
					var a = document.createElement('a');
					a.href = 'http://api.whatsapp.com/send?1=pt_BR&phone=' + encodeURIComponent(whatsappSistema)
						+ '&text=' + encodeURIComponent(
							'*Novo Pedido*\nHora: *' + hora
							+ '*\nTotal: R$ *' + totalCompraFinalF
							+ '*\nEntrega: *' + entrega
							+ '*\nPagamento: *' + pagamento
							+ '*\nCliente: *' + (nomeClienteForm || nomeClientePedido)
							+ '*\nPrevisão de Entrega: *' + horaPrevista + '*'
						);
					a.click();
				}

				if (pedidoBalcaoSessao) {
					window.close();
					setTimeout(function() {
						window.location = urlNovoPedidoPainel;
					}, 300);
				} else if (modoBalcaoFinalizar) {
					window.location = urlNovoPedidoPainel;
				} else if (idPedido !== '') {
					if (abrirComprovanteLoja === 'Sim') {
						window.open(urlComprovanteCliente + '?id=' + encodeURIComponent(idPedido) + '&enviar=sim', '_blank');
					}
					window.location = urlPedidoBase + encodeURIComponent(idPedido);
				} else {
					window.location = urlHomeFinalizar;
				}
			}
		});

		return false;
	}

	function avancarIdentificacao() {
		var nome = ($('#nome').val() || '').trim();
		var tel = ($('#telefone').val() || '').trim();
		var mesa = ($('#mesa').val() || '').trim();
		var modoBalcaoCheckout = <?= $json($ehModoBalcao) ?>;

		if (!modoBalcaoCheckout && !pedidoBalcaoSessao && tel === '') {
			alert('Preencha o Telefone!');
			$('#telefone').focus();
			return false;
		}
		if (!modoBalcaoCheckout && !pedidoBalcaoSessao && nome === '') {
			alert('Preencha o Nome!');
			$('#nome').focus();
			return false;
		}
		if (modoBalcaoCheckout && !pedidoBalcaoSessao && (mesa === '' || mesa === '0') && nome === '') {
			alert('Selecione uma Mesa ou informe o Nome!');
			return false;
		}
		$('#colapse-2').click();
		return false;
	}

	function localizacao() {
		if (!navigator.geolocation) {
			alert('Geolocalização não suportada pelo navegador.');
			return;
		}
		navigator.geolocation.getCurrentPosition(function(pos) {
			var lat = pos.coords.latitude;
			var lon = pos.coords.longitude;
			fetch('https://nominatim.openstreetmap.org/reverse?format=json&lat=' + encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lon))
				.then(function(r) { return r.json(); })
				.then(function(data) {
					var addr = (data && data.address) ? data.address : {};
					var ruaGeo = addr.road || addr.pedestrian || addr.residential || '';
					var bairroGeo = addr.suburb || addr.neighbourhood || addr.quarter || '';
					var cidadeGeo = addr.city || addr.town || addr.village || '';
					var cepGeo = addr.postcode || '';
					if (ruaGeo) { $('#rua').val(ruaGeo); }
					if (cepGeo && $('#cep').length) { $('#cep').val(cepGeo); }
					if (cidadeGeo && $('#cidade').length) { $('#cidade').val(cidadeGeo); }
					if (bairroGeo) {
						if ($('#bairro').is('select')) {
							$('#bairro option').each(function() {
								if ($(this).val().toLowerCase() === bairroGeo.toLowerCase()) {
									$('#bairro').val($(this).val()).change();
								}
							});
						} else {
							$('#bairro').val(bairroGeo);
						}
					}
					if (typeof calcularFreteDistancia === 'function' && $('#cep').length) {
						calcularFreteDistancia();
					}
				})
				.catch(function() {
					alert('Não foi possível obter o endereço pela localização.');
				});
		}, function() {
			alert('Permissão de localização negada ou indisponível.');
		});
	}

	function buscarNomeCheckout() {
		var tel = ($('#telefone').val() || '').trim();
		if (tel === '') {
			return;
		}
		$.ajax({
			url: <?= $json($url('loja/clientes/buscar-nome')) ?>,
			method: 'POST',
			data: { tel: tel },
			dataType: 'text',
			success: function(result) {
				var partes = result.split('**');
				if (partes[0] && partes[0].trim() !== '') {
					$('#nome').val(partes[0].trim());
				}
				if (partes[1]) { $('#rua').val(partes[1]); }
				if (partes[2]) { $('#numero').val(partes[2]); }
				if (partes[3]) { $('#bairro').val(partes[3]).change(); }
				if (partes[4]) { $('#complemento').val(partes[4]); }
				if (partes[8] && $('#cep').length) { $('#cep').val(partes[8]); }
				if (partes[9] && $('#cidade').length) { $('#cidade').val(partes[9]); }
			}
		});
	}

	function aplicarCupom() {
		var codigo = ($('#cupom').val() || '').trim();
		if (codigo === '') {
			alert('Digite o código do cupom!');
			return;
		}
		var entregaAtual = $('#entrega').val();
		var taxaAtual = entregaAtual === 'Delivery' ? parseValorBr($('#taxa-entrega-input').val()) : 0;
		var totalAtual = parseFloat(totalCompraBase) + taxaAtual;

		$.ajax({
			url: <?= $json($url('loja/cupom/aplicar')) ?>,
			method: 'POST',
			data: { codigo_cupom: codigo, total_final: totalAtual },
			dataType: 'text',
			success: function(result) {
				var partes = result.trim().split('**');
				if (partes[0] === '0') {
					alert('Código do Cupom Inválido');
				} else if (partes[0] === '1') {
					alert('Este cupom está vencido!');
				} else if (partes[0] === '2') {
					alert('Este cupom não é mais válido!');
				} else if (partes[0] === '3') {
					alert('Este cupom só é válido para compras acima de R$ ' + (partes[1] || '0,00'));
				} else {
					$('#total-carrinho-finalizar').text(partes[0]);
					$('#cupom-valor-input').val(partes[1] || '0');
					$('#total_cupom').text(partes[2] || partes[1] || '0,00');
					$('#desconto_div').show();
					$('#area-cupom').hide();
					alert('Cupom Inserido!');
				}
			}
		});
	}

	function calcularFrete() {
		var bairro = $('#bairro').val();
		var entrega = $('#entrega').val();

		$.ajax({
			url: urlCalcularFrete,
			method: 'POST',
			data: {
				bairro: bairro,
				total_compra: totalCompraBase,
				entrega: entrega
			},
			dataType: "text",
			success: function(result) {
				var split = result.split("-");
				$('#taxa-entrega').text(split[0] || '0,00');
				$('#total-carrinho-finalizar').text(split[1] || '0,00');
				$('#taxa-entrega-input').val(split[0] || '0,00');
			}
		});
	}
	var restaurantCoords = {
		latitude: parseFloat(<?= $json((string) ($configSistema['latitude_rest'] ?? '0')) ?>) || 0,
		longitude: parseFloat(<?= $json((string) ($configSistema['longitude_rest'] ?? '0')) ?>) || 0
	};
	var chaveApiMapsLoja = <?= $json((string) ($configSistema['chave_api_maps'] ?? '')) ?>;
	var distanciaMaxKmLoja = <?= $json((int) ($configSistema['distancia_entrega_km'] ?? 0)) ?>;
	var valorKmLoja = <?= $json((int) ($configSistema['valor_km'] ?? 0)) ?>;

	(function() {
		var cepInput = document.getElementById('cep');
		if (cepInput) {
			cepInput.addEventListener('input', function(event) {
				var cepVal = event.target.value.replace(/\D/g, '');
				if (cepVal.length === 8) {
					fetchAddressData(cepVal);
				}
			});
		}
	})();

	function fetchAddressData(cep) {
		fetch('https://viacep.com.br/ws/' + cep + '/json/')
			.then(function(response) { return response.json(); })
			.then(function(data) {
				if (!data.erro) {
					$('#rua').val(data.logradouro || '');
					$('#bairro').val(data.bairro || '');
					if ($('#cidade').length) { $('#cidade').val(data.localidade || ''); }
					$('#numero').focus();
				}
			})
			.catch(function(err) { console.error(err); });
	}

	function calcularFreteDistancia() {
		var cep = ($('#cep').val() || '').trim();
		if (cep === '' || chaveApiMapsLoja === '') {
			return;
		}
		var encodedAddress = encodeURIComponent(
			($('#rua').val() || '') + ', ' + ($('#numero').val() || '') + ', ' +
			($('#bairro').val() || '') + ', ' + ($('#cidade').val() || '') + ', ' + ($('#complemento').val() || '')
		);
		fetch('https://maps.googleapis.com/maps/api/geocode/json?address=' + encodedAddress + '&key=' + encodeURIComponent(chaveApiMapsLoja))
			.then(function(response) { return response.json(); })
			.then(function(data) {
				if (data.status === 'OK' && data.results && data.results.length > 0) {
					var deliveryCoords = {
						latitude: data.results[0].geometry.location.lat,
						longitude: data.results[0].geometry.location.lng
					};
					var distance = calculateDistance(restaurantCoords, deliveryCoords);
					if (distanciaMaxKmLoja <= 0 || distance <= distanciaMaxKmLoja) {
						var kmValor = valorKmLoja > 0 ? valorKmLoja : 1;
						var deliveryCost = Math.ceil(distance) * kmValor;
						$('#taxa-entrega').text(deliveryCost.toFixed(2).replace('.', ','));
						$('#taxa-entrega-input').val(deliveryCost.toFixed(2));
						var totalFinal = parseFloat(totalCompraBase) + deliveryCost;
						$('#total-carrinho-finalizar').text(totalFinal.toLocaleString('pt-br', { minimumFractionDigits: 2 }));
					} else {
						alert('Endereço fora da área de entrega.');
					}
				} else {
					alert('Endereço inválido ou Chave API Inexistente.');
				}
			})
			.catch(function(err) { console.error(err); });
	}

	function calculateDistance(coord1, coord2) {
		var toRad = function(deg) { return deg * (Math.PI / 180); };
		var lat1 = toRad(coord1.latitude), lon1 = toRad(coord1.longitude);
		var lat2 = toRad(coord2.latitude), lon2 = toRad(coord2.longitude);
		var R = 6371;
		var dLat = lat2 - lat1, dLon = lon2 - lon1;
		var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
			Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
		return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
	}
</script>

</body>
</html>
