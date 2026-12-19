<?php $pag = 'produtos'; ?>
<div class="row" style="margin-bottom: 12px; align-items: center;">
	<div class="col-md-4">
		<a class="btn btn-primary" onclick="inserir()"><i class="fa fa-plus" aria-hidden="true"></i> Novo Produto</a>
	</div>
	<div class="col-md-4">
		<select class="form-control" id="busca_categoria" onchange="buscarPorCategoria()">
			<option value="0">Filtrar por Categoria (Todas)</option>
			<?php foreach ($categorias ?? [] as $catFiltro): ?>
				<option value="<?= (int) $catFiltro['id'] ?>"><?= $e((string) $catFiltro['nome']) ?></option>
			<?php endforeach; ?>
		</select>
	</div>
</div>

<div class="bs-example widget-shadow" style="padding:15px" id="listar">

</div>

<!-- Modal Inserir-->
<div class="modal fade" id="modalForm" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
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
						<div class="col-md-7">
							<div class="form-group">
								<label for="nome">Nome</label>
								<input type="text" class="form-control" id="nome" name="nome" placeholder="Nome" required>
							</div>
						</div>

						<div class="col-md-5">
							<div class="form-group">
								<label for="categoria">Categoria</label>
								<select class="form-control sel2" id="categoria" name="categoria" style="width:100%;">
									<?php if (!empty($categorias)): ?>
										<?php foreach ($categorias as $cat): ?>
											<option value="<?= (int) $cat['id'] ?>"><?= $e((string) $cat['nome']) ?></option>
										<?php endforeach; ?>
									<?php else: ?>
										<option value="0">Cadastre uma Categoria</option>
									<?php endif; ?>
								</select>
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-12">
							<div class="form-group">
								<label for="descricao">Descrição <small>(Até 1000 Caracteres)</small></label>
								<input maxlength="1000" type="text" class="form-control" id="descricao" name="descricao" placeholder="Descrição do Produto">
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-3">
							<div class="form-group">
								<label for="valor_compra">Valor Compra</label>
								<input type="text" class="form-control" id="valor_compra" name="valor_compra" placeholder="Valor Compra">
							</div>
						</div>

						<div class="col-md-3">
							<div class="form-group">
								<label for="valor_venda">Valor Venda</label>
								<input type="text" class="form-control" id="valor_venda" name="valor_venda" placeholder="Valor Venda">
							</div>
						</div>

						<div class="col-md-3">
							<div class="form-group">
								<label for="nivel_estoque">Alerta Estoque</label>
								<input type="number" class="form-control" id="nivel_estoque" name="nivel_estoque" placeholder="Nível Mínimo">
							</div>
						</div>

						<div class="col-md-3">
							<div class="form-group">
								<label for="tem_estoque">Tem Estoque?</label>
								<select class="form-control sel2" id="tem_estoque" name="tem_estoque" style="width:100%;">
									<option value="Sim">Sim</option>
									<option value="Não">Não</option>
								</select>
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-2">
							<div class="form-group">
								<label for="guarnicoes">Qtd Guarn.</label>
								<input type="number" class="form-control" id="guarnicoes" name="guarnicoes" placeholder="Se Houver" value="0">
							</div>
						</div>
						<div class="col-md-2">
							<div class="form-group">
								<label for="promocao">Promoção?</label>
								<select class="form-control" id="promocao" name="promocao" style="width:100%;">
									<option value="Não">Não</option>
									<option value="Sim">Sim</option>
								</select>
							</div>
						</div>
						<div class="col-md-2">
							<div class="form-group">
								<label for="val_promocional">Valor Promoção</label>
								<input type="text" class="form-control" id="val_promocional" name="val_promocional" placeholder="0,00">
							</div>
						</div>
						<div class="col-md-2">
							<div class="form-group">
								<label for="combo">Combo?</label>
								<select class="form-control" id="combo" name="combo" style="width:100%;">
									<option value="Não">Não</option>
									<option value="Sim">Sim</option>
								</select>
							</div>
						</div>
						<div class="col-md-2">
							<div class="form-group">
								<label for="delivery">Delivery?</label>
								<select class="form-control" id="delivery" name="delivery" style="width:100%;">
									<option value="Sim">Sim</option>
									<option value="Não">Não</option>
								</select>
							</div>
						</div>
						<div class="col-md-2">
							<div class="form-group">
								<label for="preparado">Cozinha?</label>
								<select class="form-control" id="preparado" name="preparado" style="width:100%;">
									<option value="Sim">Sim</option>
									<option value="Não">Não</option>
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
								<img src="<?= $e($asset('painel/images/produtos/sem-foto.jpg')) ?>" width="80px" id="target">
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
					<div class="col-md-7">
						<span><b>Categoria: </b></span>
						<span id="categoria_dados"></span>
					</div>
					<div class="col-md-5">
						<span><b>Valor Compra: </b></span>
						<span id="valor_compra_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-7">
						<span><b>Valor Venda: </b></span>
						<span id="valor_venda_dados"></span>
					</div>
					<div class="col-md-5">
						<span><b>Estoque: </b></span>
						<span id="estoque_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-6">
						<span><b>Alerta Nível Mínimo Estoque: </b></span>
						<span id="nivel_estoque_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Tem Estoque: </b></span>
						<span id="tem_estoque_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-4">
						<span><b>Promoção: </b></span>
						<span id="promocao_dados"></span>
					</div>
					<div class="col-md-4">
						<span><b>Val. Promo: </b></span>
						<span id="val_promocional_dados"></span>
					</div>
					<div class="col-md-4">
						<span><b>Combo: </b></span>
						<span id="combo_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-6">
						<span><b>Preparar Cozinha: </b></span>
						<span id="preparado_dados"></span>
					</div>
					<div class="col-md-6">
						<span><b>Delivery: </b></span>
						<span id="delivery_dados"></span>
					</div>
				</div>

				<div class="row" style="border-bottom: 1px solid #cac7c7;">
					<div class="col-md-12">
						<span><b>Descrição: </b></span>
						<span id="descricao_dados"></span>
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

<!-- Modal Saida-->
<div class="modal fade" id="modalSaida" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="exampleModalLabel"><span id="nome_saida"></span></h4>
				<button id="btn-fechar-saida" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>

			<div class="modal-body">
				<form id="form-saida">
					<div class="row">
						<div class="col-md-4">
							<div class="form-group">
								<input type="number" class="form-control" id="quantidade_saida" name="quantidade_saida" placeholder="Quantidade Saída" required>
							</div>
						</div>
						<div class="col-md-5">
							<div class="form-group">
								<input type="text" class="form-control" id="motivo_saida" name="motivo_saida" placeholder="Motivo Saída" required>
							</div>
						</div>
						<div class="col-md-3">
							<button type="submit" class="btn btn-primary">Salvar</button>
						</div>
					</div>
					<input type="hidden" id="id_saida" name="id">
					<input type="hidden" id="estoque_saida" name="estoque">
				</form>

				<br>
				<small><div id="mensagem-saida" align="center"></div></small>
			</div>
		</div>
	</div>
</div>

<!-- Modal Entrada-->
<div class="modal fade" id="modalEntrada" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="exampleModalLabel"><span id="nome_entrada"></span></h4>
				<button id="btn-fechar-entrada" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>

			<div class="modal-body">
				<form id="form-entrada">
					<div class="row">
						<div class="col-md-4">
							<div class="form-group">
								<input type="number" class="form-control" id="quantidade_entrada" name="quantidade_entrada" placeholder="Quantidade Entrada" required>
							</div>
						</div>
						<div class="col-md-5">
							<div class="form-group">
								<input type="text" class="form-control" id="motivo_entrada" name="motivo_entrada" placeholder="Motivo Entrada" required>
							</div>
						</div>
						<div class="col-md-3">
							<button type="submit" class="btn btn-primary">Salvar</button>
						</div>
					</div>
					<input type="hidden" id="id_entrada" name="id">
					<input type="hidden" id="estoque_entrada" name="estoque">
				</form>

				<br>
				<small><div id="mensagem-entrada" align="center"></div></small>
			</div>
		</div>
	</div>
</div>

<!-- Modal Variações-->
<div class="modal fade" id="modalVariacoes" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_nome_var"></span></h4>
				<button id="btn-fechar-var" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>

			<div class="modal-body">
				<form id="form-var">
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label for="variacao">Variação</label>
								<div id="listar_var_cat"></div>
							</div>
						</div>
						<div class="col-md-3">
							<div class="form-group">
								<label for="valor_var">Valor</label>
								<input type="text" class="form-control" id="valor_var" name="valor" placeholder="50,00" required>
							</div>
						</div>
						<div class="col-md-3" style="margin-top: 20px">
							<button type="submit" id="btn_var" class="btn btn-primary">Salvar</button>
						</div>
					</div>
					<input type="hidden" id="id_var" name="id">
					<input type="hidden" id="id_it_var" name="id_item">
				</form>

				<br>
				<small><div id="mensagem-var" align="center"></div></small>
				<hr>
				<div id="listar-var"></div>
			</div>
		</div>
	</div>
</div>

<!-- Modal Ingredientes-->
<div class="modal fade" id="modalIngredientes" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_nome_ing"></span></h4>
				<button id="btn-fechar-ing" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>

			<div class="modal-body">
				<form id="form-ing">
					<div class="row">
						<div class="col-md-8">
							<div class="form-group">
								<input maxlength="50" type="text" class="form-control" id="ingrediente" name="nome" placeholder="Ingrediente" required>
							</div>
						</div>
						<div class="col-md-4">
							<button type="submit" class="btn btn-primary">Salvar</button>
						</div>
					</div>
					<input type="hidden" id="id_ing" name="id">
				</form>

				<br>
				<small><div id="mensagem-ing" align="center"></div></small>
				<hr>
				<div id="listar-ing"></div>
			</div>
		</div>
	</div>
</div>

<!-- Modal Adicionais-->
<div class="modal fade" id="modalAdicionais" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_nome_adc"></span></h4>
				<button id="btn-fechar-adc" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>

			<div class="modal-body">
				<form id="form-adc">
					<div class="row">
						<div class="col-md-5">
							<div class="form-group">
								<input maxlength="50" type="text" class="form-control" id="nome_adc" name="nome" placeholder="Nome" required>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<input maxlength="50" type="text" class="form-control" id="valor_adc" name="valor" placeholder="Valor" required>
							</div>
						</div>
						<div class="col-md-3">
							<button type="submit" class="btn btn-primary">Salvar</button>
						</div>
					</div>
					<input type="hidden" id="id_adc" name="id">
				</form>

				<br>
				<small><div id="mensagem-adc" align="center"></div></small>
				<hr>
				<div id="listar-adc"></div>
			</div>
		</div>
	</div>
</div>

<!-- Modal Grades (Módulo 14) -->
<div class="modal fade" id="modalGrades" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title"><span id="titulo_nome_grades"></span></h4>
				<button id="btn-fechar-grades" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<form id="form-grades">
					<div class="row">
						<div class="col-md-4">
							<div class="form-group">
								<label>Texto / Título</label>
								<input maxlength="70" type="text" class="form-control" id="texto_grade" name="texto" placeholder="Ex: Selecione um Tamanho" required>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label>Nome no Comprovante</label>
								<input maxlength="70" type="text" class="form-control" id="nome_comprovante_grade" name="nome_comprovante" placeholder="Ex: Tamanho">
							</div>
						</div>
						<div class="col-md-2">
							<div class="form-group">
								<label>É Adicional?</label>
								<select class="form-control" id="adicional_grade_flag" name="adicional">
									<option value="Não">Não</option>
									<option value="Sim">Sim</option>
								</select>
							</div>
						</div>
						<div class="col-md-2">
							<div class="form-group">
								<label>Limite</label>
								<input type="number" class="form-control" id="limite_grade" name="limite" value="0" min="0">
							</div>
						</div>
					</div>
					<div class="row">
						<div class="col-md-5">
							<div class="form-group">
								<label>Tipo de Item</label>
								<select class="form-control" id="tipo_item_grade" name="tipo_item">
									<option value="Único">Seleção Única (Radio)</option>
									<option value="Múltiplo">Múltiplo (Quantidade +/-)</option>
									<option value="1 de Cada">1 de Cada (Checkbox)</option>
									<option value="Variação">Variação (Tamanho)</option>
								</select>
							</div>
						</div>
						<div class="col-md-5">
							<div class="form-group">
								<label>Tipo de Valor</label>
								<select class="form-control" id="valor_item_grade" name="valor_item">
									<option value="Agregado">Agregado (Soma ao Produto)</option>
									<option value="Único">Único (Define o Valor)</option>
									<option value="Produto">Produto (Multiplica pelo Valor)</option>
									<option value="Sem Valor">Sem Valor</option>
								</select>
							</div>
						</div>
						<div class="col-md-2" style="margin-top: 22px">
							<button id="btn_grade" type="submit" class="btn btn-primary">Salvar</button>
						</div>
					</div>
					<input type="hidden" id="id_grades" name="id">
					<input type="hidden" id="id_grade_editar" name="id_grade_editar">
				</form>
				<br>
				<small><div id="mensagem-grades" align="center"></div></small>
				<hr>
				<div id="listar-grades"></div>
			</div>
		</div>
	</div>
</div>

<!-- Modal Itens da Grade (Módulo 14) -->
<div class="modal fade" id="modalItens" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title"><span id="titulo_nome_itens"></span></h4>
				<button id="btn-fechar-itens" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<form id="form-itens">
					<div class="row">
						<div class="col-md-12" id="div_nome">
							<div class="form-group">
								<label>Nome do Item</label>
								<input maxlength="70" type="text" class="form-control" id="texto_item_grade" name="texto" placeholder="Ex: Bacon / Grande">
							</div>
						</div>
						<div class="col-md-12" id="div_adicional" style="display:none;">
							<div class="form-group">
								<label>Escolher Adicional</label>
								<select class="form-control" id="adicional_grade" name="adicional" style="width:100%;" onchange="alterarValorAdicional()">
									<option value="">Selecione um Adicional</option>
									<?php foreach (($adicionaisGlobais ?? []) as $adcG): ?>
										<option value="<?= (int) ($adcG['id'] ?? 0) ?>"><?= $e((string) ($adcG['nome'] ?? '')) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
					</div>
					<div class="row">
						<div class="col-md-5">
							<div class="form-group">
								<label>Valor</label>
								<input type="text" class="form-control" id="valor_item_g" name="valor" value="0" placeholder="0,00">
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label>Limite</label>
								<input type="number" class="form-control" id="limite_item_g" name="limite" value="0" min="0">
							</div>
						</div>
						<div class="col-md-3" style="margin-top: 22px">
							<button id="btn_itens" type="submit" class="btn btn-primary">Salvar</button>
						</div>
					</div>
					<input type="hidden" id="id_item" name="id">
					<input type="hidden" id="id_item_produto" name="id_item_produto">
					<input type="hidden" id="e_adicional" name="e_adicional" value="Não">
					<input type="hidden" id="id_item_editar" name="id_item_editar">
				</form>
				<br>
				<small><div id="mensagem-itens" align="center"></div></small>
				<hr>
				<div id="listar-itens"></div>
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

	$("#form-saida").submit(function (event) {
		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: painelEndpoint('saida'),
			type: 'POST',
			data: formData,
			success: function (mensagem) {
				$('#mensagem-saida').text('');
				$('#mensagem-saida').removeClass();
				if (mensagem.trim() == "Salvo com Sucesso") {
					$('#btn-fechar-saida').click();
					$('#quantidade_saida').val('');
					$('#motivo_saida').val('');
					listar();
				} else {
					$('#mensagem-saida').addClass('text-danger');
					$('#mensagem-saida').text(mensagem);
				}
			},
			cache: false,
			contentType: false,
			processData: false,
		});
	});

	$("#form-entrada").submit(function (event) {
		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: painelEndpoint('entrada'),
			type: 'POST',
			data: formData,
			success: function (mensagem) {
				$('#mensagem-entrada').text('');
				$('#mensagem-entrada').removeClass();
				if (mensagem.trim() == "Salvo com Sucesso") {
					$('#btn-fechar-entrada').click();
					$('#quantidade_entrada').val('');
					$('#motivo_entrada').val('');
					listar();
				} else {
					$('#mensagem-entrada').addClass('text-danger');
					$('#mensagem-entrada').text(mensagem);
				}
			},
			cache: false,
			contentType: false,
			processData: false,
		});
	});

	$("#form-var").submit(function (event) {
		var id_var = $('#id_var').val();
		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: painelEndpoint('inserir-variacoes'),
			type: 'POST',
			data: formData,
			success: function (mensagem) {
				$('#mensagem-var').text('');
				$('#mensagem-var').removeClass();
				if (mensagem.trim() == "Salvo com Sucesso") {
					listarVariacoes(id_var);
					limparCamposVar();
				} else {
					$('#mensagem-var').addClass('text-danger');
					$('#mensagem-var').text(mensagem);
				}
			},
			cache: false,
			contentType: false,
			processData: false,
		});
	});

	function limparCamposVar() {
		$('#nome_var').val('');
		$('#valor_var').val('');
		$('#sigla').val('');
		$('#descricao_var').val('');
		$('#id_it_var').val('');
		$('#btn_var').text('Salvar');
	}

	function editarVa(id, idVarCat, valor, nome) {
		$('#id_it_var').val(id);
		$('#valor_var').val(valor);
		if (idVarCat && $('#variacao').length) {
			$('#variacao').val(idVarCat).change();
		}
		$('#btn_var').text('Editar');
	}

	function buscarPorCategoria() {
		var p1 = $('#busca_categoria').val() || '0';
		$.ajax({
			url: painelEndpoint('listar'),
			method: 'POST',
			data: { p1: p1 },
			dataType: 'html',
			success: function(result) {
				$('#listar').html(result);
				$('#mensagem-excluir').text('');
			}
		});
	}

	function listarVariacoes(id) {
		$.ajax({
			url: painelEndpoint('listar-variacoes'),
			method: 'POST',
			data: { id: id },
			dataType: "html",
			success: function (result) {
				$("#listar-var").html(result);
				$('#mensagem-excluir-var').text('');
			}
		});
	}

	function excluirVar(id) {
		var id_var = $('#id_var').val();
		$.ajax({
			url: painelEndpoint('excluir-variacoes'),
			method: 'POST',
			data: { id: id },
			dataType: "text",
			success: function (mensagem) {
				if (mensagem.trim() == "Excluído com Sucesso") {
					listarVariacoes(id_var);
				} else {
					$('#mensagem-excluir-var').addClass('text-danger');
					$('#mensagem-excluir-var').text(mensagem);
				}
			},
		});
	}

	function ativarVar(id, acao) {
		var id_var = $('#id_var').val();
		$.ajax({
			url: painelEndpoint('mudar-status-var'),
			method: 'POST',
			data: { id: id, acao: acao },
			dataType: "text",
			success: function (mensagem) {
				if (mensagem.trim() == "Alterado com Sucesso") {
					listarVariacoes(id_var);
				} else {
					$('#mensagem-excluir-var').addClass('text-danger');
					$('#mensagem-excluir-var').text(mensagem);
				}
			},
		});
	}

	$("#form-ing").submit(function (event) {
		var id_ing = $('#id_ing').val();
		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: painelEndpoint('inserir-ingredientes'),
			type: 'POST',
			data: formData,
			success: function (mensagem) {
				$('#mensagem-ing').text('');
				$('#mensagem-ing').removeClass();
				if (mensagem.trim() == "Salvo com Sucesso") {
					listarIngredientes(id_ing);
					limparCamposIng();
				} else {
					$('#mensagem-ing').addClass('text-danger');
					$('#mensagem-ing').text(mensagem);
				}
			},
			cache: false,
			contentType: false,
			processData: false,
		});
	});

	function limparCamposIng() {
		$('#ingrediente').val('');
	}

	function listarIngredientes(id) {
		$.ajax({
			url: painelEndpoint('listar-ingredientes'),
			method: 'POST',
			data: { id: id },
			dataType: "html",
			success: function (result) {
				$("#listar-ing").html(result);
				$('#mensagem-excluir-ing').text('');
			}
		});
	}

	function excluirIng(id) {
		var id_ing = $('#id_ing').val();
		$.ajax({
			url: painelEndpoint('excluir-ingredientes'),
			method: 'POST',
			data: { id: id },
			dataType: "text",
			success: function (mensagem) {
				if (mensagem.trim() == "Excluído com Sucesso") {
					listarIngredientes(id_ing);
				} else {
					$('#mensagem-excluir-ing').addClass('text-danger');
					$('#mensagem-excluir-ing').text(mensagem);
				}
			},
		});
	}

	function ativarIng(id, acao) {
		var id_ing = $('#id_ing').val();
		$.ajax({
			url: painelEndpoint('mudar-status-ing'),
			method: 'POST',
			data: { id: id, acao: acao },
			dataType: "text",
			success: function (mensagem) {
				if (mensagem.trim() == "Alterado com Sucesso") {
					listarIngredientes(id_ing);
				} else {
					$('#mensagem-excluir-ing').addClass('text-danger');
					$('#mensagem-excluir-ing').text(mensagem);
				}
			},
		});
	}

	$("#form-adc").submit(function (event) {
		var id_adc = $('#id_adc').val();
		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: painelEndpoint('inserir-adicionais'),
			type: 'POST',
			data: formData,
			success: function (mensagem) {
				$('#mensagem-adc').text('');
				$('#mensagem-adc').removeClass();
				if (mensagem.trim() == "Salvo com Sucesso") {
					listarAdicionais(id_adc);
					limparCamposAdc();
				} else {
					$('#mensagem-adc').addClass('text-danger');
					$('#mensagem-adc').text(mensagem);
				}
			},
			cache: false,
			contentType: false,
			processData: false,
		});
	});

	function limparCamposAdc() {
		$('#nome_adc').val('');
		$('#valor_adc').val('');
	}

	function listarAdicionais(id) {
		$.ajax({
			url: painelEndpoint('listar-adicionais'),
			method: 'POST',
			data: { id: id },
			dataType: "html",
			success: function (result) {
				$("#listar-adc").html(result);
				$('#mensagem-excluir-adc').text('');
			}
		});
	}

	function excluirAdc(id) {
		var id_adc = $('#id_adc').val();
		$.ajax({
			url: painelEndpoint('excluir-adicionais'),
			method: 'POST',
			data: { id: id },
			dataType: "text",
			success: function (mensagem) {
				if (mensagem.trim() == "Excluído com Sucesso") {
					listarAdicionais(id_adc);
				} else {
					$('#mensagem-excluir-adc').addClass('text-danger');
					$('#mensagem-excluir-adc').text(mensagem);
				}
			},
		});
	}

	function ativarAdc(id, acao) {
		var id_adc = $('#id_adc').val();
		$.ajax({
			url: painelEndpoint('mudar-status-adc'),
			method: 'POST',
			data: { id: id, acao: acao },
			dataType: "text",
			success: function (mensagem) {
				if (mensagem.trim() == "Alterado com Sucesso") {
					listarAdicionais(id_adc);
				} else {
					$('#mensagem-excluir-adc').addClass('text-danger');
					$('#mensagem-excluir-adc').text(mensagem);
				}
			},
		});
	}

	function listarVarCat(categoriaId) {
		$.ajax({
			url: painelEndpoint('listar-var-cat'),
			method: 'POST',
			data: { id: categoriaId },
			dataType: "html",
			success: function (result) {
				$("#listar_var_cat").html(result);
			}
		});
	}

	function limparCamposGrades() {
		$('#texto_grade').val('');
		$('#nome_comprovante_grade').val('');
		$('#limite_grade').val('0');
		$('#adicional_grade_flag').val('Não');
		$('#id_grade_editar').val('');
		$('#btn_grade').text('Salvar');
	}

	function listarGrades(id) {
		$.ajax({
			url: painelEndpoint('listar-grades'),
			method: 'POST',
			data: { id: id },
			dataType: "html",
			success: function (result) {
				$("#listar-grades").html(result);
				$('#mensagem-excluir-grades').text('');
			}
		});
	}

	$('#form-grades').submit(function (event) {
		event.preventDefault();
		var id_grades = $('#id_grades').val();
		var formData = new FormData(this);
		$.ajax({
			url: painelEndpoint('inserir-grades'),
			type: 'POST',
			data: formData,
			success: function (mensagem) {
				$('#mensagem-grades').text('').removeClass();
				if (mensagem.trim() === 'Salvo com Sucesso') {
					listarGrades(id_grades);
					limparCamposGrades();
				} else {
					$('#mensagem-grades').addClass('text-danger').text(mensagem);
				}
			},
			cache: false,
			contentType: false,
			processData: false
		});
	});

	function excluirGrades(id) {
		var id_grades = $('#id_grades').val();
		$.ajax({
			url: painelEndpoint('excluir-grade'),
			method: 'POST',
			data: { id: id },
			dataType: "text",
			success: function (mensagem) {
				if (mensagem.trim() === 'Excluído com Sucesso') {
					listarGrades(id_grades);
				} else {
					$('#mensagem-excluir-grades').addClass('text-danger').text(mensagem);
				}
			}
		});
	}

	function ativarGrades(id, acao) {
		var id_grades = $('#id_grades').val();
		$.ajax({
			url: painelEndpoint('mudar-status-grade'),
			method: 'POST',
			data: { id: id, acao: acao },
			dataType: "text",
			success: function (mensagem) {
				if (mensagem.trim() === 'Alterado com Sucesso') {
					listarGrades(id_grades);
				} else {
					$('#mensagem-excluir-grades').addClass('text-danger').text(mensagem);
				}
			}
		});
	}

	function limparCamposItens() {
		$('#texto_item_grade').val('');
		$('#valor_item_g').val('0');
		$('#limite_item_g').val('0');
		$('#adicional_grade').val('');
		$('#id_item_editar').val('');
		$('#btn_itens').text('Salvar');
	}

	function alterarValorAdicional() {
		var adicional = $('#adicional_grade').val();
		var e_adicional = $('#e_adicional').val();
		if (e_adicional !== 'Sim' || !adicional) {
			return;
		}
		$.ajax({
			url: painelEndpoint('listar-valor-adicional'),
			method: 'POST',
			data: { adicional: adicional },
			dataType: 'text',
			success: function (result) {
				if (result.trim() !== '') {
					$('#valor_item_g').val(result.trim());
				}
			}
		});
	}

	function listarItensGrade(id) {
		$.ajax({
			url: painelEndpoint('listar-itens'),
			method: 'POST',
			data: { id: id },
			dataType: "html",
			success: function (result) {
				$("#listar-itens").html(result);
				$('#mensagem-excluir-itens').text('');
			}
		});
	}

	$('#form-itens').submit(function (event) {
		event.preventDefault();
		var id_item = $('#id_item').val();
		var formData = new FormData(this);
		$.ajax({
			url: painelEndpoint('inserir-itens'),
			type: 'POST',
			data: formData,
			success: function (mensagem) {
				$('#mensagem-itens').text('').removeClass();
				if (mensagem.trim() === 'Salvo com Sucesso') {
					listarItensGrade(id_item);
					limparCamposItens();
				} else {
					$('#mensagem-itens').addClass('text-danger').text(mensagem);
				}
			},
			cache: false,
			contentType: false,
			processData: false
		});
	});

	function excluirItensGrade(id) {
		var id_item = $('#id_item').val();
		$.ajax({
			url: painelEndpoint('excluir-item'),
			method: 'POST',
			data: { id: id },
			dataType: "text",
			success: function (mensagem) {
				if (mensagem.trim() === 'Excluído com Sucesso') {
					listarItensGrade(id_item);
				} else {
					$('#mensagem-excluir-itens').addClass('text-danger').text(mensagem);
				}
			}
		});
	}

	function ativarItensGrade(id, acao) {
		var id_item = $('#id_item').val();
		$.ajax({
			url: painelEndpoint('mudar-status-itens'),
			method: 'POST',
			data: { id: id, acao: acao },
			dataType: "text",
			success: function (mensagem) {
				if (mensagem.trim() === 'Alterado com Sucesso') {
					listarItensGrade(id_item);
				} else {
					$('#mensagem-excluir-itens').addClass('text-danger').text(mensagem);
				}
			}
		});
	}

	$(document).ready(function () {
		$('.sel2').select2({
			dropdownParent: $('#modalForm')
		});
	});
</script>
