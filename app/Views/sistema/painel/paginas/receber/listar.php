<?php if (!empty($contas)): ?>
	<small>
	<table class="table table-hover" id="tabela">
	<thead>
	<tr>
	<th>Descrição</th>
	<th class="esc">Valor</th>
	<th class="esc">Vencimento</th>
	<th class="esc">Data PGTO</th>
	<th class="esc">Usuário PGTO</th>
	<th class="esc">Cliente</th>
	<th class="esc">Arquivo</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($contas as $c): ?>
		<?php
		$id = (int) $c['id'];
		$descricao = (string) ($c['descricao'] ?? '');
		$valor = (string) ($c['valor'] ?? '0.00');
		$valorF = (string) ($c['valor_formatado'] ?? '0,00');
		$dataLancF = (string) ($c['data_lanc_formatada'] ?? '');
		$dataVenc = (string) ($c['data_venc'] ?? '');
		$dataVencF = (string) ($c['data_venc_formatada'] ?? '');
		$dataPgtoInput = (string) ($c['data_pgto_input'] ?? '');
		$dataPgtoF = (string) ($c['data_pgto_formatada'] ?? 'Pendente');
		$pessoa = (int) ($c['pessoa'] ?? 0);
		$nomePessoa = (string) ($c['nome_cliente'] ?? 'Nenhum!');
		$nomeUsuarioLanc = (string) ($c['nome_usuario_lanc'] ?? 'Sem Referência!');
		$nomeUsuarioPgto = (string) ($c['nome_usuario_baixa'] ?? 'Nenhum!');
		$foto = (string) ($c['foto'] ?: 'sem-foto.jpg');
		$thumb = (string) ($c['thumb_arquivo'] ?: 'sem-foto.jpg');
		$classeAlerta = (string) ($c['classe_alerta'] ?? '');
		$classeDebito = (string) ($c['classe_debito'] ?? '');
		$visivel = (string) ($c['visivel_baixa'] ?? '');
		$whats = (string) ($c['whats'] ?? '');
		$classeWhats = (string) ($c['classe_whats'] ?? 'ocultar');
		$classeCorWhats = (string) ($c['classe_cor_whats'] ?? 'text-danger');
		$textoWhats = rawurlencode("Ola, {$nomePessoa} Lembrete de vencimento de pagamento no dia: {$dataVencF} no valor de: R$ {$valorF}.");
		$frequencia = (int) ($c['frequencia'] ?? 0);
		$formaPgto = (string) ($c['forma_pgto'] ?? '');
		$obs = (string) ($c['obs'] ?? '');
		$pago = (string) ($c['pago'] ?? 'Não');
		$classeReciboTermico = $pago === 'Sim' ? '' : 'ocultar';
		?>
		<tr class="<?= $e($classeDebito) ?>">
			<td><i class="fa fa-square <?= $e($classeAlerta) ?>"></i> <?= $e($descricao) ?></td>
			<td class="esc">R$ <?= $e($valorF) ?></td>
			<td class="esc"><?= $e($dataVencF) ?></td>
			<td class="esc"><?= $e($dataPgtoF) ?></td>
			<td class="esc"><?= $e($nomeUsuarioPgto) ?></td>
			<td class="esc"><?= $e($nomePessoa) ?></td>
			<td><a href="<?= $e($asset('painel/images/contas/' . $foto)) ?>" target="_blank"><img src="<?= $e($asset('painel/images/contas/' . $thumb)) ?>" width="27px" class="mr-2"></a></td>
			<td>
				<big><a href="#" onclick="editar(<?= $js($id) ?>, <?= $js($descricao) ?>, <?= $js($pessoa) ?>, <?= $js($valor) ?>, <?= $js($dataVenc) ?>, <?= $js($dataPgtoInput) ?>, <?= $js($thumb) ?>, <?= $js($frequencia) ?>, <?= $js($formaPgto) ?>, <?= $js($obs) ?>); return false;" title="Editar Dados"><i class="fa fa-edit text-primary"></i></a></big>

				<big><a href="#" onclick="mostrar(<?= $js($descricao) ?>, <?= $js($valorF) ?>, <?= $js($dataLancF) ?>, <?= $js($dataVencF) ?>, <?= $js($dataPgtoF) ?>, <?= $js($nomeUsuarioLanc) ?>, <?= $js($nomeUsuarioPgto) ?>, <?= $js($thumb) ?>, <?= $js($nomePessoa) ?>, <?= $js($foto) ?>, <?= $js($formaPgto) ?>, <?= $js($frequencia) ?>, <?= $js($obs) ?>); return false;" title="Ver Dados"><i class="fa fa-info-circle text-secondary"></i></a></big>

				<li class="dropdown head-dpdn2" style="display: inline-block;">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-trash-o text-danger"></i></big></a>
					<ul class="dropdown-menu" style="margin-left:-230px;">
						<li>
							<div class="notification_desc2">
								<p>Confirmar Exclusão? <a href="#" onclick="excluir(<?= $js($id) ?>); return false;"><span class="text-danger">Sim</span></a></p>
							</div>
						</li>
					</ul>
				</li>

				<li class="dropdown head-dpdn2" style="display: inline-block;">
					<a title="Baixar Conta" href="#" class="dropdown-toggle <?= $e($visivel) ?>" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-check-square text-verde"></i></big></a>
					<ul class="dropdown-menu" style="margin-left:-230px;">
						<li>
							<div class="notification_desc2">
								<p>Confirmar Baixa na Conta? <a href="#" onclick="baixar(<?= $js($id) ?>); return false;"><span class="text-verde">Sim</span></a></p>
							</div>
						</li>
					</ul>
				</li>

				<big><a href="http://api.whatsapp.com/send?1=pt_BR&phone=<?= $e($whats) ?>&text=<?= $e($textoWhats) ?>" target="_blank" title="Abrir Whatsapp" class="<?= $e($classeWhats) ?>"><i class="fa fa-whatsapp <?= $e($classeCorWhats) ?>"></i></a></big>

				<big><a href="<?= $e($url('sistema/painel/rel/imp-recibo?id=' . $id)) ?>" target="_blank" title="Imprimir Recibo" class="<?= $e($classeReciboTermico) ?>"><i class="fa fa-print text-primary"></i></a></big>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
	<small><div align="center" id="mensagem-excluir"></div></small>
	</table>

	<br>
	<div align="right">Total Recebido: <span class="text-verde">R$ <?= $e((string) $totalRecebidoFormatado) ?></span></div>
	<div align="right">Total à Receber: <span class="text-danger">R$ <?= $e((string) $totalAReceberFormatado) ?></span></div>

	</small>
<?php else: ?>
	<small>Não possui nenhum registro Cadastrado!</small>
<?php endif; ?>

<script type="text/javascript">
	$(document).ready(function () {
		$('#tabela').DataTable({
			"ordering": false,
			"stateSave": true
		});
		$('#tabela_filter label input').focus();
	});

	function editar(id, descricao, pessoa, valor, data_venc, data_pgto, foto, frequencia, forma_pgto, obs) {
		$('#id').val(id);
		$('#descricao').val(descricao);
		$('#pessoa').val(pessoa).change();
		$('#valor').val(valor);
		$('#data_venc').val(data_venc);
		$('#data_pgto').val(data_pgto);
		$('#frequencia').val(frequencia || '0');
		$('#forma_pgto').val(forma_pgto || '');
		$('#obs').val(obs || '');

		$('#titulo_inserir').text('Editar Registro');
		$('#modalForm').modal('show');
		$('#foto').val('');
		$('#target').attr('src', basePainelAssets + '/images/contas/' + foto);
	}

	function limparCampos() {
		$('#id').val('');
		$('#descricao').val('');
		$('#pessoa').val('0').change();
		$('#valor').val('');
		$('#data_pgto').val('');
		$('#data_venc').val(<?= $json((string) $dataHoje) ?>);
		$('#frequencia').val('0');
		$('#forma_pgto').val('');
		$('#obs').val('');
		$('#foto').val('');
		$('#target').attr('src', basePainelAssets + '/images/contas/sem-foto.jpg');
	}

	function mostrar(descricao, valor, data_lanc, data_venc, data_pgto, usuario_lanc, usuario_pgto, foto, pessoa, link, forma_pgto, frequencia, obs) {
		$('#nome_dados').text(descricao);
		$('#valor_dados').text(valor);
		$('#data_lanc_dados').text(data_lanc);
		$('#data_venc_dados').text(data_venc);
		$('#data_pgto_dados').text(data_pgto);
		$('#usuario_lanc_dados').text(usuario_lanc);
		$('#usuario_baixa_dados').text(usuario_pgto);
		$('#pessoa_dados').text(pessoa);
		$('#forma_pgto_dados').text(forma_pgto || 'Não informada');
		$('#frequencia_dados').text(frequencia > 0 ? frequencia + ' dias' : 'Nenhuma');
		$('#obs_dados').text(obs || 'Nenhuma');

		$('#link_mostrar').attr('href', basePainelAssets + '/images/contas/' + link);
		$('#target_mostrar').attr('src', basePainelAssets + '/images/contas/' + foto);

		$('#modalDados').modal('show');
	}
</script>
