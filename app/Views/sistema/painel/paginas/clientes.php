<?php $pag = 'clientes'; ?>
<div style="margin-bottom: 10px;">
	<a class="btn btn-primary" onclick="inserir()"><i class="fa fa-plus" aria-hidden="true"></i> Novo Cliente</a>
	<a class="btn btn-success" href="<?= $e($url('sistema/painel/rel/excel-clientes')) ?>" target="_blank" style="margin-left: 6px;"><i class="fa fa-file-excel-o" aria-hidden="true"></i> Exportar Excel</a>
</div>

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
								<label for="telefone">Telefone</label>
								<input type="text" class="form-control" id="telefone" name="telefone" placeholder="Telefone" required>
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-9">
							<div class="form-group">
								<label for="rua">Rua</label>
								<input type="text" class="form-control" id="rua" name="rua" placeholder="Rua">
							</div>
						</div>
						<div class="col-md-3">
							<div class="form-group">
								<label for="numero">Número</label>
								<input type="text" class="form-control" id="numero" name="numero" placeholder="Número">
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label for="complemento">Complemento</label>
								<input type="text" class="form-control" id="complemento" name="complemento" placeholder="Complemento">
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label for="bairro">Bairro / Localidade</label>
								<select class="form-control sel2" id="bairro" name="bairro" style="width:100%;">
									<?php if (!empty($bairros)): ?>
										<?php foreach ($bairros as $b): ?>
											<option value="<?= $e((string) $b['nome']) ?>"><?= $e((string) $b['nome']) ?></option>
										<?php endforeach; ?>
									<?php else: ?>
										<option value="0">Cadastre um Bairro</option>
									<?php endif; ?>
								</select>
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
						<span><b>Telefone: </b></span>
						<span id="telefone_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Data: </b></span>
						<span id="data_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-8">
						<span><b>Rua: </b></span>
						<span id="rua_dados"></span>
					</div>
					<div class="col-md-4">
						<span><b>Número: </b></span>
						<span id="numero_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-6">
						<span><b>Complemento: </b></span>
						<span id="complemento_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Localidade: </b></span>
						<span id="bairro_dados"></span>
					</div>
				</div>

			</div>
		</div>
	</div>
</div>

<script type="text/javascript">var pag = "<?= $e($pag) ?>";</script>
<script src="<?= $e($asset('painel/js/ajax.js')) ?>"></script>

<script type="text/javascript">
	$(document).ready(function() {
		$('.sel2').select2({
			dropdownParent: $('#modalForm')
		});
	});
</script>
