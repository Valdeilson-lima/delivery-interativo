<?php
$pag = 'pedidos';
$segundos = (int) ($segundosAtualizar ?? 30000);
?>

<div style="padding:15px; margin-top: -5px">
	<div class="row">
		<div class="col-md-12" align="center">
			<div>
				<small>
					<a title="Todos os Pedidos" class="text-muted" href="#" onclick="buscarContasMesa(''); return false;"><span>Todos(<span id="todos_pedidos">0</span>)</span></a> /
					<a title="Aguardando Preparo" class="text-muted" href="#" onclick="buscarContasMesa('Aguardando'); return false;"><i class="fa fa-square text-danger"></i> <span>Aguardando(<span id="ini_pedidos">0</span>)</span></a> /
					<a title="Pedidos em Preparo" class="text-muted" href="#" onclick="buscarContasMesa('Preparando'); return false;"><i class="fa fa-square text-primary"></i> <span>Preparando(<span id="prep_pedidos">0</span>)</span></a> /
					<a title="Pedidos Prontos" class="text-muted" href="#" onclick="buscarContasMesa('Pronto'); return false;"><i class="fa fa-square text-verde"></i> <span>Pronto(<span id="ent_pedidos">0</span>)</span></a>
				</small>
			</div>
		</div>

		<input type="hidden" id="buscar-contas" value="">
		<input type="hidden" id="id_pedido" value="">
	</div>

	<hr>
	<div id="listar" class="row"></div>
	<small><div align="center" id="mensagem-excluir"></div></small>
</div>

<script type="text/javascript">var pag = <?= $json($pag) ?>;</script>
<script src="<?= $e($asset('painel/js/ajax.js')) ?>"></script>

<script type="text/javascript">
	var seg = <?= (int) $segundos ?>;

	$(document).ready(function() {
		setInterval(function() {
			listar();
		}, seg);
	});

	function listar() {
		var status = $('#buscar-contas').val();
		var ult_pedido = $('#id_pedido').val();

		$.ajax({
			url: basePainelUrl + '/pedidos/listar-mesa',
			method: 'POST',
			data: { status: status, ult_pedido: ult_pedido },
			dataType: 'html',
			success: function(result) {
				$('#listar').html(result);
				$('#mensagem-excluir').text('');
			}
		});
	}

	function buscarContasMesa(status) {
		$('#buscar-contas').val(status);
		listar();
	}
</script>
