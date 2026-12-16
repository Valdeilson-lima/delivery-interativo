<?php
$nivel = (int) ($nivelAtual ?? 1);
foreach (($etapas ?? []) as $etapa):
	$concluida = $nivel >= (int) ($etapa['nivel'] ?? 0);
	$img = $concluida ? 'img/check.png' : 'img/no_check.png';
	$classe = $concluida ? 'fw-semibold text-dark' : 'text-muted';
?>
	<p class="d-flex align-items-center" style="border-radius: 50px; background: #f8f9fa; border: 1px solid #ececec; width:100%; min-height:38px; padding: 4px 15px; margin-bottom:8px;">
		<span style="margin-right: 10px;"><img src="<?= $e($asset($img)) ?>" width="20" height="20" alt=""></span>
		<span class="<?= $e($classe) ?>"><?= $e((string) ($etapa['label'] ?? '')) ?></span>
	</p>
<?php endforeach; ?>
