<?php
$pag = 'pagar';
$dataHoje = (string) ($dataAtual ?? date('Y-m-d'));
$dataOntem = (string) ($dataOntem ?? date('Y-m-d', strtotime('-1 day')));
$dataInicioMes = (string) ($dataInicioMes ?? date('Y-m-01'));
$dataFinalMes = (string) ($dataFinalMes ?? date('Y-m-t'));
$fornecedoresLista = is_array($fornecedores ?? null) ? $fornecedores : [];
$funcionariosLista = is_array($funcionarios ?? null) ? $funcionarios : [];
$frequenciasLista = is_array($frequencias ?? null) ? $frequencias : [];
$formasPgtoLista = is_array($formasPgto ?? null) ? $formasPgto : [];
?>

<div class="">
	<a class="btn btn-primary" onclick="inserir()"><i class="fa fa-plus" aria-hidden="true"></i> Nova Conta</a>
</div>

<div class="bs-example widget-shadow" style="padding:15px">

	<div class="row">
		<div class="col-md-5" style="margin-bottom:5px;">
			<div style="float:left; margin-right:10px"><span><small><i title="Data de Vencimento Inicial" class="fa fa-calendar-o"></i></small></span></div>
			<div style="float:left; margin-right:20px">
				<input type="date" class="form-control" name="data-inicial" id="data-inicial-caixa" value="<?= $e($dataInicioMes) ?>" required>
			</div>

			<div style="float:left; margin-right:10px"><span><small><i title="Data de Vencimento Final" class="fa fa-calendar-o"></i></small></span></div>
			<div style="float:left; margin-right:30px">
				<input type="date" class="form-control" name="data-final" id="data-final-caixa" value="<?= $e($dataFinalMes) ?>" required>
			</div>
		</div>

		<div class="col-md-2" style="margin-top:5px;" align="center">
			<div>
				<small>
					<a title="Conta de Ontem" class="text-muted" href="#" onclick="valorData(<?= $js($dataOntem) ?>, <?= $js($dataOntem) ?>); return false;"><span>Ontem</span></a> /
					<a title="Conta de Hoje" class="text-muted" href="#" onclick="valorData(<?= $js($dataHoje) ?>, <?= $js($dataHoje) ?>); return false;"><span>Hoje</span></a> /
					<a title="Conta do Mês" class="text-muted" href="#" onclick="valorData(<?= $js($dataInicioMes) ?>, <?= $js($dataFinalMes) ?>); return false;"><span>Mês</span></a>
				</small>
			</div>
		</div>

		<div class="col-md-3" style="margin-top:5px;" align="center">
			<div>
				<small>
					<a title="Todas as Contas" class="text-muted" href="#" onclick="buscarContas(''); return false;"><span>Todas</span></a> /
					<a title="Contas Pendentes" class="text-muted" href="#" onclick="buscarContas('Não'); return false;"><span>Pendentes</span></a> /
					<a title="Contas Pagas" class="text-muted" href="#" onclick="buscarContas('Sim'); return false;"><span>Pagas</span></a>
				</small>
			</div>
		</div>

		<input type="hidden" id="buscar-contas">
	</div>

	<hr>
	<div id="listar">

	</div>

</div>

<!-- Modal Inserir-->
<div class="modal fade" id="modalForm" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title"><span id="titulo_inserir"></span></h4>
				<button id="btn-fechar" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<form id="form">
				<div class="modal-body">

					<div class="row">
						<div class="col-md-12">
							<div class="form-group">
								<label for="descricao">Descrição</label>
								<input type="text" class="form-control" id="descricao" name="descricao" placeholder="Descrição da Conta">
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label for="pessoa">Fornecedor</label>
								<select class="form-control sel2" id="pessoa" name="pessoa" style="width:100%;">
									<option value="0">Selecione um Fornecedor</option>
									<?php foreach ($fornecedoresLista as $forn): ?>
										<option value="<?= (int) $forn['id'] ?>"><?= $e((string) $forn['nome']) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label for="funcionario">Funcionário</label>
								<select class="form-control sel2" id="funcionario" name="funcionario" style="width:100%;">
									<option value="0">Selecione um Funcionário</option>
									<?php foreach ($funcionariosLista as $func): ?>
										<option value="<?= (int) $func['id'] ?>"><?= $e((string) $func['nome']) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-4">
							<div class="form-group">
								<label for="valor">Valor</label>
								<input type="text" class="form-control" id="valor" name="valor" placeholder="Valor" required>
							</div>
						</div>

						<div class="col-md-4">
							<div class="form-group">
								<label for="data_venc">Vencimento</label>
								<input type="date" class="form-control" id="data_venc" name="data_venc" value="<?= $e($dataHoje) ?>">
							</div>
						</div>

						<div class="col-md-4">
							<div class="form-group">
								<label for="data_pgto">Pago Em</label>
								<input type="date" class="form-control" id="data_pgto" name="data_pgto">
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label for="frequencia">Frequência</label>
								<select class="form-control" id="frequencia" name="frequencia">
									<?php foreach ($frequenciasLista as $freq): ?>
										<option value="<?= (int) ($freq['dias'] ?? 0) ?>"><?= $e((string) ($freq['frequencia'] ?? 'Nenhuma')) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label for="forma_pgto">Forma de Pagamento</label>
								<select class="form-control" id="forma_pgto" name="forma_pgto">
									<option value="">Selecione</option>
									<?php foreach ($formasPgtoLista as $fp): ?>
										<option value="<?= $e((string) ($fp['nome'] ?? '')) ?>"><?= $e((string) ($fp['nome'] ?? '')) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-12">
							<div class="form-group">
								<label for="obs">Observações</label>
								<input type="text" class="form-control" id="obs" name="obs" placeholder="Observações da conta">
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-8">
							<div class="form-group">
								<label>Arquivo</label>
								<input class="form-control" type="file" name="foto" onChange="carregarImg();" id="foto">
							</div>
						</div>
						<div class="col-md-4">
							<div id="divImg">
								<img src="<?= $e($asset('painel/images/contas/sem-foto.jpg')) ?>" width="80px" id="target">
							</div>
						</div>
					</div>

					<input type="hidden" name="id" id="id">

					<br>
					<small><div id="mensagem" align="center"></div></small>
				</div>

				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Salvar</button>
				</div>
			</form>
		</div>
	</div>
</div>

<!-- Modal Dados-->
<div class="modal fade" id="modalDados" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="exampleModalLabel"><span id="nome_dados"></span></h4>
				<button id="btn-fechar-dados" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>

			<div class="modal-body">

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-6">
						<span><b>Valor : </b></span>
						<span id="valor_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Data Lançamento: </b></span>
						<span id="data_lanc_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-6">
						<span><b>Data Vencimento: </b></span>
						<span id="data_venc_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Data PGTO: </b></span>
						<span id="data_pgto_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-6">
						<span><b>Usuário Lanc: </b></span>
						<span id="usuario_lanc_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Usuário Baixa: </b></span>
						<span id="usuario_baixa_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-6">
						<span><b>Fornecedor: </b></span>
						<span id="pessoa_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Funcionário: </b></span>
						<span id="nome_func_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-6">
						<span><b>Forma PGTO: </b></span>
						<span id="forma_pgto_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Frequência (dias): </b></span>
						<span id="frequencia_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-12">
						<span><b>Observações: </b></span>
						<span id="obs_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-12">
						<span><b>Chave Pix: </b></span>
						<span id="chave_dados"></span>
					</div>
				</div>

				<div class="row">
					<div class="col-md-12" align="center">
						<a id="link_mostrar" target="_blank" title="Clique para abrir o arquivo!">
							<img width="150px" id="target_mostrar">
						</a>
					</div>
				</div>

			</div>
		</div>
	</div>
</div>

<script type="text/javascript">var pag = <?= $json($pag) ?>;</script>
<script src="<?= $e($asset('painel/js/ajax.js')) ?>"></script>

<script type="text/javascript">
	$(document).ready(function() {
		$('.sel2').select2({
			dropdownParent: $('#modalForm')
		});
	});

	function carregarImg() {
		var target = document.getElementById('target');
		var file = document.querySelector("#foto").files[0];

		if (!file) {
			target.src = "";
			return;
		}

		var ext = (file.name.split('.').pop() || '').toLowerCase();
		if (ext === 'pdf') {
			$('#target').attr('src', basePainelAssets + '/images/pdf.png');
			return;
		}
		if (ext === 'rar' || ext === 'zip') {
			$('#target').attr('src', basePainelAssets + '/images/rar.png');
			return;
		}

		var reader = new FileReader();
		reader.onloadend = function () {
			target.src = reader.result;
		};
		reader.readAsDataURL(file);
	}

	function valorData(dataInicio, dataFinal) {
		$('#data-inicial-caixa').val(dataInicio);
		$('#data-final-caixa').val(dataFinal);
		listar();
	}

	$('#data-inicial-caixa').change(function() {
		listar();
	});

	$('#data-final-caixa').change(function() {
		listar();
	});

	function listar() {
		var dataInicial = $('#data-inicial-caixa').val();
		var dataFinal = $('#data-final-caixa').val();
		var status = $('#buscar-contas').val();

		$.ajax({
			url: painelEndpoint('listar'),
			method: 'POST',
			data: { dataInicial: dataInicial, dataFinal: dataFinal, status: status },
			dataType: "html",
			success: function(result) {
				$("#listar").html(result);
				$('#mensagem-excluir').text('');
			}
		});
	}

	function buscarContas(status) {
		$('#buscar-contas').val(status);
		listar();
	}

	function baixar(id) {
		$.ajax({
			url: painelEndpoint('baixar'),
			method: 'POST',
			data: { id: id },
			dataType: "text",
			success: function(mensagem) {
				if (mensagem.trim() == "Baixado com Sucesso") {
					listar();
				} else {
					$('#mensagem-excluir').addClass('text-danger');
					$('#mensagem-excluir').text(mensagem);
				}
			}
		});
	}
</script>
