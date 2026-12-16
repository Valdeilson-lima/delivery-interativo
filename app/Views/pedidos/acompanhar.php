<?php $partial('layouts/cabecalho'); ?>
<?php
$pedidoId = (int) ($pedido['id'] ?? 0);
$tipoPgto = (string) ($pedido['tipo_pgto'] ?? '');
$pago = (string) ($pedido['pago'] ?? 'Não');
$entrega = (string) ($pedido['entrega'] ?? 'Delivery');
$obsPedido = trim((string) ($pedido['obs'] ?? ''));
$taxaEntrega = (float) ($pedido['taxa_entrega'] ?? 0);
$cupomVal = (float) ($pedido['cupom'] ?? 0);
$corPago = $pago === 'Sim' ? '#198754' : '#dc3545';
$tipoChave = (string) ($configSistema['tipo_chave'] ?? '');
$chavePix = trim((string) ($configSistema['chave_pix'] ?? ''));
$whatsappSistema = (string) ($configSistema['whatsapp_sistema'] ?? '');
$telefoneSistema = (string) ($configSistema['telefone_sistema'] ?? '');
?>

<style>
	body {
		background: #f5f5f0;
	}
	.di-order-card {
		max-width: 560px;
		margin: 24px auto 40px;
		background: #fff;
		border-radius: 14px;
		box-shadow: 0 6px 24px rgba(0, 0, 0, 0.08);
		padding: 24px 20px;
	}
	.di-order-section-title {
		background: var(--di-primary, #7a0404);
		color: #fff;
		padding: 6px 12px;
		border-radius: 8px;
		font-size: 13px;
		font-weight: 600;
		letter-spacing: 0.4px;
		margin: 14px 0 12px;
	}
</style>

<div class="container">
	<div class="di-order-card text-center">
		<img src="<?= $e($asset('img/check_ok.png')) ?>" width="76" alt="Pedido Confirmado">
		<div class="mt-2" style="font-size: 20px; font-weight: 700;">Nº PEDIDO <?= $e((string) $numeroPedido) ?></div>
		<div class="text-muted" style="font-size: 13px;">Ficamos gratos por realizar essa compra!</div>

		<hr>

		<div style="font-size: 13px; line-height: 1.8;">
			<span><b>Pagamento:</b> <?= $e($tipoPgto) ?></span> /
			<span><b>Pago:</b> <span style="color:<?= $e($corPago) ?>; font-weight:600;"><?= $e($pago) ?></span></span><br>
			<span><b>Opção de Entrega:</b> <?= $e($entrega) ?></span> ·
			<span><b>Previsão:</b> <?= $e($horaPrevisao) ?></span><br>
			<span><b>Total:</b> <span style="color:<?= $e($corPago) ?>; font-size: 16px; font-weight: 700;">R$ <?= $e($valorFormatado) ?></span></span>
			<?php if ($chavePix !== '' && $tipoPgto === 'Pix'): ?>
				<br><span><b>Chave Pix:</b> <?= $e($tipoChave) ?> — <?= $e($chavePix) ?></span>
			<?php endif; ?>
		</div>

		<div class="di-order-section-title">ACOMPANHE SEU PEDIDO</div>
		<div id="listar_status" class="text-start mb-3"></div>

		<div class="di-order-section-title">CONFIRA SEUS ITENS</div>
		<div class="text-start" style="font-size: 13px;">
			<?php foreach ($itens as $it): ?>
				<div class="d-flex justify-content-between align-items-start py-1 border-bottom">
					<div>
						<b><?= (int) ($it['quantidade'] ?? 1) ?>x <?= $e((string) ($it['nome_produto'] ?? '')) ?></b>
						<?php if (!empty($it['sigla_variacao'])): ?>
							<small class="text-muted"><?= $e((string) $it['sigla_variacao']) ?></small>
						<?php endif; ?>

						<?php if (!empty($it['nome_borda'])): ?>
							<div class="text-muted" style="font-size:12px;">Borda: <?= $e((string) $it['nome_borda']) ?></div>
						<?php endif; ?>

						<?php if (!empty($it['adicionais'])): ?>
							<div class="text-muted" style="font-size:12px;">
								<b>Adicionais:</b>
								<?php
								$partesAdc = [];
								foreach ($it['adicionais'] as $adc) {
									$qA = max(1, (int) ($adc['quantidade'] ?? 1));
									$partesAdc[] = ($qA > 1 ? "{$qA}x " : '') . (string) ($adc['nome'] ?? '');
								}
								echo $e(implode(', ', $partesAdc));
								?>
							</div>
						<?php endif; ?>

						<?php foreach (($it['grades_selecionadas'] ?? []) as $gr): ?>
							<?php
							$itensGr = is_array($gr['itens'] ?? null) ? $gr['itens'] : [];
							$txtGr = [];
							foreach ($itensGr as $gi) {
								$pref = ((string) ($gr['tipo_item'] ?? '') === 'Múltiplo') ? '(' . (int) ($gi['quantidade'] ?? 1) . ') ' : '';
								$txtGr[] = $pref . (string) ($gi['texto'] ?? '');
							}
							?>
							<?php if ($txtGr !== []): ?>
								<div class="text-muted" style="font-size:12px;">
									<b><?= $e((string) ($gr['nome_comprovante'] ?? '')) ?>:</b> <?= $e(implode(', ', $txtGr)) ?>
								</div>
							<?php endif; ?>
						<?php endforeach; ?>

						<?php if (!empty($it['obs'])): ?>
							<div class="text-muted fst-italic" style="font-size:12px;">Obs: <?= $e((string) $it['obs']) ?></div>
						<?php endif; ?>
					</div>
					<div class="fw-semibold text-nowrap ms-2">R$ <?= $e((string) ($it['total_item_formatado'] ?? '0,00')) ?></div>
				</div>
			<?php endforeach; ?>

			<div class="mt-2" style="font-size: 13px;">
				<div class="d-flex justify-content-between">
					<span>Subtotal</span>
					<span>R$ <?= $e($valorDosItensFormatado) ?></span>
				</div>
				<?php if ($taxaEntrega > 0): ?>
					<div class="d-flex justify-content-between">
						<span>Taxa de Entrega</span>
						<span>R$ <?= $e($taxaEntregaFormatada) ?></span>
					</div>
				<?php endif; ?>
				<?php if ($cupomVal > 0): ?>
					<div class="d-flex justify-content-between text-success">
						<span>Cupom de Desconto</span>
						<span>- R$ <?= $e($cupomFormatado) ?></span>
					</div>
				<?php endif; ?>
				<div class="d-flex justify-content-between fw-bold mt-1 pt-1 border-top" style="font-size: 15px;">
					<span>Total</span>
					<span>R$ <?= $e($valorFormatado) ?></span>
				</div>
			</div>

			<?php if ($obsPedido !== ''): ?>
				<div class="mt-2 p-2 bg-light rounded" style="font-size:12px;">
					<b>Observações do Pedido:</b> <?= $e($obsPedido) ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="mt-4 d-flex justify-content-center gap-2 flex-wrap">
			<a href="<?= $e($url('')) ?>" class="btn btn-outline-secondary btn-sm">Voltar ao Cardápio</a>
			<?php if ($whatsappSistema !== ''): ?>
				<a href="https://api.whatsapp.com/send?phone=<?= $e(rawurlencode($whatsappSistema)) ?>&text=<?= $e(rawurlencode('Olá! Gostaria de acompanhar meu pedido nº ' . $numeroPedido)) ?>" target="_blank" class="btn btn-success btn-sm d-inline-flex align-items-center gap-1">
					<img src="<?= $e($asset('img/whats.png')) ?>" width="16" height="16" alt="WhatsApp"> Falar no WhatsApp (<?= $e($telefoneSistema) ?>)
				</a>
			<?php endif; ?>
		</div>
	</div>
</div>

<script type="text/javascript">
	var pedidoIdStatus = <?= $js($pedidoId) ?>;
	var urlListarStatusPedido = <?= $js($url('loja/pedido/status')) ?>;

	function listarStatus() {
		$.ajax({
			url: urlListarStatusPedido,
			method: 'POST',
			data: { id: pedidoIdStatus },
			dataType: 'html',
			success: function(result) {
				$('#listar_status').html(result);
			}
		});
	}

	$(document).ready(function() {
		listarStatus();
		setInterval(listarStatus, 15000);
	});
</script>

</body>
</html>
