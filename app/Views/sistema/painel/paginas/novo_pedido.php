<?php
$tipoMiniatura = (string) ($configSistema['tipo_miniatura'] ?? 'Cores');
?>
<style type="text/css">
	.cards-balcao { margin-top: 25px; justify-content: center; }
	.card-balcao {
		margin: 10px;
		padding: 20px;
		height: 120px;
		border-radius: 10px;
		box-shadow: 0px 6px 10px rgba(0, 0, 0, 0.25);
		transition: all 0.2s;
		width: 100%;
		background: #fafafa;
		position: relative;
	}
	.card-balcao:hover { box-shadow: 0px 6px 10px rgba(0, 0, 0, 0.4); transform: scale(1.01); }
	.card-balcao .card-title { font-weight: 300; color: #fff; text-align: center; position: relative; top: 50%; transform: translateY(-50%); }
	.link-card { text-decoration: none; }
	.azul { background: radial-gradient(#1fe4f5, #3fbafe); }
	.rosa { background: radial-gradient(#fbc1cc, #fa99b2); }
	.azul-escuro { background: radial-gradient(#76b2fe, #b69efe); }
	.verde { background: radial-gradient(#60efbc, #58d5c9); }
	.roxo { background: radial-gradient(#f588d8, #c0a3e5); }
	.vermelho { background: radial-gradient(#f58888, #e32424); }
	.verde-escuro { background: radial-gradient(#1adb54, #36a867); }
	.laranja { background: radial-gradient(#f5c071, #c98116); }
	.amarelo { background: radial-gradient(#e4eb6e, #c3cc14); }
	.badge2 {
		position: absolute; display: inline-block; min-width: 10px; padding: 4px 9px;
		font-size: 14px; font-weight: 700; text-transform: uppercase; color: #f6f2f8;
		line-height: 1; white-space: nowrap; text-align: center; background-color: #242424;
		border-radius: 5px; left: 20px; top: 10px; z-index: 200;
	}
</style>

<div class="row cards-balcao" style="margin-bottom: 60px;">
	<?php foreach ($categoriasVitrine ?? [] as $cat): ?>
		<?php
		$cor = (string) ($cat['cor'] ?? 'azul');
		$foto = (string) ($cat['foto'] ?? 'sem-foto.jpg');
		$nome = (string) ($cat['nome'] ?? '');
		$slug = (string) ($cat['url'] ?? '');
		$mostrar = (string) ($cat['mostrar'] ?? '');
		?>
		<div class="col-md-3 <?= $e($mostrar) ?>">
			<a class="link-card" href="<?= $e($url('categoria-' . rawurlencode($slug))) ?>" target="_blank">
				<div class="card-balcao <?= $e($cor) ?>" <?php if ($tipoMiniatura === 'Foto'): ?> style="background-image: url('<?= $e($asset('painel/images/categorias/' . $foto)) ?>'); background-size: cover; border:none" <?php endif; ?>>
					<?php if ($tipoMiniatura === 'Foto'): ?>
						<div class="badge2"><?= $e($nome) ?></div>
					<?php else: ?>
						<h3 class="card-title"><?= $e($nome) ?></h3>
					<?php endif; ?>
				</div>
			</a>
		</div>
	<?php endforeach; ?>
</div>
