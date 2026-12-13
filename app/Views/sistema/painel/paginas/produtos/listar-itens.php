<?php if (!empty($itens)): ?>
	<small>
	<table class="table table-hover">
	<thead>
	<tr>
	<th>Nome</th>
	<th class="esc">Valor Item</th>
	<th class="esc">Limite</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($itens as $it): ?>
		<?php
		$id = (int) ($it['id'] ?? 0);
		$texto = (string) ($it['texto'] ?? '');
		$valorF = (string) ($it['valor_formatado'] ?? '0,00');
		$limite = (int) ($it['limite'] ?? 0);
		$limiteTxt = $limite === 0 ? 'ilimitado' : (string) $limite;
		$ativo = (string) ($it['ativo'] ?? 'Sim');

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
			<td class="esc">R$ <?= $e($valorF) ?></td>
			<td class="esc"><?= $e($limiteTxt) ?></td>
			<td>
				<li class="dropdown head-dpdn2" style="display: inline-block;">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-trash-o text-danger"></i></big></a>
					<ul class="dropdown-menu" style="margin-left:-230px;">
						<li>
							<div class="notification_desc2">
								<p>Confirmar Exclusão? <a href="#" onclick="excluirItensGrade(<?= $js($id) ?>)"><span class="text-danger">Sim</span></a></p>
							</div>
						</li>
					</ul>
				</li>

				<big><a href="#" onclick="ativarItensGrade(<?= $js($id) ?>, <?= $js($acao) ?>)" title="<?= $e($tituloLink) ?>"><i class="fa <?= $e($icone) ?> text-success"></i></a></big>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
	<small><div align="center" id="mensagem-excluir-itens"></div></small>
	</table>
	</small>
<?php else: ?>
	<small>Não possui nenhum item cadastrado!</small>
<?php endif; ?>
