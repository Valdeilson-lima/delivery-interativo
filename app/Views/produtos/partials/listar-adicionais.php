<?php if (!empty($adicionais)): ?>
	<div class="titulo-itens">
		Inserir Adicionais?
	</div>
	<ol class="list-group">
		<?php foreach ($adicionais as $adc): ?>
			<?php
			$id = (int) $adc['id'];
			$nomeAdc = (string) ($adc['nome'] ?? '');
			$valorAdcF = (string) ($adc['valor_formatado'] ?? '0,00');
			$icone = (string) ($adc['icone'] ?? 'bi-square');
			$tituloLink = (string) ($adc['titulo_link'] ?? 'Escolher Adicional');
			$acao = (string) ($adc['acao'] ?? 'Sim');
			?>
			<a href="#" onclick="return adicionar(<?= $js($id) ?>, <?= $js($acao) ?>)" class="link-neutro" title="<?= $e($tituloLink) ?>">
				<li class="list-group-item">
					<?= $e($nomeAdc) ?> <span class="valor-item">(R$ <?= $e($valorAdcF) ?>)</span>
					<i class="bi <?= $e($icone) ?> direita"></i>
				</li>
			</a>
		<?php endforeach; ?>
	</ol>

	<div class="total">
		R$ <b><?= $e($valorTotalFormatado) ?></b>
	</div>
<?php endif; ?>
