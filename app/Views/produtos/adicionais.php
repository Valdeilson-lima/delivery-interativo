<?php $partial('layouts/cabecalho'); ?>
<?php
$produtoId = (int) ($produto['id'] ?? 0);
$produtoUrl = (string) ($produto['url'] ?? '');
$produtoNome = (string) ($produto['nome'] ?? '');
$tituloTopo = trim($produtoNome . ($itemVariacao !== '' ? ' ' . $itemVariacao : ''));
$saboresAtual = (int) ($sabores ?? 0);
$textoSaborAtual = (string) ($textoSabor ?? '');
$querySabor = $saboresAtual > 0 ? '?sabores=' . $saboresAtual : '';
?>

<div class="main-container">

	<nav class="navbar bg-light fixed-top" style="box-shadow: 0px 3px 5px rgba(0, 0, 0, 0.20);">
		<div class="container-fluid">
			<div class="navbar-brand">
				<a href="<?= $e($url('produto-' . rawurlencode($produtoUrl) . $querySabor)) ?>"><big><i class="bi bi-arrow-left"></i></big></a>
				<span style="margin-left: 15px"><?= $e($tituloTopo) ?><small><small><?= $e($textoSaborAtual) ?></small></small></span>
			</div>

			<?php $partial('partials/icone-carrinho'); ?>

		</div>
	</nav>

	<div id="listar-adicionais" style="margin-top: 70px;">

	</div>


	<div id="listar-ing">

	</div>

	<div id="listar-guarnicoes">

	</div>


	<div class="d-grid gap-2 mt-4">
		<a href="<?= $e($url('observacoes-' . $urlCompletaLink . $querySabor)) ?>" class="btn btn-primary">Avançar</a>
	</div>

</div>

<script type="text/javascript">
	var produtoId = <?= $json($produtoId) ?>;
	var valorItemBase = <?= $json((float) $valorItem) ?>;
	var urlListarAdicionais = <?= $json($url('loja/adicionais/listar')) ?>;
	var urlAlternarAdicional = <?= $json($url('loja/adicionais/alternar')) ?>;
	var urlListarIng = <?= $json($url('loja/ingredientes/listar')) ?>;
	var urlAlternarIng = <?= $json($url('loja/ingredientes/alternar')) ?>;
	var urlListarGuarnicoes = <?= $json($url('loja/guarnicoes/listar')) ?>;
	var urlAlternarGuarnicao = <?= $json($url('loja/guarnicoes/alternar')) ?>;

	$(document).ready(function() {
		listarAdicionais();
		listarIng();
		listarGuarnicoes();
	});

	function adicionar(id, acao) {
		$.ajax({
			url: urlAlternarAdicional,
			method: 'POST',
			data: { id: id, acao: acao },
			dataType: "text",
			success: function(mensagem) {
				if (mensagem.trim() == "Alterado com Sucesso") {
					listarAdicionais();
				}
			}
		});
		return false;
	}

	function adicionarIng(id, acao) {
		$.ajax({
			url: urlAlternarIng,
			method: 'POST',
			data: { id: id, acao: acao },
			dataType: "text",
			success: function(mensagem) {
				if (mensagem.trim() == "Alterado com Sucesso") {
					listarIng();
				}
			}
		});
		return false;
	}

	function listarAdicionais() {
		$.ajax({
			url: urlListarAdicionais,
			method: 'POST',
			data: { id: produtoId, valor: valorItemBase },
			dataType: "html",
			success: function(result) {
				$("#listar-adicionais").html(result);
			}
		});
	}

	function listarIng() {
		$.ajax({
			url: urlListarIng,
			method: 'POST',
			data: { id: produtoId },
			dataType: "html",
			success: function(result) {
				$("#listar-ing").html(result);
			}
		});
	}

	function listarGuarnicoes() {
		$.ajax({
			url: urlListarGuarnicoes,
			method: 'POST',
			data: { id: produtoId },
			dataType: "html",
			success: function(result) {
				$("#listar-guarnicoes").html(result);
			}
		});
	}

	function adicionarGuar(id, acao) {
		$.ajax({
			url: urlAlternarGuarnicao,
			method: 'POST',
			data: { id: id, acao: acao },
			dataType: "text",
			success: function(mensagem) {
				if (mensagem.trim() == "Alterado com Sucesso") {
					listarGuarnicoes();
				} else {
					alert(mensagem.trim());
				}
			}
		});
		return false;
	}
</script>

</body>
</html>
