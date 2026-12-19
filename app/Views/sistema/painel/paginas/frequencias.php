<?php $pag = 'frequencias'; ?>
<a class="btn btn-primary" onclick="inserir()"><i class="fa fa-plus" aria-hidden="true"></i> Nova Frequência</a>

<div class="bs-example widget-shadow" style="padding:15px" id="listar"></div>

<div class="modal fade" id="modalForm" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title"><span id="titulo_inserir">Inserir Registro</span></h4>
				<button id="btn-fechar" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top:-20px"><span aria-hidden="true">&times;</span></button>
			</div>
			<form id="form">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-8">
							<div class="form-group">
								<label for="frequencia">Frequência</label>
								<input type="text" class="form-control" id="frequencia" name="frequencia" placeholder="Ex: Mensal" required>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label for="dias">Dias</label>
								<input type="number" class="form-control" id="dias" name="dias" placeholder="30" min="0" value="0" required>
							</div>
						</div>
					</div>
					<input type="hidden" name="id" id="id">
					<br><small><div id="mensagem" align="center"></div></small>
				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Salvar</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script type="text/javascript">var pag = "<?= $e($pag) ?>";</script>
<script src="<?= $e($asset('painel/js/ajax.js')) ?>"></script>
