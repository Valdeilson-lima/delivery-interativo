<?php if (!empty($guarnicoes)): ?>
	<div class="titulo-itens-2">
		<?php if ((int) ($limiteGuarnicoes ?? 0) > 0): ?>
			Escolha até <?= (int) $limiteGuarnicoes ?> Guarnições!
		<?php else: ?>
			Escolha as Guarnições
		<?php endif; ?>
	</div>
	<ol class="list-group">
		<?php foreach ($guarnicoes as $guar): ?>
			<a href="#" onclick="return adicionarGuar(<?= (int) $guar['id'] ?>, <?= $js((string) $guar['acao']) ?>)" class="link-neutro" title="<?= $e((string) $guar['titulo_link']) ?>">
				<li class="list-group-item">
					<?= $e((string) $guar['nome']) ?>
					<i class="bi <?= $e((string) $guar['icone']) ?> direita"></i>
				</li>
			</a>
		<?php endforeach; ?>
	</ol>
<?php endif; ?>
