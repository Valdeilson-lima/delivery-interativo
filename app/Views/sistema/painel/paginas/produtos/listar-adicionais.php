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
	<?php foreach ($adicionais as $adc): ?>
		<?php
		$id = (int) $adc['id'];
		$nome = (string) ($adc['nome'] ?? '');
		$valorF = (string) ($adc['valor_formatado'] ?? '0,00');
		$ativo = (string) ($adc['ativo'] ?? 'Sim');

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
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
	<small><div align="center" id="mensagem-excluir-adc"></div></small>
	</table>
	</small>
<?php else: ?>
	<small>Não possui nenhum adicional cadastrado!</small>
<?php endif; ?>
