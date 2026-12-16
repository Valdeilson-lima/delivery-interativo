<?php $partial('layouts/cabecalho'); ?>
<?php
$produtoId = (int) ($produto['id'] ?? 0);
$saboresAtual = (int) ($sabores ?? 0);
$textoSaborAtual = (string) ($textoSabor ?? '');
$querySabor = $saboresAtual > 0 ? '?sabores=' . $saboresAtual : '';
$variacaoIdAtual = (int) ($variacaoId ?? 0);
$ehModoBalcao = !empty($modoBalcao);
$mesaAtual = (string) ($mesaCarrinho ?? '');
?>

<style type="text/css">
	body{
		background:#f2f2f2;
	}
</style>


<div class="main-container" style="background:#fff;">

	<nav class="navbar bg-light fixed-top" style="box-shadow: 0px 3px 5px rgba(0, 0, 0, 0.20);">
		<div class="container-fluid">
			<div class="navbar-brand">
				<?php $rotaVoltar = (!empty($temAdicionaisOuIngredientes) ? 'adicionais-' . $urlCompletaLink : 'produto-' . rawurlencode((string) ($produto['url'] ?? ''))) . $querySabor; ?>
				<a href="<?= $e($url($rotaVoltar)) ?>"><big><i class="bi bi-arrow-left"></i></big></a>
				<span style="margin-left: 15px">Resumo do Item</span>
				<?php if (!empty($nomeMesaSessao)): ?>
					<span class="badge bg-danger ms-1" style="font-size:11px;"><?= $e((string) $nomeMesaSessao) ?></span>
				<?php endif; ?>
			</div>

			<?php $partial('partials/icone-carrinho'); ?>

		</div>
	</nav>


	<div class="destaque">
		<b><?= $e($produtoTitulo) ?></b><small><small><?= $e($textoSaborAtual) ?></small></small>
	</div>

	<?php if ($saboresAtual !== 1 && $saboresAtual !== 2): ?>
	<div class="destaque-qtd">
		<b>QUANTIDADE</b>
		<span class="direita">
			<big>
				<span><a href="#" onclick="return diminuirQuant()"><i class="bi bi-dash-circle-fill text-danger"></i></a></span>
				<span> <b><span id="quant">1</span></b> </span>
				<span><a href="#" onclick="return aumentarQuant()"><i class="bi bi-plus-circle-fill text-success"></i></a></span>
			</big>
		</span>
	</div>
	<?php endif; ?>

	<input type="hidden" id="quantidade" value="1">
	<input type="hidden" id="total_item_input" value="<?= $e(number_format((float) $valorItem, 2, '.', '')) ?>">


	<div class="destaque-qtd">
		<b>OBSERVAÇÕES</b>
		<div class="form-group mt-3">
			<textarea maxlength="255" class="form-control" name="obs" id="obs"></textarea>
		</div>
	</div>

</div>


<div class="total-pedido">
	<span><b>TOTAL</b></span>
	<span class="direita"> <b>R$ <span id="total_item"><?= $e($valorItemFormatado) ?></span></b></span>
</div>


<div class="d-grid gap-2 mt-4 abaixo">
	<a href="#" onclick="return adicionarDireto()" class="btn btn-primary botao-carrinho"><?= $saboresAtual === 1 ? 'Selecionar Segundo Sabor' : 'Adicionar ao Carrinho' ?></a>
</div>


<div id="popup2" class="overlay2">
	<div class="popup2">
		<div class="row">
			<div class="col-12">
				<div class="card-add-carrinho">
					<a class="close" href="#">&times;</a>


					<form action="<?= $e($url('carrinho')) ?>" method="post" onsubmit="return false;">
						<div class="row">
							<div class="col-6">
								<?php if (!$ehModoBalcao): ?>
									<div class="group">
										<input onkeyup="buscarNome()" type="text" class="input" name="telefone" id="telefone" required value="<?= $e($telefoneCliente) ?>">
										<span class="highlight"></span>
										<span class="bar"></span>
										<label class="label">Telefone</label>
									</div>
								<?php else: ?>
									<div class="group">
										<select class="form-control" id="mesa" name="mesa" style="width:100%;">
											<option value="0">Selecione uma Mesa</option>
											<?php foreach ($mesas ?? [] as $m): ?>
												<?php $nomeMesa = (string) ($m['nome'] ?? ''); ?>
												<option value="<?= $e($nomeMesa) ?>" <?= $mesaAtual === $nomeMesa ? 'selected' : '' ?>><?= $e($nomeMesa) ?></option>
											<?php endforeach; ?>
										</select>
									</div>
									<input type="hidden" id="telefone" value="">
								<?php endif; ?>
							</div>


							<div class="col-6">
								<div class="group">
									<input onclick="buscarNome()" type="text" class="input" name="nome" id="nome" required value="<?= $e($nomeCliente) ?>">
									<span class="highlight"></span>
									<span class="bar"></span>
									<label class="label">Nome</label>
								</div>
							</div>
						</div>

						<?php if ($saboresAtual !== 1): ?>
							<div class="row" align="center">
								<div class="col-6">
									<a href="#" onclick="return comprarMais()" class="btn btn-primary" style="width:100%">Comprar Mais</a>
								</div>

								<div class="col-6">
									<a href="#" onclick="return finalizarPedido()" class="btn btn-success" style="width:100%">Finalizar Pedido</a>
								</div>
							</div>
						<?php else: ?>
							<div class="row" align="center">
								<div class="col-12">
									<a href="#" onclick="return selecionarSegundo()" class="btn btn-primary" style="width:100%">Selecionar Segundo Sabor</a>
								</div>
							</div>
						<?php endif; ?>

						<br>
						<div id="mensagem" align="center"></div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>


<!-- Ajax para funcionar Mascaras JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.11/jquery.mask.min.js"></script>

<!-- Mascaras JS -->
<script type="text/javascript" src="<?= $e($asset('js/mascaras.js')) ?>"></script>


<script type="text/javascript">
	var valorInicialItem = <?= $json((float) $valorItem) ?>;
	var produtoId = <?= $json($produtoId) ?>;
	var itemVariacao = <?= $json($variacaoIdAtual > 0 ? (string) $variacaoIdAtual : $itemVariacao) ?>;
	var sabores = <?= $json($saboresAtual) ?>;
	var modoBalcao = <?= $json($ehModoBalcao) ?>;
	var urlBuscarNome = <?= $json($url('loja/clientes/buscar-nome')) ?>;
	var urlAddCarrinho = <?= $json($url('loja/carrinho/adicionar')) ?>;
	var urlHome = <?= $json($url('')) ?>;
	var urlCarrinho = <?= $json($url('carrinho')) ?>;
	var urlSegundoSabor = <?= $json((string) ($urlSegundoSabor ?? $url(''))) ?>;

	$(document).ready(function() {
		var quant = $("#quantidade").val();
		$("#quant").text(quant);
	});

	function formatarMoedaBr(valor) {
		return Number(valor).toFixed(2).replace('.', ',');
	}

	function aumentarQuant() {
		var quant = parseInt($("#quantidade").val(), 10) || 1;
		var novoValor = quant + 1;
		$("#quant").text(novoValor);
		$("#quantidade").val(novoValor);

		var totalIt = parseFloat(valorInicialItem) * novoValor;
		$("#total_item").text(formatarMoedaBr(totalIt));
		$("#total_item_input").val(totalIt.toFixed(2));
		return false;
	}

	function diminuirQuant() {
		var quant = parseInt($("#quantidade").val(), 10) || 1;
		if (quant > 1) {
			var novoValor = quant - 1;
			$("#quant").text(novoValor);
			$("#quantidade").val(novoValor);

			var totalIt = parseFloat(valorInicialItem) * novoValor;
			$("#total_item").text(formatarMoedaBr(totalIt));
			$("#total_item_input").val(totalIt.toFixed(2));
		}
		return false;
	}

	function buscarNome() {
		var tel = $('#telefone').val();
		if (!tel) {
			return;
		}

		$.ajax({
			url: urlBuscarNome,
			method: 'POST',
			data: { tel: tel },
			dataType: "text",
			success: function(result) {
				if (result.trim() !== '') {
					$('#nome').val(result.trim());
				}
			}
		});
	}

	function adicionarDireto() {
		addCarrinho(function() {
			if (sabores === 1) {
				window.location = urlSegundoSabor;
			} else {
				window.location = urlCarrinho;
			}
		});
		return false;
	}

	function validarIdentificacao() {
		var telefone = ($('#telefone').val() || '').trim();
		var nome = ($('#nome').val() || '').trim();
		var mesa = ($('#mesa').val() || '').trim();

		if (!modoBalcao && telefone === '') {
			alert('Preencha o Telefone!');
			return false;
		}
		if (!modoBalcao && nome === '') {
			alert('Preencha o Nome!');
			return false;
		}
		if (modoBalcao && (mesa === '' || mesa === '0') && nome === '') {
			alert('Selecione uma Mesa ou informe o Nome!');
			return false;
		}
		return true;
	}

	function comprarMais() {
		if (!validarIdentificacao()) {
			return false;
		}
		addCarrinho(function() {
			window.location = urlHome;
		});
		return false;
	}

	function finalizarPedido() {
		if (!validarIdentificacao()) {
			return false;
		}
		addCarrinho(function() {
			window.location = urlCarrinho;
		});
		return false;
	}

	function selecionarSegundo() {
		if (!validarIdentificacao()) {
			return false;
		}
		addCarrinho(function() {
			window.location = urlSegundoSabor;
		});
		return false;
	}

	function addCarrinho(onSuccess) {
		var telefone = ($('#telefone').val() || '').trim();
		var nome = ($('#nome').val() || '').trim();
		var mesa = ($('#mesa').val() || '').trim();
		var quantidade = $('#quantidade').val();
		var total_item = $('#total_item_input').val();
		var obs = $('#obs').val();

		$('#mensagem').removeClass('text-danger').text('');

		$.ajax({
			url: urlAddCarrinho,
			method: 'POST',
			data: {
				telefone: telefone,
				nome: nome,
				mesa: mesa,
				quantidade: quantidade,
				total_item: total_item,
				produto: produtoId,
				variacao: itemVariacao,
				sabores: sabores,
				obs: obs
			},
			dataType: "text",
			success: function(mensagem) {
				if (mensagem.trim() === "Inserido com Sucesso") {
					if (typeof onSuccess === 'function') {
						onSuccess();
					}
				} else {
					$('#mensagem').addClass('text-danger').text(mensagem);
				}
			}
		});
	}
</script>

</body>
</html>
