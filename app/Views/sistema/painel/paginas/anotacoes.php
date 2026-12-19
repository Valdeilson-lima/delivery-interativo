<?php $pag = 'anotacoes'; ?>
<a class="btn btn-primary" onclick="inserir()"><i class="fa fa-plus" aria-hidden="true"></i> Nova Anotação</a>

<div class="bs-example widget-shadow" style="padding:15px" id="listar"></div>

<!-- Modal Inserir / Editar Anotação -->
<div class="modal fade" id="modalForm" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title"><span id="titulo_inserir">Nova Anotação</span></h4>
				<button id="btn-fechar" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top:-20px"><span aria-hidden="true">&times;</span></button>
			</div>
			<form id="form">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label for="titulo">Título</label>
								<input type="text" maxlength="250" class="form-control" id="titulo" name="titulo" placeholder="Título da anotação" required>
							</div>
						</div>
						<div class="col-md-3">
							<div class="form-group">
								<label for="mostrar_home">Mostrar na Home?</label>
								<select class="form-control" id="mostrar_home" name="mostrar_home">
									<option value="Não">Não</option>
									<option value="Sim">Sim</option>
								</select>
							</div>
						</div>
						<div class="col-md-3">
							<div class="form-group">
								<label for="privado">Privado?</label>
								<select class="form-control" id="privado" name="privado">
									<option value="Não">Não</option>
									<option value="Sim">Sim</option>
								</select>
							</div>
						</div>
					</div>
					<div class="form-group">
						<label for="msg">Conteúdo / Mensagem</label>
						<textarea class="form-control" id="msg" name="msg" rows="6" placeholder="Escreva sua anotação aqui..."></textarea>
					</div>
					<input type="hidden" name="id" id="id">
					<small><div id="mensagem" align="center"></div></small>
				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Salvar</button>
				</div>
			</form>
		</div>
	</div>
</div>

<!-- Modal Visualizar Anotação -->
<div class="modal fade" id="modalDados" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="titulo_dados"></h4>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top:-20px"><span aria-hidden="true">&times;</span></button>
			</div>
			<div class="modal-body">
				<small class="text-muted">Criada em <span id="data_dados"></span> por <span id="usuario_dados"></span></small>
				<hr>
				<div id="msg_dados" style="white-space: pre-wrap;"></div>
			</div>
		</div>
	</div>
</div>

<script type="text/javascript">var pag = "<?= $e($pag) ?>";</script>
<script src="<?= $e($asset('painel/js/ajax.js')) ?>"></script>
