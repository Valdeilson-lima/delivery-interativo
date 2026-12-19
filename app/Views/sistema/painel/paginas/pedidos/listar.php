<?php
if (!isset($e) || !is_callable($e)) {
	$e = function ($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
	};
}
if (!isset($js) || !is_callable($js)) {
	$js = function ($value) {
		return json_encode($value, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG | JSON_HEX_QUOT);
	};
}
if (!isset($json) || !is_callable($json)) {
	$json = function ($value) {
		return json_encode($value, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG | JSON_HEX_QUOT);
	};
}
if (!isset($url) || !is_callable($url)) {
	$url = function ($path) {
		return (string) $path;
	};
}
?>

<?php if (!empty($tocarAudio)): ?>
	<?php
	$audioUrl = 'img/audio.mp3';
	if (isset($url) && is_callable($url)) {
		$audioUrl = $url('img/audio.mp3');
	}
	?>
	<audio autoplay="true">
		<source src="<?= htmlspecialchars((string) $audioUrl, ENT_QUOTES, 'UTF-8') ?>" type="audio/mpeg" />
	</audio>
<?php endif; ?>

<?php if (!empty($pedidos)): ?>
	<small>
		<table class="table table-hover" id="tabela">
			<thead>
				<tr>
					<th>Cliente</th>
					<th class="esc">Valor</th>
					<th class="esc">Total Pago</th>
					<th class="esc">Troco</th>
					<th class="esc">Forma PGTO</th>
					<th class="esc">Status</th>
					<th class="esc">Hora</th>
					<th>Ações</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($pedidos as $p): ?>
					<?php
					$id = (int) $p['id'];
					$numeroPedido = (int) ($p['numero_pedido'] ?? $p['pedido'] ?? $id);
					$nomeCliente = (string) ($p['nome_cliente'] ?? 'Nenhum!');
					$whatsappCliente = (string) ($p['whatsapp_cliente'] ?? '');
					$valorF = (string) ($p['valor_formatado'] ?? '0,00');
					$totalPagoF = (string) ($p['total_pago_formatado'] ?? '0,00');
					$trocoF = (string) ($p['troco_formatado'] ?? '0,00');
					$taxaEntregaF = (string) ($p['taxa_entrega_formatada'] ?? '0,00');
					$dataF = (string) ($p['data_formatada'] ?? '');
					$hora = (string) ($p['hora'] ?? '');
					$horaPedido = (string) ($p['hora_pedido'] ?? '');
					$classeHora = (string) ($p['classe_hora'] ?? '');
					$status = (string) ($p['status'] ?? '');
					$pago = (string) ($p['pago'] ?? '');
					$obs = (string) ($p['obs'] ?? '');
					$tipoPgto = (string) ($p['tipo_pgto'] ?? '');
					$entrega = (string) ($p['entrega'] ?? 'Delivery');
					$classeEntrega = (string) ($p['classe_entrega'] ?? 'text-danger');
					$nomeUsuarioPgto = (string) ($p['nome_usuario_baixa'] ?? 'Nenhum!');
					$classeAlerta = (string) ($p['classe_alerta'] ?? '');
					$tituloLink = (string) ($p['titulo_link'] ?? '');
					$corIconeLink = (string) ($p['cor_icone_link'] ?? '');
					$acaoLink = (string) ($p['acao_link'] ?? '');
					$classeExcluir = (string) ($p['classe_excluir'] ?? '');
					$visivel = (string) ($p['visivel_baixa'] ?? '');
					$classePago = (string) ($p['classe_pago'] ?? '');
					$textoPago = (string) ($p['texto_pago'] ?? '');
					$classeInfo = (string) ($p['classe_info'] ?? 'text-secondary');
					$rowAtrasado = !empty($p['row_atrasado']);
					?>
					<tr style="<?= $rowAtrasado ? 'background:#ffdddd;' : '' ?>">
						<td>
							<i class="fa fa-square <?= $e($classeAlerta) ?>"></i> <b>Pedido (<?= $numeroPedido ?>)</b> / <?= $e($nomeCliente) ?>
							<span class="<?= $e($classeEntrega) ?>"><small>(<?= $e($entrega) ?>)</small></span>
							<a href="#" onclick="darDesconto(<?= $js($id) ?>); return false;" title="Dar Desconto" style="margin-left:5px;"><i class="fa fa-usd text-success"></i></a>
							<form method="POST" action="<?= $e($url('')) ?>" target="_blank" style="display:inline-block; margin-left:4px;">
								<input type="hidden" name="id_edicao" value="<?= $id ?>">
								<button type="submit" title="Editar Pedido" style="background:none; border:none; padding:0; cursor:pointer;"><i class="fa fa-edit text-info"></i></button>
							</form>
						</td>
						<td class="esc">R$ <?= $e($valorF) ?></td>
						<td class="esc <?= $e($classePago) ?>">R$ <?= $e($totalPagoF) ?> <small><?= $e($textoPago) ?></small></td>
						<td class="esc">R$ <?= $e($trocoF) ?></td>
						<td class="esc"><?= $e($tipoPgto) ?></td>
						<td class="esc">
							<a title="<?= $e($tituloLink) ?>" href="#" onclick="ativarPedido(<?= $js($id) ?>, <?= $js($acaoLink) ?>, <?= $js($whatsappCliente) ?>, <?= $js($valorF) ?>, <?= $js($tipoPgto) ?>, <?= $js($horaPedido) ?>, <?= $js($entrega) ?>); return false;">
								<?= $e($status) ?>
								<i class="fa fa-arrow-right <?= $e($corIconeLink) ?>"></i>
							</a>
						</td>
						<td class="esc <?= $e($classeHora) ?>"><?= $e($hora) ?></td>
						<td>
							<big><a href="#" onclick="mostrar(<?= $js($id) ?>, <?= $js($nomeCliente) ?>, <?= $js($numeroPedido) ?>); return false;" title="Ver Dados"><i class="fa fa-info-circle <?= $e($classeInfo) ?>"></i></a></big>

							<li class="dropdown head-dpdn2" style="display: inline-block;">
								<a title="Cancelar Venda" href="#" class="dropdown-toggle <?= $e($classeExcluir) ?>" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-trash-o text-danger"></i></big></a>
								<ul class="dropdown-menu" style="margin-left:-230px;">
									<li>
										<div class="notification_desc2">
											<p>Confirmar Exclusão? <a href="#" onclick="excluir(<?= $js($id) ?>); return false;"><span class="text-danger">Sim</span></a></p>
										</div>
									</li>
								</ul>
							</li>

							<big><a class="<?= $e($visivel) ?>" href="#" onclick="baixar(<?= $js($id) ?>, <?= $js($nomeCliente) ?>, <?= $js($tipoPgto) ?>); return false;" title="Confirmar Pagamento"><i class="fa fa-check-square text-verde"></i></a></big>

							<big><a href="#" onclick="gerarComprovante(<?= $js($id) ?>); return false;" title="Gerar Comprovante"><i class="fa fa-file-pdf-o text-primary"></i></a></big>

							<?php if ($whatsappCliente !== '' && $whatsappCliente !== '55'): ?>
								<big><a href="https://api.whatsapp.com/send?1=pt_BR&phone=<?= $e($whatsappCliente) ?>" target="_blank" title="WhatsApp Cliente"><i class="fa fa-whatsapp text-verde"></i></a></big>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
			<small>
				<div align="center" id="mensagem-excluir"></div>
			</small>
		</table>

		<br>
		<div align="right">Total de Pedidos: <span><?= count($pedidos) ?></span></div>

	</small>
<?php else: ?>
	<small>Não possui nenhum Pedido Hoje ainda!</small>
<?php endif; ?>

<script type="text/javascript">
	var statusWhatsappPedidos = <?= $json((string) ($statusWhatsapp ?? 'Sim')) ?>;
	var impressaoAutomaticaPedidos = <?= $json((string) ($impressaoAutomatica ?? 'Não')) ?>;
	var urlComprovanteBase = <?= $json($url('sistema/painel/rel/comprovante')) ?>;
	var idsImpressaoAuto = <?= $json((string) ($idsImpressao ?? '')) ?>;

	$(document).ready(function() {
		if (idsImpressaoAuto) {
			var id_imp = idsImpressaoAuto.split("-");
			for (var i = 0; i < id_imp.length - 1; i++) {
				if (id_imp[i]) {
					var a = document.createElement('a');
					a.target = '_blank';
					a.href = urlComprovanteBase + '?id=' + encodeURIComponent(id_imp[i]);
					a.click();
				}
			}
		}

		$('#todos_pedidos').text(<?= $json((int) ($totalPedidos ?? 0)) ?>);
		$('#ini_pedidos').text(<?= $json((int) ($totalIni ?? 0)) ?>);
		$('#ace_pedidos').text(<?= $json((int) ($totalAce ?? 0)) ?>);
		$('#prep_pedidos').text(<?= $json((int) ($totalPrep ?? 0)) ?>);
		$('#ent_pedidos').text(<?= $json((int) ($totalEnt ?? 0)) ?>);
		$('#id_pedido').val(<?= $json((int) ($idUltPedido ?? 0)) ?>);
		$('#total-dos-pedidos').text(<?= $json((int) ($totalDosItensPedidos ?? $totalIni ?? 0)) ?>);

		if ($('#tabela').length) {
			$('#tabela').DataTable({
				"ordering": false,
				"stateSave": true
			});
			$('#tabela_filter label input').focus();
		}
	});

	function mostrar(id, cliente, pedido) {
		listarPedido(id);
		$('#nome_dados').text('Pedido ' + pedido + ' - Cliente: ' + cliente);
		$('#modalDados').modal('show');
	}

	function baixar(id, cliente, pgto) {
		$('#nome_baixar').text('Confirmar Pagamento: Pedido ' + id + ' - Cliente: ' + cliente);
		$('#pgto').val(pgto).change();
		$('#id_baixar').val(id);
		$('#modalBaixar').modal('show');
	}

	function ativarPedido(id, acao, telefone, total, pagamento, hora, entrega) {
		var texto = 'Seu Pedido já ficou pronto, pode vir!!';
		if (entrega === 'Delivery') {
			texto = 'Seu Pedido saiu para entrega';
		} else if (entrega === 'Retirar') {
			texto = 'Seu Pedido ficou pronto, pode vir retirá-lo';
		}

		if (acao === 'Entrega' && entrega === 'Delivery') {
			$('#id_entregador').val(id);
			$('#modalEntregador').modal('show');
		}

		if (impressaoAutomaticaPedidos === 'Sim' && acao === 'Preparando') {
			var impLink = document.createElement('a');
			impLink.target = '_blank';
			impLink.href = urlComprovanteBase + '?id=' + encodeURIComponent(id);
			impLink.click();
		}

		$.ajax({
			url: PAINEL_BASE_URL + '/' + pag + '/mudar-status',
			method: 'POST',
			data: {
				id: id,
				acao: acao,
				telefone: telefone,
				total: total,
				pagamento: pagamento,
				texto: texto
			},
			dataType: "text",
			success: function(mensagem) {
				var split = mensagem.split("***");
				if (split[0].trim() == "Alterado com Sucesso") {
					listar();
					if (acao.trim() === 'Entrega' && statusWhatsappPedidos === 'Sim' && telefone && telefone !== '55') {
						var a = document.createElement('a');
						a.target = '_blank';
						a.href = 'http://api.whatsapp.com/send?1=pt_BR&phone=' + encodeURIComponent(telefone) +
							'&text=' + encodeURIComponent('*Atenção*\n' + texto + '\n*Total* R$' + total + '\n*Tipo Pagamento* ' + pagamento + '\n');
						a.click();
					}
				} else {
					$('#mensagem-excluir').addClass('text-danger');
					$('#mensagem-excluir').text(mensagem);
				}
			}
		});
	}

	function gerarComprovante(id) {
		var a = document.createElement('a');
		a.target = '_blank';
		a.href = urlComprovanteBase + '?id=' + encodeURIComponent(id) + '&imp=' + encodeURIComponent('Não');
		a.click();
	}
</script>