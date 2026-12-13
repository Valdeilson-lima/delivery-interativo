<?php if (!empty($grades)): ?>
	<small>
	<table class="table table-hover">
	<thead>
	<tr>
	<th>Texto</th>
	<th class="esc">Tipo Item</th>
	<th class="esc">Valor Item</th>
	<th class="esc">Limite</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($grades as $g): ?>
		<?php
		$id = (int) ($g['id'] ?? 0);
		$texto = (string) ($g['texto'] ?? '');
		$tipoItem = (string) ($g['tipo_item'] ?? '');
		$valorItem = (string) ($g['valor_item'] ?? '');
		$limite = (int) ($g['limite'] ?? 0);
		$limiteTxt = $limite === 0 ? 'ilimitado' : (string) $limite;
		$ativo = (string) ($g['ativo'] ?? 'Sim');
		$produtoId = (int) ($g['produto'] ?? 0);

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
		?>
		<tr class="<?= $e($classeLinha) ?>">
			<td><?= $e($texto) ?></td>
			<td class="esc"><?= $e($tipoItem) ?></td>
			<td class="esc"><?= $e($valorItem) ?></td>
			<td class="esc"><?= $e($limiteTxt) ?></td>
			<td>
				<li class="dropdown head-dpdn2" style="display: inline-block;">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-trash-o text-danger"></i></big></a>
					<ul class="dropdown-menu" style="margin-left:-230px;">
						<li>
							<div class="notification_desc2">
								<p>Confirmar Exclusão? <a href="#" onclick="excluirGrades(<?= $js($id) ?>)"><span class="text-danger">Sim</span></a></p>
							</div>
						</li>
					</ul>
				</li>

				<big><a href="#" onclick="ativarGrades(<?= $js($id) ?>, <?= $js($acao) ?>)" title="<?= $e($tituloLink) ?>"><i class="fa <?= $e($icone) ?> text-success"></i></a></big>

				<big><a href="#" onclick="addItensGrade(<?= $js($id) ?>, <?= $js($produtoId) ?>, <?= $js($texto) ?>)" title="Adicionar Itens"><i class="fa fa-plus text-verde"></i></a></big>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
	<small><div align="center" id="mensagem-excluir-grades"></div></small>
	</table>
	</small>
<?php else: ?>
	<small>Não possui nenhuma grade cadastrada!</small>
<?php endif; ?>

<script type="text/javascript">
	function addItensGrade(id, produto, texto) {
		$('#titulo_nome_itens').text(texto);
		$('#id_item').val(id);
		$('#id_item_produto').val(produto);
		listarItensGrade(id);
		$('#modalItens').modal('show');
		limparCamposItens();
	}
</script>
