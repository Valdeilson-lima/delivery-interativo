<?php if (!empty($adicionais)): ?>
	<small>
	<table class="table table-hover">
	<thead>
	<tr>
	<th>Nome</th>
	<th>Valor</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($adicionais as $a): ?>
		<?php
		$id = (int) ($a['id'] ?? 0);
		$nome = (string) ($a['nome'] ?? '');
		$valorRaw = (string) ($a['valor'] ?? '0');
		$valorF = (string) ($a['valor_formatado'] ?? '0,00');
		$ativo = (string) ($a['ativo'] ?? 'Sim');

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
			<td>R$ <?= $e($valorF) ?></td>
			<td>
				<li class="dropdown head-dpdn2" style="display: inline-block;">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-trash-o text-danger"></i></big></a>
					<ul class="dropdown-menu" style="margin-left:-230px;">
						<li>
							<div class="notification_desc2">
								<p>Confirmar Exclusão? <a href="#" onclick="excluirAdc(<?= $js($id) ?>)"><span class="text-danger">Sim</span></a></p>
							</div>
						</li>
					</ul>
				</li>

				<big><a href="#" onclick="ativarAdc(<?= $js($id) ?>, <?= $js($acao) ?>)" title="<?= $e($tituloLink) ?>"><i class="fa <?= $e($icone) ?> text-success"></i></a></big>

				<big><a href="#" onclick="editarAdc(<?= $js($id) ?>, <?= $js($nome) ?>, <?= $js($valorRaw) ?>); return false;" title="Editar Adicional"><i class="fa fa-edit text-primary"></i></a></big>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
	<small><div align="center" id="mensagem-excluir-adc"></div></small>
	</table>
	</small>
<?php else: ?>
	<small>Não possui nenhum Adicional cadastrado!</small>
<?php endif; ?>
