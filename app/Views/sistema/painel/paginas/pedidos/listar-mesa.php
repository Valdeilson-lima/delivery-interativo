<?php if (!empty($tocarAudio)): ?>
	<audio autoplay="true">
		<source src="<?= $e($asset('img/audio.mp3')) ?>" type="audio/mpeg" />
	</audio>
<?php endif; ?>

<?php if (!empty($itens)): ?>
	<?php foreach ($itens as $it): ?>
		<?php
		$id = (int) ($it['id'] ?? 0);
		$nomeMesa = (string) ($it['nome_mesa'] ?? $it['mesa'] ?? '');
		$horaF = (string) ($it['hora_curta'] ?? '');
		$nomeGarcon = (string) ($it['nome_garcon'] ?? '');
		$status = (string) ($it['status'] ?? '');
		$classeAlerta = (string) ($it['classe_alerta'] ?? 'text-danger');
		$tituloLink = (string) ($it['titulo_link'] ?? '');
		$corIconeLink = (string) ($it['cor_icone_link'] ?? 'text-primary');
		$acaoLink = (string) ($it['acao_link'] ?? 'Preparando');
		$quantidade = (int) ($it['quantidade'] ?? 1);
		$nomeProduto = (string) ($it['nome_produto'] ?? 'Produto');
		$siglaVariacao = trim((string) ($it['sigla_variacao'] ?? ''));
		$sabores = (int) ($it['sabores'] ?? 0);
		$nomeBorda = trim((string) ($it['nome_borda'] ?? ''));
		$obsItem = trim((string) ($it['obs'] ?? ''));
		$adicionais = is_array($it['adicionais'] ?? null) ? $it['adicionais'] : [];
		$guarnicoes = is_array($it['guarnicoes'] ?? null) ? $it['guarnicoes'] : [];
		$ingredientes = is_array($it['ingredientes_removidos'] ?? null) ? $it['ingredientes_removidos'] : [];
		$grades = is_array($it['grades_selecionadas'] ?? null) ? $it['grades_selecionadas'] : [];
		?>
		<div class="col-md-4 col-sm-6 widget" style="margin-bottom: 12px;">
			<div style="padding:10px; min-height: 150px; height: 220px; overflow-y: auto; scrollbar-width: thin; background: #ffffff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); position:relative;">
				<div style="border-bottom: 1px solid #ddd; padding-bottom: 4px; display:flex; justify-content:space-between; align-items:center;">
					<span><i class="fa fa-square <?= $e($classeAlerta) ?>"></i> Mesa <b><?= $e($nomeMesa) ?></b></span>
					<span>
						<a href="#" onclick="gerarComprovanteItemMesa(<?= $js($id) ?>); return false;" title="Imprimir Comprovante do Item" style="margin-right:6px;"><i class="fa fa-file-pdf-o text-dark"></i></a>
						<small><i><?= $e($horaF) ?></i></small>
					</span>
				</div>

				<?php if ($nomeGarcon !== ''): ?>
					<div style="margin-top: 4px;">
						<small><i><span style="color:#333;"><?= $e($nomeGarcon) ?></span></i></small>
					</div>
				<?php endif; ?>

				<div style="border-bottom: 1px solid #ddd; padding-bottom: 4px; margin-top: 4px;">
					<span id="area_status_mesa_<?= $id ?>">
						<small><i>Status <b><a title="<?= $e($tituloLink) ?>" href="#" onclick="ativarPedidoMesa(<?= $js($id) ?>, <?= $js($acaoLink) ?>); return false;">
							<?= $e($status) ?> <i class="fa fa-arrow-right <?= $e($corIconeLink) ?>"></i>
						</a></b></i></small>
					</span>
					<img id="status_link_mesa_<?= $id ?>" src="<?= $e($asset('img/loading.gif')) ?>" width="60px" style="display:none" alt="">
				</div>

				<div style="padding-bottom: 5px; margin-top: 6px;">
					<small>
						<span><b><big><?= $quantidade ?> - <?= $e($nomeProduto) ?><?= $siglaVariacao !== '' ? ' ' . $e($siglaVariacao) : '' ?></big></b></span><br>

						<?php if ($sabores > 1): ?>
							<span style="margin-left: 10px;"><b>Atenção: </b><?= $sabores ?> Sabores</span><br>
						<?php endif; ?>

						<?php if ($nomeBorda !== ''): ?>
							<span style="margin-left: 10px;"><b>Borda: </b><?= $e($nomeBorda) ?></span><br>
						<?php endif; ?>

						<?php if (!empty($adicionais)): ?>
							<div align="left" style="margin-left: 10px;">
								<b>(<?= count($adicionais) ?>) <?= count($adicionais) > 1 ? 'Tipos de Adicionais' : 'Tipo de Adicional' ?>: </b>
								<?= $e(implode(', ', array_map(static fn(array $a): string => '(' . max(1, (int) ($a['quantidade'] ?? 1)) . ') ' . (string) ($a['nome'] ?? ''), $adicionais))) ?>
							</div>
						<?php endif; ?>

						<?php if (!empty($guarnicoes)): ?>
							<div align="left" style="margin-left: 10px;">
								<b>(<?= count($guarnicoes) ?>) <?= count($guarnicoes) > 1 ? 'Guarnições' : 'Guarnição' ?>: </b>
								<?= $e(implode(', ', array_map(static fn(array $g): string => (string) ($g['nome'] ?? ''), $guarnicoes))) ?>
							</div>
						<?php endif; ?>

						<?php if (!empty($ingredientes)): ?>
							<div align="left" style="margin-left: 10px;">
								<b>(<?= count($ingredientes) ?>) <?= count($ingredientes) > 1 ? 'Retirar Ingredientes' : 'Retirar Ingrediente' ?>: </b>
								<?= $e(implode(', ', array_map(static fn(array $i): string => (string) ($i['nome'] ?? ''), $ingredientes))) ?>
							</div>
						<?php endif; ?>

						<?php foreach ($grades as $gr): ?>
							<?php
							$partesGr = [];
							foreach (($gr['itens'] ?? []) as $gi) {
								$pref = ((string) ($gr['tipo_item'] ?? '') === 'Múltiplo') ? '(' . (int) ($gi['quantidade'] ?? 1) . ') ' : '';
								$partesGr[] = $pref . (string) ($gi['texto'] ?? '');
							}
							?>
							<?php if ($partesGr !== []): ?>
								<div style="margin-left: 10px;">
									<b><?= $e((string) ($gr['nome_comprovante'] ?? '')) ?>: </b><i><?= $e(implode(', ', $partesGr)) ?></i>
								</div>
							<?php endif; ?>
						<?php endforeach; ?>

						<?php if ($obsItem !== ''): ?>
							<div align="left" style="margin-left: 10px; color:blue; margin-top:3px;">
								<b>Observação: </b><?= $e($obsItem) ?>
							</div>
						<?php endif; ?>
					</small>
				</div>
			</div>
		</div>
	<?php endforeach; ?>
<?php else: ?>
	<div class="col-md-12">
		<small>Não possui nenhum pedido de mesa pendente na cozinha!</small>
	</div>
<?php endif; ?>

<script type="text/javascript">
	$(document).ready(function() {
		$('#todos_pedidos').text(<?= $json((string) ($totalPedidos ?? 0)) ?>);
		$('#ini_pedidos').text(<?= $json((string) ($totalAguardando ?? 0)) ?>);
		$('#prep_pedidos').text(<?= $json((string) ($totalPreparando ?? 0)) ?>);
		$('#ent_pedidos').text(<?= $json((string) ($totalPronto ?? 0)) ?>);
		$('#id_pedido').val(<?= $json((string) ($idUltPedido ?? 0)) ?>);
	});

	function gerarComprovanteItemMesa(id) {
		window.open(basePainelUrl + '/rel/comprovante-item-mesa?id=' + encodeURIComponent(id), '_blank');
	}

	function ativarPedidoMesa(id, acao) {
		$('#status_link_mesa_' + id).show();
		$('#area_status_mesa_' + id).hide();

		setTimeout(function() {
			$.ajax({
				url: basePainelUrl + '/pedidos/mudar-status-mesa',
				method: 'POST',
				data: { id: id, acao: acao },
				dataType: 'text',
				success: function(mensagem) {
					var split = mensagem.split('***');
					if (split[0].trim() === 'Alterado com Sucesso') {
						listar();
					} else {
						$('#mensagem-excluir').addClass('text-danger').text(mensagem);
					}
					$('#status_link_mesa_' + id).hide();
					$('#area_status_mesa_' + id).show();
				}
			});
		}, 300);
	}
</script>
