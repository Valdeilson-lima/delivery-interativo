<?php if (!empty($ingredientes)): ?>
	<small>
	<table class="table table-hover">
	<thead>
	<tr>
	<th>Nome</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($ingredientes as $ing): ?>
		<?php
		$id = (int) $ing['id'];
		$nome = (string) ($ing['nome'] ?? '');
		$ativo = (string) ($ing['ativo'] ?? 'Sim');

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
			<td><?= $e($nome) ?></td>
			<td>
				<li class="dropdown head-dpdn2" style="display: inline-block;">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-trash-o text-danger"></i></big></a>
					<ul class="dropdown-menu" style="margin-left:-230px;">
						<li>
							<div class="notification_desc2">
								<p>Confirmar Exclusão? <a href="#" onclick="excluirIng(<?= $js($id) ?>)"><span class="text-danger">Sim</span></a></p>
							</div>
						</li>
					</ul>
				</li>

				<big><a href="#" onclick="ativarIng(<?= $js($id) ?>, <?= $js($acao) ?>)" title="<?= $e($tituloLink) ?>"><i class="fa <?= $e($icone) ?> text-success"></i></a></big>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
	<small><div align="center" id="mensagem-excluir-ing"></div></small>
	</table>
	</small>
<?php else: ?>
	<small>Não possui nenhum ingrediente cadastrado!</small>
<?php endif; ?>
