<?php if (!empty($compras)): ?>
	<small>
	<table class="table table-hover" id="tabela">
	<thead>
	<tr>
	<th>Produto</th>
	<th class="esc">Valor</th>
	<th class="esc">Vencimento</th>
	<th class="esc">Data PGTO</th>
	<th class="esc">Fornecedor</th>
	<th class="esc">Arquivo</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($compras as $c): ?>
		<?php
		$id = (int) $c['id'];
		$descricao = (string) ($c['descricao'] ?? '');
		$valorF = (string) ($c['valor_formatado'] ?? '0,00');
		$dataLancF = (string) ($c['data_lanc_formatada'] ?? '');
		$dataVencF = (string) ($c['data_venc_formatada'] ?? '');
		$dataPgtoF = (string) ($c['data_pgto_formatada'] ?? 'Pendente');
		$nomePessoa = (string) ($c['nome_fornecedor'] ?? 'Nenhum!');
		$telefonePessoa = (string) ($c['telefone_fornecedor_exibicao'] ?? 'Nenhum');
		$nomeUsuarioLanc = (string) ($c['nome_usuario_lanc'] ?? 'Sem Referência!');
		$nomeUsuarioPgto = (string) ($c['nome_usuario_baixa'] ?? 'Nenhum!');
		$foto = (string) ($c['foto'] ?: 'sem-foto.jpg');
		$thumb = (string) ($c['thumb_arquivo'] ?: 'sem-foto.jpg');
		$classeAlerta = (string) ($c['classe_alerta'] ?? '');
		$classeDebito = (string) ($c['classe_debito'] ?? '');
		$visivel = (string) ($c['visivel_baixa'] ?? '');
		?>
		<tr class="<?= $e($classeDebito) ?>">
			<td><i class="fa fa-square <?= $e($classeAlerta) ?>"></i> <?= $e($descricao) ?></td>
			<td class="esc">R$ <?= $e($valorF) ?></td>
			<td class="esc"><?= $e($dataVencF) ?></td>
			<td class="esc"><?= $e($dataPgtoF) ?></td>
			<td class="esc"><?= $e($nomePessoa) ?></td>
			<td><a href="<?= $e($asset('painel/images/contas/' . $foto)) ?>" target="_blank"><img src="<?= $e($asset('painel/images/contas/' . $thumb)) ?>" width="27px" class="mr-2"></a></td>
			<td>
				<big><a href="#" onclick="mostrar(<?= $js($descricao) ?>, <?= $js($valorF) ?>, <?= $js($dataLancF) ?>, <?= $js($dataVencF) ?>, <?= $js($dataPgtoF) ?>, <?= $js($nomeUsuarioLanc) ?>, <?= $js($nomeUsuarioPgto) ?>, <?= $js($thumb) ?>, <?= $js($nomePessoa) ?>, <?= $js($foto) ?>, <?= $js($telefonePessoa) ?>); return false;" title="Ver Dados"><i class="fa fa-info-circle text-secondary"></i></a></big>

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
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
	<small><div align="center" id="mensagem-excluir"></div></small>
	</table>

	<br>
	<div align="right">Total Pago: <span class="text-verde">R$ <?= $e((string) $totalPagoFormatado) ?></span></div>
	<div align="right">Total à Pagar: <span class="text-danger">R$ <?= $e((string) $totalAPagarFormatado) ?></span></div>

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

	function limparCampos() {
		$('#id').val('');
		$('#pessoa').val('0').change();
		$('#valor').val('');
		$('#data_pgto').val('');
		$('#data_venc').val(<?= $json((string) $dataHoje) ?>);
		$('#foto').val('');
		$('#quantidade').val('1');
		$('#target').attr('src', basePainelAssets + '/images/contas/sem-foto.jpg');
	}

	function mostrar(descricao, valor, data_lanc, data_venc, data_pgto, usuario_lanc, usuario_pgto, foto, pessoa, link, telefone) {
		$('#nome_dados').text(descricao);
		$('#valor_dados').text(valor);
		$('#data_lanc_dados').text(data_lanc);
		$('#data_venc_dados').text(data_venc);
		$('#data_pgto_dados').text(data_pgto);
		$('#usuario_lanc_dados').text(usuario_lanc);
		$('#usuario_baixa_dados').text(usuario_pgto);
		$('#pessoa_dados').text(pessoa);
		$('#telefone_dados').text(telefone);

		$('#link_mostrar').attr('href', basePainelAssets + '/images/contas/' + link);
		$('#target_mostrar').attr('src', basePainelAssets + '/images/contas/' + foto);

		$('#modalDados').modal('show');
	}
</script>
