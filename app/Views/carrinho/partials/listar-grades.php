<?php if (!empty($grades)): ?>
	<?php foreach ($grades as $gr): ?>
		<?php
		$nomeGrade = (string) ($gr['nome_comprovante'] ?? '');
		$tipoGrade = (string) ($gr['tipo_item'] ?? '');
		$itensGr = is_array($gr['itens'] ?? null) ? $gr['itens'] : [];
		?>
		<?php if ($itensGr !== []): ?>
			<b><?= $e($nomeGrade) ?></b><br>
			<?php foreach ($itensGr as $idx => $gi): ?>
				<?php
				$qtdPrefix = $tipoGrade === 'Múltiplo' ? '(' . (int) ($gi['quantidade'] ?? 1) . ') ' : '';
				$nomeItem = (string) ($gi['texto'] ?? '');
				?>
				<i><span style="font-size:13px;"><?= $e($qtdPrefix . $nomeItem) ?><?= $idx < count($itensGr) - 1 ? ',' : '' ?></span></i><br>
			<?php endforeach; ?>
			<br>
		<?php endif; ?>
	<?php endforeach; ?>
<?php else: ?>
	<small>Nenhuma opção selecionada.</small>
<?php endif; ?>
