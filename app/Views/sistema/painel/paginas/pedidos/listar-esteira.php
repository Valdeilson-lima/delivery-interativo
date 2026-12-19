<?php
if (!isset($url)) {
	$url = static function (string $path): string {
		if (function_exists('url')) {
			return (string) url($path);
		}
		return '/' . ltrim($path, '/');
	};
}

if (!isset($e)) {
	$e = static function ($value): string {
		return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
	};
}

if (!isset($js)) {
	$js = static function ($value): string {
		return json_encode($value, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG);
	};
}

if (!isset($json)) {
	$json = static function ($value): string {
		return json_encode($value, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG);
	};
}
?>

<?php if (!empty($tocarAudio)): ?>
<audio autoplay="true">
	<source src="<?= $e($url('img/audio.mp3')) ?>" type="audio/mpeg" />
</audio>
<?php endif; ?>

<?php if (!empty($pedidos)): ?>
	<?php foreach ($pedidos as $p): ?>
		<?php
		$id = (int) $p['id'];
		$numeroPedido = (int) ($p['numero_pedido'] ?? $id);
		$nomeCliente = (string) ($p['nome_cliente'] ?? 'Nenhum!');
		$nomeClienteCurto = (string) ($p['nome_cliente_curto'] ?? $nomeCliente);
		$whatsappCliente = (string) ($p['whatsapp_cliente'] ?? '');
		$valorF = (string) ($p['valor_formatado'] ?? '0,00');
		$totalPagoF = (string) ($p['total_pago_formatado'] ?? '0,00');
		$trocoF = (string) ($p['troco_formatado'] ?? '0,00');
		$classeTroco = (string) ($p['classe_troco'] ?? '');
		$horaCurta = (string) ($p['hora_curta'] ?? '');
		$horaPedido = (string) ($p['hora_pedido'] ?? '');
		$classeHora = (string) ($p['classe_hora'] ?? '');
		$status = (string) ($p['status'] ?? '');
		$tipoPgto = (string) ($p['tipo_pgto'] ?? '');
		$entrega = (string) ($p['entrega'] ?? 'Delivery');
		$classeEntrega = (string) ($p['classe_entrega'] ?? 'text-danger');
		$classeAlerta = (string) ($p['classe_alerta'] ?? '');
		$tituloLink = (string) ($p['titulo_link'] ?? '');
		$corIconeLink = (string) ($p['cor_icone_link'] ?? '');
		$acaoLink = (string) ($p['acao_link'] ?? '');
		$classeExcluir = (string) ($p['classe_excluir'] ?? '');
		$classePago = (string) ($p['classe_pago'] ?? 'text-danger');
		$textoPago = (string) ($p['texto_pago'] ?? '');
		$classeInfo = (string) ($p['classe_info'] ?? 'text-secondary');
		?>
		<div class="col-md-3 widget" style="margin:5px">
			<div style="padding:4px; min-height: 100px; background: #ffffff; position: relative;">
				<div style="border-bottom: 1px solid #000">
					<span><i class="fa fa-square <?= $e($classeAlerta) ?>"></i> Pedido <b><?= $numeroPedido ?></b></span>
					<span style="position:absolute; right:5px" class="<?= $e($classeHora) ?>"><i><?= $e($horaCurta) ?></i></span>
				</div>

				<div style="margin-top: 5px">
					<span><small><i><span style="color:#000"><?= $e($nomeClienteCurto) ?> <span class="<?= $e($classeEntrega) ?>"><small>(<?= $e($entrega) ?>)</small></span></span></i></small></span>
				</div>

				<div>
					<span><small><i>Status <b><a title="<?= $e($tituloLink) ?>" href="#" onclick="ativarPedido(<?= $js($id) ?>, <?= $js($acaoLink) ?>, <?= $js($whatsappCliente) ?>, <?= $js($valorF) ?>, <?= $js($tipoPgto) ?>, <?= $js($horaPedido) ?>, <?= $js($entrega) ?>); return false;">
						<?= $e($status) ?>
						<i class="fa fa-arrow-right <?= $e($corIconeLink) ?>"></i>
					</a></b></i></small></span>
				</div>

				<div style="border-bottom: 1px solid #000; padding-bottom: 5px">
					<small>
						<span class="<?= $e($classePago) ?>">R$ <?= $e($totalPagoF) ?> <small><?= $e($textoPago) ?></small></span>
						<span class="<?= $e($classeTroco) ?>">Troco: <?= $e($trocoF) ?></span>
						<span class="text-primary"><small>(<?= $e($tipoPgto) ?>)</small></span>
					</small>
				</div>

				<div align="center">
					<span>
						<a href="#" onclick="mostrar(<?= $js($id) ?>, <?= $js($nomeCliente) ?>, <?= $js($numeroPedido) ?>); return false;" title="Ver Dados"><i class="fa fa-info-circle <?= $e($classeInfo) ?>"></i></a>

						<li class="dropdown head-dpdn2" style="display: inline-block;">
							<a class="<?= $e($classeExcluir) ?>" title="Cancelar Venda" href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><i class="fa fa-trash-o text-danger"></i></a>
							<ul class="dropdown-menu" style="margin-left:-230px;">
								<li>
									<div class="notification_desc2">
										<p>Confirmar Exclusão? <a href="#" onclick="excluir(<?= $js($id) ?>); return false;"><span class="text-danger">Sim</span></a></p>
									</div>
								</li>
							</ul>
						</li>

						<a class="<?= $e($classeExcluir) ?>" href="#" onclick="baixar(<?= $js($id) ?>, <?= $js($nomeCliente) ?>, <?= $js($tipoPgto) ?>); return false;" title="Confirmar Pgto"><i class="fa fa-check-square text-verde"></i></a>

						<a href="#" onclick="gerarComprovante(<?= $js($id) ?>); return false;" title="Gerar Comprovante"><i class="fa fa-file-pdf-o text-primary"></i></a>
					</span>
				</div>
			</div>
		</div>
	<?php endforeach; ?>
	<small><div align="center" id="mensagem-excluir" class="col-md-12"></div></small>
<?php else: ?>
	<div class="col-md-12"><small>Não possui nenhum Pedido Hoje ainda!</small></div>
<?php endif; ?>

<script type="text/javascript">
	var statusWhatsappPedidos = <?= $json((string) ($statusWhatsapp ?? 'Sim')) ?>;
	var impressaoAutomaticaPedidos = <?= $json((string) ($impressaoAutomatica ?? 'Não')) ?>;
	var urlComprovanteBase = <?= $json($url('sistema/painel/rel/comprovante')) ?>;
	var idsImpressaoAuto = <?= $json((string) ($idsImpressao ?? '')) ?>;

	$(document).ready(function () {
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
		$('#total-dos-pedidos').text(<?= $json((int) ($totalDosItensPedidos ?? ($totalIni ?? 0))) ?>);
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

		if (impressaoAutomaticaPedidos === 'Sim' && acao === 'Preparando') {
			var impLink = document.createElement('a');
			impLink.target = '_blank';
			impLink.href = urlComprovanteBase + '?id=' + encodeURIComponent(id);
			impLink.click();
		}

		if (acao === 'Entrega' && entrega === 'Delivery') {
			$('#id_entregador').val(id);
			$('#modalEntregador').modal('show');
		}

		$.ajax({
			url: basePainelUrl + '/' + pag + '/mudar-status',
			method: 'POST',
			data: { id: id, acao: acao, telefone: telefone, total: total, pagamento: pagamento, texto: texto },
			dataType: "text",
			success: function(mensagem) {
				var split = mensagem.split("***");
				if (split[0].trim() === "Alterado com Sucesso") {
					listar();
					if (acao.trim() === 'Entrega' && statusWhatsappPedidos === 'Sim' && telefone && telefone !== '55') {
						var a = document.createElement('a');
						a.target = '_blank';
						a.href = 'http://api.whatsapp.com/send?1=pt_BR&phone=' + encodeURIComponent(telefone)
							+ '&text=' + encodeURIComponent('*Atenção*\n' + texto + '\n*Total* R$' + total + '\n*Tipo Pagamento* ' + pagamento + '\n');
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
