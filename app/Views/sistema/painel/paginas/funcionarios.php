<?php $pag = 'funcionarios'; ?>
<a class="btn btn-primary" onclick="inserir()"><i class="fa fa-plus" aria-hidden="true"></i> Novo Funcionário</a>

<div class="bs-example widget-shadow" style="padding:15px" id="listar">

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
						<div class="col-md-6">
							<div class="form-group">
								<label for="nome">Nome</label>
								<input type="text" class="form-control" id="nome" name="nome" placeholder="Nome" required>
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">
								<label for="email">Email</label>
								<input type="email" class="form-control" id="email" name="email" placeholder="Email" required>
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-4">
							<div class="form-group">
								<label for="telefone">Telefone</label>
								<input type="text" class="form-control" id="telefone" name="telefone" placeholder="Telefone">
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label for="cpf">CPF</label>
								<input type="text" class="form-control" id="cpf" name="cpf" placeholder="CPF">
							</div>
						</div>

						<div class="col-md-4">
							<div class="form-group">
								<label for="cargo">Cargo</label>
								<select class="form-control sel2" id="cargo" name="cargo" style="width:100%;">
									<?php if (!empty($cargos)): ?>
										<?php foreach ($cargos as $c): ?>
											<option value="<?= $e((string) $c['nome']) ?>"><?= $e((string) $c['nome']) ?></option>
										<?php endforeach; ?>
									<?php else: ?>
										<option value="0">Cadastre um Cargo</option>
									<?php endif; ?>
								</select>
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label for="tipo_chave">Tipo Chave Pix</label>
								<select class="form-control" name="tipo_chave" id="tipo_chave">
									<option value="">Selecionar Chave</option>
									<option value="CPF">CPF</option>
									<option value="Telefone">Telefone</option>
									<option value="Email">Email</option>
									<option value="Código">Código</option>
									<option value="CNPJ">CNPJ</option>
								</select>
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">
								<label for="chave_pix">Chave Pix</label>
								<input type="text" class="form-control" id="chave_pix" name="chave_pix" placeholder="Chave Pix">
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-8">
							<div class="form-group">
								<label>Foto</label>
								<input class="form-control" type="file" name="foto" onChange="carregarImg();" id="foto">
							</div>
						</div>
						<div class="col-md-4">
							<div id="divImg">
								<img src="<?= $e($asset('painel/images/perfil/sem-foto.jpg')) ?>" width="80px" id="target">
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
					<div class="col-md-8">
						<span><b>Email: </b></span>
						<span id="email_dados"></span>
					</div>
					<div class="col-md-4">
						<span><b>Cadastro: </b></span>
						<span id="data_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-6">
						<span><b>CPF: </b></span>
						<span id="cpf_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Telefone: </b></span>
						<span id="telefone_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-6">
						<span><b>Nível: </b></span>
						<span id="nivel_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Ativo: </b></span>
						<span id="ativo_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-6">
						<span><b>Tipo Chave: </b></span>
						<span id="tipo_chave_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Chave Pix: </b></span>
						<span id="chave_pix_dados"></span>
					</div>
				</div>

				<div class="row">
					<div class="col-md-12" align="center">
						<img width="250px" id="target_mostrar">
					</div>
				</div>

			</div>
		</div>
	</div>
</div>

<!-- Modal Entregas-->
<div class="modal fade" id="modalEntregas" tabindex="-1" role="dialog" aria-labelledby="modalEntregasLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="modalEntregasLabel"><span id="nome_entrega"></span> / Total: <span class="text-danger" id="total_pagar"></span></h4>
				<button id="btn-fechar-entrega" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<div id="listar_entregas"></div>
				<input type="hidden" id="id_entrega">
			</div>
		</div>
	</div>
</div>

<!-- Modal Comissoes (Módulo 17)-->
<div class="modal fade" id="modalComissoes" tabindex="-1" role="dialog" aria-labelledby="modalComissoesLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="modalComissoesLabel"><span id="nome_comissao"></span> / Total: <span class="text-danger" id="total_pagar_comissoes"></span></h4>
				<button id="btn-fechar-comissao" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<div id="listar_comissoes"></div>
				<input type="hidden" id="id_comissao">
			</div>
		</div>
	</div>
</div>

<script type="text/javascript">var pag = <?= $json($pag) ?>;</script>
<script src="<?= $e($asset('painel/js/ajax.js')) ?>"></script>

<script type="text/javascript">
	function carregarImg() {
		var target = document.getElementById('target');
		var file = document.querySelector("#foto").files[0];
		var reader = new FileReader();

		reader.onloadend = function () {
			target.src = reader.result;
		};

		if (file) {
			reader.readAsDataURL(file);
		} else {
			target.src = "";
		}
	}

	function listarEntregas(id) {
		$.ajax({
			url: basePainelUrl + '/funcionarios/listar-entregas',
			method: 'POST',
			data: { id: id },
			dataType: 'html',
			success: function(result) {
				$('#listar_entregas').html(result);
			}
		});
	}

	function listarComissoes(id) {
		$.ajax({
			url: basePainelUrl + '/funcionarios/listar-comissoes',
			method: 'POST',
			data: { id: id },
			dataType: 'html',
			success: function(result) {
				$('#listar_comissoes').html(result);
			}
		});
	}
</script>
