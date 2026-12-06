<?php
$idUsuarioInt = (int) ($idUsuario ?? 0);
$mapaPermissoes = array_flip(array_map('intval', $permissoesUsuario ?? []));
?>

<?php if (!empty($acessosSemGrupo)): ?>
	<span class="titulo-grupo"><b>Sem Grupo</b></span><br>
	<div class="row">
		<?php foreach ($acessosSemGrupo as $acesso): ?>
			<?php
			$idAcesso = (int) $acesso['id'];
			$checked = isset($mapaPermissoes[$idAcesso]) ? 'checked' : '';
			?>
			<div class="form-check col-md-3">
				<input class="form-check-input" type="checkbox" value="" <?= $checked ?> onclick="adicionarPermissao(<?= $idAcesso ?>, <?= $idUsuarioInt ?>)">
				<label class="labelcheck"><?= $e((string) $acesso['nome']) ?></label>
			</div>
		<?php endforeach; ?>
	</div>
	<hr>
<?php endif; ?>

<?php foreach ($gruposComAcessos ?? [] as $grupo): ?>
	<?php if (empty($grupo['acessos'])): ?>
		<?php continue; ?>
	<?php endif; ?>
	<span class="titulo-grupo"><b><?= $e((string) $grupo['nome']) ?></b></span><br>
	<div class="row">
		<?php foreach ($grupo['acessos'] as $acesso): ?>
			<?php
			$idAcesso = (int) $acesso['id'];
			$checked = isset($mapaPermissoes[$idAcesso]) ? 'checked' : '';
			?>
			<div class="form-check col-md-3">
				<input class="form-check-input" type="checkbox" value="" <?= $checked ?> onclick="adicionarPermissao(<?= $idAcesso ?>, <?= $idUsuarioInt ?>)">
				<label class="labelcheck"><?= $e((string) $acesso['nome']) ?></label>
			</div>
		<?php endforeach; ?>
	</div>
	<hr>
<?php endforeach; ?>
