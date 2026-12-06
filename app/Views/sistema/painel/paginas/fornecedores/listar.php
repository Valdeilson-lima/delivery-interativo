<?php if (!empty($fornecedores)): ?>
	<small>
	<table class="table table-hover" id="tabela">
	<thead>
	<tr>
	<th>Nome</th>
	<th class="esc">Telefone</th>
	<th class="esc">Email</th>
	<th class="esc">Cadastro</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($fornecedores as $f): ?>
		<?php
		$id = (int) $f['id'];
		$nome = (string) ($f['nome'] ?? '');
		$telefone = (string) ($f['telefone'] ?? '');
		$email = (string) ($f['email'] ?? '');
		$endereco = (string) ($f['endereco'] ?? '');
		$dataF = (string) ($f['data_formatada'] ?? '');
		$tipoChave = (string) ($f['tipo_chave'] ?? '');
		$chavePix = (string) ($f['chave_pix'] ?? '');
		?>
		<tr>
			<td><?= $e($nome) ?></td>
			<td class="esc"><?= $e($telefone) ?></td>
			<td class="esc"><?= $e($email) ?></td>
			<td class="esc"><?= $e($dataF) ?></td>
			<td>
				<big><a href="#" onclick="editar(<?= $js($id) ?>, <?= $js($nome) ?>, <?= $js($telefone) ?>, <?= $js($email) ?>, <?= $js($endereco) ?>, <?= $js($tipoChave) ?>, <?= $js($chavePix) ?>)" title="Editar Dados"><i class="fa fa-edit text-primary"></i></a></big>

				<big><a href="#" onclick="mostrar(<?= $js($nome) ?>, <?= $js($telefone) ?>, <?= $js($email) ?>, <?= $js($endereco) ?>, <?= $js($dataF) ?>, <?= $js($tipoChave) ?>, <?= $js($chavePix) ?>)" title="Ver Dados"><i class="fa fa-info-circle text-secondary"></i></a></big>

				<li class="dropdown head-dpdn2" style="display: inline-block;">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-trash-o text-danger"></i></big></a>
					<ul class="dropdown-menu" style="margin-left:-230px;">
						<li>
							<div class="notification_desc2">
								<p>Confirmar Exclusão? <a href="#" onclick="excluir(<?= $js($id) ?>)"><span class="text-danger">Sim</span></a></p>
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
	</small>
<?php else: ?>
	Não possui registros cadastrados!
<?php endif; ?>

<script type="text/javascript">
	$(document).ready(function () {
		$('#tabela').DataTable({
			"ordering": false,
			"stateSave": true
		});
		$('#tabela_filter label input').focus();
	});

	function editar(id, nome, telefone, email, endereco, tipo_chave, chave_pix) {
		$('#id').val(id);
		$('#nome').val(nome);
		$('#telefone').val(telefone);
		$('#email').val(email);
		$('#endereco').val(endereco);
		$('#tipo_chave').val(tipo_chave).change();
		$('#chave_pix').val(chave_pix);

		$('#titulo_inserir').text('Editar Registro');
		$('#modalForm').modal('show');
	}

	function mostrar(nome, telefone, email, endereco, data, tipo_chave, chave_pix) {
		$('#nome_dados').text(nome);
		$('#endereco_dados').text(endereco);
		$('#email_dados').text(email);
		$('#data_dados').text(data);
		$('#telefone_dados').text(telefone);
		$('#tipo_chave_dados').text(tipo_chave);
		$('#chave_pix_dados').text(chave_pix);

		$('#modalDados').modal('show');
	}

	function limparCampos() {
		$('#id').val('');
		$('#nome').val('');
		$('#telefone').val('');
		$('#endereco').val('');
		$('#email').val('');
		$('#tipo_chave').val('').change();
		$('#chave_pix').val('');
	}
</script>
