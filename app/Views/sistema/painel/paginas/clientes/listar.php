<?php if (!empty($clientes)): ?>
	<small>
	<table class="table table-hover" id="tabela">
	<thead>
	<tr>
	<th>Nome</th>
	<th class="esc">Telefone</th>
	<th class="esc">Localidade</th>
	<th class="esc">Cadastro</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($clientes as $c): ?>
		<?php
		$id = (int) $c['id'];
		$nome = (string) ($c['nome'] ?? '');
		$telefone = (string) ($c['telefone'] ?? '');
		$rua = (string) ($c['rua'] ?? '');
		$numero = (string) ($c['numero'] ?? '');
		$bairro = (string) ($c['bairro'] ?? '');
		$complemento = (string) ($c['complemento'] ?? '');
		$dataF = (string) ($c['data_formatada'] ?? '');
		?>
		<tr>
			<td><?= $e($nome) ?></td>
			<td class="esc"><?= $e($telefone) ?></td>
			<td class="esc"><?= $e($bairro) ?></td>
			<td class="esc"><?= $e($dataF) ?></td>
			<td>
				<big><a href="#" onclick="editar(<?= $js($id) ?>, <?= $js($nome) ?>, <?= $js($telefone) ?>, <?= $js($rua) ?>, <?= $js($numero) ?>, <?= $js($bairro) ?>, <?= $js($complemento) ?>)" title="Editar Dados"><i class="fa fa-edit text-primary"></i></a></big>

				<big><a href="#" onclick="mostrar(<?= $js($nome) ?>, <?= $js($telefone) ?>, <?= $js($rua) ?>, <?= $js($numero) ?>, <?= $js($bairro) ?>, <?= $js($complemento) ?>, <?= $js($dataF) ?>)" title="Ver Dados"><i class="fa fa-info-circle text-secondary"></i></a></big>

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

	function editar(id, nome, telefone, rua, numero, bairro, complemento) {
		$('#id').val(id);
		$('#nome').val(nome);
		$('#telefone').val(telefone);
		$('#rua').val(rua);
		$('#numero').val(numero);
		$('#bairro').val(bairro).change();
		$('#complemento').val(complemento);

		$('#titulo_inserir').text('Editar Registro');
		$('#modalForm').modal('show');
	}

	function mostrar(nome, telefone, rua, numero, bairro, complemento, data) {
		$('#nome_dados').text(nome);
		$('#rua_dados').text(rua);
		$('#numero_dados').text(numero);
		$('#bairro_dados').text(bairro);
		$('#data_dados').text(data);
		$('#complemento_dados').text(complemento);
		$('#telefone_dados').text(telefone);

		$('#modalDados').modal('show');
	}

	function limparCampos() {
		$('#id').val('');
		$('#nome').val('');
		$('#telefone').val('');
		$('#rua').val('');
		$('#complemento').val('');
		$('#numero').val('');
	}
</script>
