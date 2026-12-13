<?php if (!empty($variacoes)): ?>
	<small>
	<table class="table table-hover">
	<thead>
	<tr>
	<th>Nome</th>
	<th class="esc">Sigla</th>
	<th class="esc">Sabores</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($variacoes as $v): ?>
		<?php
		$id = (int) ($v['id'] ?? 0);
		$nome = (string) ($v['nome'] ?? '');
		$sigla = (string) ($v['sigla'] ?? '');
		$sabores = (int) ($v['sabores'] ?? 0);
		?>
		<tr>
			<td><?= $e($nome) ?></td>
			<td class="esc"><?= $e($sigla) ?></td>
			<td class="esc"><?= $e((string) $sabores) ?></td>
			<td>
				<li class="dropdown head-dpdn2" style="display: inline-block;">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-trash-o text-danger"></i></big></a>
					<ul class="dropdown-menu" style="margin-left:-230px;">
						<li>
							<div class="notification_desc2">
								<p>Confirmar Exclusão? <a href="#" onclick="excluirVar(<?= $js($id) ?>)"><span class="text-danger">Sim</span></a></p>
							</div>
						</li>
					</ul>
				</li>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
	<small><div align="center" id="mensagem-excluir-var"></div></small>
	</table>
	</small>
<?php else: ?>
	<small>Não possui nenhuma variação cadastrada!</small>
<?php endif; ?>
