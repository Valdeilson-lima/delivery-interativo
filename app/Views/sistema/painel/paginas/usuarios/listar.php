<?php if (!empty($usuarios)): ?>
	<small>
	<table class="table table-hover" id="tabela">
	<thead>
	<tr>
	<th>Nome</th>
	<th class="esc">Email</th>
	<?php if ($modoFuncionarios): ?>
		<th class="esc">Telefone</th>
		<th class="esc">Cargo</th>
	<?php else: ?>
		<th class="esc">Senha</th>
		<th class="esc">Nível</th>
	<?php endif; ?>
	<th class="esc">Foto</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($usuarios as $u): ?>
		<?php
		$id = (int) $u['id'];
		$nome = (string) ($u['nome'] ?? '');
		$email = (string) ($u['email'] ?? '');
		$cpf = (string) ($u['cpf'] ?? '');
		$senhaMascarada = (string) ($u['senha_mascarada'] ?? '*********');
		$nivel = (string) ($u['nivel'] ?? '');
		$ativo = (string) ($u['ativo'] ?? 'Sim');
		$dataF = (string) ($u['data_formatada'] ?? '');
		$foto = (string) ($u['foto'] ?: 'sem-foto.jpg');
		$telefone = (string) ($u['telefone'] ?? '');
		$tipoChave = (string) ($u['tipo_chave'] ?? '');
		$chavePix = (string) ($u['chave_pix'] ?? '');

		if ($ativo === 'Sim') {
			$icone = 'fa-check-square';
			$tituloLink = 'Desativar Item';
			$acao = 'Não';
			$classeLinha = '';
		} else {
			$icone = 'fa-square-o';
			$tituloLink = 'Ativar Item';
			$acao = 'Sim';
			$classeLinha = 'text-muted';
		}

		$nivelLower = mb_strtolower($nivel, 'UTF-8');
		$ehEntregador = in_array($nivelLower, ['entregador', 'entregadores', 'motoboy', 'motoboys'], true);
		$ehGarcon = in_array($nivelLower, ['garçon', 'garcom', 'garçom', 'garçonete', 'garconete'], true);
		?>
		<tr class="<?= $e($classeLinha) ?>">
			<td><?= $e($nome) ?></td>
			<td class="esc"><?= $e($email) ?></td>
			<?php if ($modoFuncionarios): ?>
				<td class="esc"><?= $e($telefone) ?></td>
			<?php else: ?>
				<td class="esc"><?= $e($senhaMascarada) ?></td>
			<?php endif; ?>
			<td class="esc"><?= $e($nivel) ?></td>
			<td class="esc"><img src="<?= $e($asset('painel/images/perfil/' . $foto)) ?>" width="30px"></td>
			<td>
				<big><a href="#" onclick="editar(<?= $js($id) ?>, <?= $js($nome) ?>, <?= $js($email) ?>, <?= $js($senhaMascarada) ?>, <?= $js($nivel) ?>, <?= $js($foto) ?>, <?= $js($telefone) ?>, <?= $js($cpf) ?>, <?= $js($tipoChave) ?>, <?= $js($chavePix) ?>)" title="Editar Dados"><i class="fa fa-edit text-primary"></i></a></big>

				<big><a href="#" onclick="mostrar(<?= $js($nome) ?>, <?= $js($email) ?>, <?= $js($cpf) ?>, <?= $js($senhaMascarada) ?>, <?= $js($nivel) ?>, <?= $js($dataF) ?>, <?= $js($ativo) ?>, <?= $js($telefone) ?>, <?= $js($foto) ?>, <?= $js($tipoChave) ?>, <?= $js($chavePix) ?>)" title="Ver Dados"><i class="fa fa-info-circle text-secondary"></i></a></big>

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

				<?php if (!$modoFuncionarios): ?>
					<big><a href="#" onclick="ativar(<?= $js($id) ?>, <?= $js($acao) ?>)" title="<?= $e($tituloLink) ?>"><i class="fa <?= $e($icone) ?> text-success"></i></a></big>
					<big><a href="#" onclick="permissoes(<?= $js($id) ?>, <?= $js($nome) ?>)" title="Definir Permissões"><i class="fa fa-lock" style="color:blue; margin-left:3px"></i></a></big>
				<?php else: ?>
					<?php if ($ehEntregador): ?>
						<big><a href="#" onclick="entregas(<?= $js($id) ?>, <?= $js($nome) ?>); return false;" title="Ver Entregas Pendentes"><i class="fa fa-usd text-verde"></i></a></big>
					<?php endif; ?>
					<?php if ($ehGarcon): ?>
						<big><a href="#" onclick="comissoes(<?= $js($id) ?>, <?= $js($nome) ?>); return false;" title="Ver Comissões Pendentes"><i class="fa fa-usd text-verde"></i></a></big>
					<?php endif; ?>
				<?php endif; ?>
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

	function editar(id, nome, email, senha, nivel, foto, telefone, cpf, tipo_chave, chave_pix) {
		$('#id').val(id);
		$('#nome').val(nome);
		$('#email').val(email);
		$('#telefone').val(telefone);
		$('#cpf').val(cpf);
		$('#cargo').val(nivel).change();
		if ($('#tipo_chave').length) {
			$('#tipo_chave').val(tipo_chave || '').change();
		}
		if ($('#chave_pix').length) {
			$('#chave_pix').val(chave_pix || '');
		}

		$('#titulo_inserir').text('Editar Registro');
		$('#modalForm').modal('show');
		$('#foto').val('');
		$('#target').attr('src', basePainelAssets + '/images/perfil/' + foto);
	}

	function mostrar(nome, email, cpf, senha, nivel, data, ativo, telefone, foto, tipo_chave, chave_pix) {
		$('#nome_dados').text(nome);
		$('#email_dados').text(email);
		$('#cpf_dados').text(cpf);
		$('#senha_dados').text(senha);
		$('#nivel_dados').text(nivel);
		$('#data_dados').text(data);
		$('#ativo_dados').text(ativo);
		$('#telefone_dados').text(telefone);
		if ($('#tipo_chave_dados').length) {
			$('#tipo_chave_dados').text(tipo_chave || '');
		}
		if ($('#chave_pix_dados').length) {
			$('#chave_pix_dados').text(chave_pix || '');
		}

		$('#target_mostrar').attr('src', basePainelAssets + '/images/perfil/' + foto);
		$('#modalDados').modal('show');
	}

	function limparCampos() {
		$('#id').val('');
		$('#nome').val('');
		$('#telefone').val('');
		$('#email').val('');
		$('#cpf').val('');
		$('#foto').val('');
		if ($('#tipo_chave').length) {
			$('#tipo_chave').val('').change();
		}
		if ($('#chave_pix').length) {
			$('#chave_pix').val('');
		}
		$('#target').attr('src', basePainelAssets + '/images/perfil/sem-foto.jpg');
	}

	function permissoes(id, nome) {
		$('#id-usuario').val(id);
		$('#nome-usuario').text(nome);
		$('#input-todos').prop('checked', false);
		$('#modalPermissoes').modal('show');
		$('#mensagem-permissao').text('');
		listarPermissoes(id);
	}

	function entregas(id, nome) {
		$('#id_entrega').val(id);
		$('#nome_entrega').text(nome);
		listarEntregas(id);
		$('#modalEntregas').modal('show');
	}

	function comissoes(id, nome) {
		$('#id_comissao').val(id);
		$('#nome_comissao').text(nome);
		listarComissoes(id);
		$('#modalComissoes').modal('show');
	}
</script>
