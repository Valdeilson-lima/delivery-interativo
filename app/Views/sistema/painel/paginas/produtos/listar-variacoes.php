<?php if (!empty($variacoes)): ?>
	<small>
	<table class="table table-hover">
	<thead>
	<tr>
	<th>Nome</th>
	<th class="esc">Sigla</th>
	<th class="esc">Valor</th>
	<th>Ações</th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($variacoes as $v): ?>
		<?php
		$id = (int) $v['id'];
		$nome = (string) ($v['nome'] ?? '');
		$sigla = (string) ($v['sigla'] ?? '');
		$valorNum = (string) ($v['valor'] ?? '0');
		$valorF = (string) ($v['valor_formatado'] ?? '0,00');
		$idVarCat = (int) ($v['id_variacao_cat'] ?? 0);
		$ativo = (string) ($v['ativo'] ?? 'Sim');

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
			<td class="esc"><?= $e($sigla) ?></td>
			<td class="esc">R$ <?= $e($valorF) ?></td>
			<td>
				<big><a href="#" onclick="editarVa(<?= $js($id) ?>, <?= $js($idVarCat) ?>, <?= $js($valorNum) ?>, <?= $js($nome) ?>); return false;" title="Editar Variação"><i class="fa fa-edit text-primary"></i></a></big>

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

				<big><a href="#" onclick="ativarVar(<?= $js($id) ?>, <?= $js($acao) ?>)" title="<?= $e($tituloLink) ?>"><i class="fa <?= $e($icone) ?> text-success"></i></a></big>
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
