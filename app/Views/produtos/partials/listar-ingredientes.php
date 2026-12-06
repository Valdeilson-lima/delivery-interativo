<?php if (!empty($ingredientes)): ?>
	<div class="titulo-itens-2">
		Remover Ingredientes?
	</div>
	<ol class="list-group">
		<?php foreach ($ingredientes as $ing): ?>
			<?php
			$id = (int) $ing['id'];
			$nomeIng = (string) ($ing['nome'] ?? '');
			$icone = (string) ($ing['icone'] ?? 'bi-check-square-fill');
			$tituloLink = (string) ($ing['titulo_link'] ?? 'Remover Ingrediente');
			$acao = (string) ($ing['acao'] ?? 'Não');
			?>
			<a href="#" onclick="return adicionarIng(<?= $js($id) ?>, <?= $js($acao) ?>)" class="link-neutro" title="<?= $e($tituloLink) ?>">
				<li class="list-group-item">
					<?= $e($nomeIng) ?>
					<i class="bi <?= $e($icone) ?> direita"></i>
				</li>
			</a>
		<?php endforeach; ?>
	</ol>
<?php endif; ?>
