<?php $pag = 'usuarios'; ?>
<a class="btn btn-primary" onclick="inserir()"><i class="fa fa-plus" aria-hidden="true"></i> Novo Usuário</a>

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
								<label for="cargo">Nível</label>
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
						<span><b>Senha: </b></span>
						<span id="senha_dados"></span>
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
						<span><b>Cadastro: </b></span>
						<span id="data_dados"></span>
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

<!-- Modal Permissões -->
<div class="modal fade" id="modalPermissoes" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title">
					Usuário: <span id="nome-usuario"></span>

					<span style="position:absolute; right:35px">
						<input class="form-check-input" type="checkbox" id="input-todos" onchange="marcarTodos()">
						<label class="">Marcar Todos</label>
					</span>
				</h4>

				<button id="btn-fechar-permissoes" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>

			<div class="modal-body">
				<div class="row" id="listar-permissoes">

				</div>

				<br>
				<input type="hidden" name="id" id="id-usuario">
				<small><div id="mensagem-permissao" align="center" class="mt-3"></div></small>
			</div>
		</div>
	</div>
</div>

<script type="text/javascript">var pag = "<?= $e($pag) ?>";</script>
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

	function listarPermissoes(id) {
		$.ajax({
			url: basePainelUrl + '/' + pag + '/listar-permissoes',
			method: 'POST',
			data: {id: id},
			dataType: 'html',
			success: function (result) {
				$('#listar-permissoes').html(result);
				$('#mensagem-permissao').text('');
			}
		});
	}

	function marcarTodos() {
		var checkbox = document.getElementById('input-todos');
		var usuario = $('#id-usuario').val();

		if (checkbox.checked) {
			adicionarPermissoes(usuario);
		} else {
			limparPermissoes(usuario);
		}
	}

	function adicionarPermissoes(id) {
		$.ajax({
			url: basePainelUrl + '/' + pag + '/add-permissoes',
			method: 'POST',
			data: {id: id},
			dataType: 'html',
			success: function () {
				listarPermissoes(id);
			}
		});
	}

	function limparPermissoes(id) {
		$.ajax({
			url: basePainelUrl + '/' + pag + '/limpar-permissoes',
			method: 'POST',
			data: {id: id},
			dataType: 'html',
			success: function () {
				listarPermissoes(id);
			}
		});
	}

	function adicionarPermissao(idpermissao, idusuario) {
		$.ajax({
			url: basePainelUrl + '/' + pag + '/add-permissao',
			method: 'POST',
			data: {idpermissao: idpermissao, idusuario: idusuario},
			dataType: 'html',
			success: function () {
				listarPermissoes(idusuario);
			}
		});
	}
</script>
