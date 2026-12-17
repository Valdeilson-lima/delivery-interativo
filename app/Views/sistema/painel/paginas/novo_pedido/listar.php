<?php if (!empty($mesasCards)): ?>
	<div class="row">
		<?php foreach ($mesasCards as $mc): ?>
			<?php
			$id = (int) ($mc['id'] ?? 0);
			$nome = (string) ($mc['nome'] ?? '');
			$ativo = (string) ($mc['ativo'] ?? 'Sim');
			$status = (string) ($mc['status'] ?? 'Fechada');
			$aberta = !empty($mc['aberta']);
			$idAbertura = (int) ($mc['id_abertura'] ?? 0);
			$cliente = (string) ($mc['cliente'] ?? '');
			$garcon = (int) ($mc['garcon'] ?? 0);
			$nomeGarcon = (string) ($mc['nome_garcon'] ?? '');
			$obs = (string) ($mc['obs'] ?? '');
			$obsF = (string) ($mc['obs_f'] ?? '');
			$pessoas = (int) ($mc['pessoas'] ?? 0);
			$imagemMesa = (string) ($mc['imagem_mesa'] ?? 'mesa_verde.png');
			$statusTexto = (string) ($mc['status_texto'] ?? '(Disponível)');
			$statusCor = (string) ($mc['status_cor'] ?? 'green');
			$totalMesa = (float) ($mc['total_mesa'] ?? 0);
			$totalMesaF = (string) ($mc['total_mesa_formatado'] ?? '0,00');
			$totalComissao = (float) ($mc['total_comissao'] ?? 0);
			$totalCouvert = (float) ($mc['total_couvert'] ?? 0);
			$totalValor = (float) ($mc['total_valor'] ?? 0);
			$subtotal = (float) ($mc['subtotal'] ?? 0);
			$ocultarBotoes = ($ativo === 'Sim' && $aberta) ? '' : 'ocultar';
			$mostrarFechar = $aberta ? '' : 'ocultar';
			$podeClicar = $ativo === 'Sim';
			?>
			<div class="col-xs-12 col-sm-6 col-md-3 widget" style="margin-bottom: 12px;">
				<div class="r3_counter_box" style="position:relative; padding: 14px; border-radius: 10px; box-shadow: 0 3px 10px rgba(0,0,0,0.08);">
					<a href="#" class="<?= $e($mostrarFechar) ?>" onclick="fecharMesa(<?= $js($id) ?>, <?= $js($nome) ?>, <?= $js($obs) ?>, <?= $js($idAbertura) ?>, <?= $js(number_format($totalCouvert, 2, '.', '')) ?>, <?= $js(number_format($totalComissao, 2, '.', '')) ?>, <?= $js(number_format($subtotal, 2, '.', '')) ?>, <?= $js($garcon) ?>, <?= $js(number_format($totalMesa, 2, '.', '')) ?>, <?= $js(number_format($totalValor, 2, '.', '')) ?>); return false;" title="Fechar Mesa" style="position:absolute; top:4px; right:10px; color:#dc3545; font-size:22px; font-weight:700; text-decoration:none;">
						&times;
					</a>

					<div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
						<div <?= $podeClicar ? 'onclick="abrirMesa(' . $e($js($id)) . ', ' . $e($js($status)) . ', ' . $e($js($nome)) . ', ' . $e($js($obsF)) . ', ' . $e($js($idAbertura)) . ')" style="cursor:pointer; width:74px; height:74px; background-image:url(\'' . $e($asset('img/' . $imagemMesa)) . '\'); background-size:contain; background-repeat:no-repeat; background-position:center; display:flex; align-items:center; justify-content:center; font-size:24px; font-weight:700; color:#fff;"' : 'style="width:74px; height:74px; background-image:url(\'' . $e($asset('img/' . $imagemMesa)) . '\'); background-size:contain; background-repeat:no-repeat; background-position:center; display:flex; align-items:center; justify-content:center; font-size:24px; font-weight:700; color:#fff; opacity:0.65;"' ?>>
							<?= $e($nome) ?>
						</div>

						<div style="display:flex; flex-direction:column; gap:6px; align-items:flex-end;">
							<div style="display:flex; gap:6px;">
								<a class="<?= $e($ocultarBotoes) ?>" href="#" onclick="editarMesaAberta(<?= $js($idAbertura) ?>, <?= $js($id) ?>, <?= $js($nome) ?>, <?= $js($cliente) ?>, <?= $js($garcon) ?>, <?= $js($obs) ?>, <?= $js($pessoas) ?>); return false;" title="Editar Mesa">
									<img src="<?= $e($asset('img/editar.png')) ?>" width="22" height="22" alt="Editar">
								</a>

								<a class="<?= $e($ocultarBotoes) ?>" href="<?= $e($url('sistema/painel/rel/comprovante-mesa?id=' . $idAbertura)) ?>" title="Detalhamento da Mesa" target="_blank">
									<img src="<?= $e($asset('img/pdf.png')) ?>" width="22" height="22" alt="Comprovante">
								</a>

								<?php if ($podeClicar): ?>
									<a href="#" onclick="abrirMesa(<?= $js($id) ?>, <?= $js($status) ?>, <?= $js($nome) ?>, <?= $js($obsF) ?>, <?= $js($idAbertura) ?>); return false;" title="<?= $aberta ? 'Adicionar / Ver Itens' : 'Abrir Mesa' ?>">
										<img src="<?= $e($asset('img/plus.png')) ?>" width="22" height="22" alt="Itens">
									</a>
								<?php endif; ?>

								<a class="<?= $e($ocultarBotoes) ?>" href="#" onclick="adiantamentoMesa(<?= $js($id) ?>, <?= $js($nome) ?>, <?= $js($idAbertura) ?>); return false;" title="Adiantamento">
									<img src="<?= $e($asset('img/valor.png')) ?>" width="22" height="22" alt="Adiantamento">
								</a>
							</div>
							<?php if ($aberta && $cliente !== ''): ?>
								<small style="color:#444; font-weight:600;"><?= $e(mb_strimwidth($cliente, 0, 18, '...')) ?></small>
							<?php endif; ?>
						</div>
					</div>

					<hr style="margin: 10px 0 6px;">
					<div class="stats" align="center" style="min-height: 36px;">
						<small>
							<?php if ($aberta): ?>
								<span style="color:green; font-weight:700;">R$ <?= $e($totalMesaF) ?></span>
								<span style="color:red; font-size:11px; margin-left:4px;"><?= $e($statusTexto) ?></span>
								<span style="color:#0d6efd; font-size:12px; margin-left:4px;">
									<img src="<?= $e($asset('img/user.png')) ?>" width="14" height="14" alt=""> (<?= $pessoas ?>)
								</span>
								<br>
								<i><span style="color:#061f9c; font-size:12px;"><?= $e($nomeGarcon) ?></span></i>
							<?php else: ?>
								<span style="color:<?= $e($statusCor) ?>; font-size:12px; font-weight:600;"><?= $e($statusTexto) ?></span>
								<br>&nbsp;
							<?php endif; ?>
						</small>
					</div>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
<?php else: ?>
	Não possui mesas cadastradas! Cadastre mesas em <b>Cadastros → Mesas</b>.
<?php endif; ?>

<script type="text/javascript">
	function editarMesaAberta(idAbertura, idMesa, nomeMesa, cliente, garcon, obs, pessoas) {
		$('#titulo_abertura').text('Editar Mesa');
		$('#nome_da_mesa').text(nomeMesa);
		$('#id').val(idAbertura);
		$('#id_abertura').val(idMesa);
		$('#nome').val(cliente);
		$('#garcon').val(String(garcon)).change();
		$('#obs').val(obs);
		$('#pessoas').val(pessoas || 1);
		$('#modalAbertura').modal('show');
	}

	function abrirMesa(id, status, nome, obs, idAbertura) {
		if (status === 'Aberta' && idAbertura > 0) {
			abrirItensMesa(id, nome, obs, idAbertura);
			return;
		}
		limparCampos();
		$('#titulo_abertura').text('Abrir Mesa');
		$('#id_abertura').val(id);
		$('#nome_da_mesa').text(nome);
		$('#modalAbertura').modal('show');
	}

	function abrirItensMesa(id, nome, obs, idAbertura) {
		$('#nome_da_mesa_itens').text(nome);
		$('#obs_da_mesa_itens').text(obs);
		$('#id_itens').val(id);
		$('#id_abertura_mesa').val(idAbertura);
		$('#modalItens').modal('show');
		listarCarrinho();
	}

	function limparCampos() {
		$('#id').val('');
		$('#nome').val('');
		$('#obs').val('');
		$('#pessoas').val('1');
	}

	function fecharMesa(id, nome, obs, idAbertura, couvert, comissao, subtotal, garcon, totalItens, totalValor) {
		$('#id_fechamento').val(id);
		$('#id_ab_fechamento').val(idAbertura);
		$('#obs_fechamento').val(obs);
		$('#nome_da_mesa_fechamento').text(nome);
		$('#couvert_fechamento').val(couvert);
		$('#comissao_fechamento').val(comissao);
		$('#subtotal_fechamento').val(subtotal);
		$('#garcon_fechamento').val(String(garcon)).change();
		$('#total_itens_fechamento').val(totalItens);
		$('#total_valor_fechamento').val(totalValor || '0.00');
		$('#modalFechamento').modal('show');
	}

	function adiantamentoMesa(id, nome, idAbertura) {
		$('#nome_valor').text(nome);
		$('#id_valor').val(idAbertura);
		$('#mensagem-valor').text('');
		$('#modalValores').modal('show');
		setTimeout(function() {
			listarValores();
		}, 200);
	}
</script>
