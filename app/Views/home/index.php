<?php $partial('layouts/cabecalho'); ?>
<?php
$tipoMiniatura = (string) ($configSistema['tipo_miniatura'] ?? 'Cores');
$imagemStatus = (string) ($situacaoFuncionamento['imagem'] ?? 'aberto.png');
?>

<style type="text/css">
.img-aberto {
  animation-duration: 2s;
  animation-name: slidein;
  opacity:0.9;
  position:fixed;
  bottom:10px;
  left:0;
}

@keyframes slidein {
  from {
    margin-left: 200%;
    width: 200%
  }

  to {
    margin-left: 0%;
    width: 70px;
  }
}
</style>

<div class="main-container">

	<nav class="navbar bg-light fixed-top" style="box-shadow: 0px 3px 5px rgba(0, 0, 0, 0.20);">
		<div class="container-fluid">
			<a class="navbar-brand" href="<?= $e($url('')) ?>">
				<img src="<?= $e($asset('img/' . ($configSistema['logo_sistema'] ?? 'logo.png'))) ?>" alt="" width="30" height="30" class="d-inline-block align-text-top">
				<?= $e($configSistema['nome_sistema'] ?? ($app['nome'] ?? 'Delivery Interativo')) ?>
			</a>

			<?php $partial('partials/icone-carrinho'); ?>

		</div>
	</nav>


	<div class="row cards" style="margin-bottom: 60px">
		<?php foreach ($categorias as $categoria): ?>
			<?php
			$cor = (string) ($categoria['cor'] ?? 'azul');
			$foto = (string) ($categoria['foto'] ?? 'sem-foto.jpg');
			$nome = (string) ($categoria['nome'] ?? '');
			$slug = (string) ($categoria['url'] ?? '');
			$mostrar = (string) ($categoria['mostrar'] ?? '');
			$fotoUrl = $asset('painel/images/categorias/' . $foto);
			?>
			<div class="col-md-4 col-6 <?= $e($mostrar) ?>">
				<a class="link-card" href="<?= $e($url('categoria-' . rawurlencode($slug))) ?>">
					<div class="card <?= $e($cor) ?> "<?php if ($tipoMiniatura === 'Foto'): ?> style="background-image: url('<?= $e($fotoUrl) ?>'); background-size: cover; border:none"<?php endif; ?>>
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


</div>


<footer class="rodape">
	<div class="row">
		<div class="col-md-6">
			<?php if (($configSistema['endereco_sistema'] ?? '') === ''): ?>
				<span class="ocultar-mobile"><?= $e($configSistema['nome_sistema'] ?? '') ?></span>
			<?php else: ?>
				<span><?= $e($configSistema['endereco_sistema']) ?></span>
			<?php endif; ?>
		</div>
		<div class="col-md-6">
			<span style="margin-left: 15px"><a target="_blank" href="http://api.whatsapp.com/send?1=pt_BR&phone=<?= $e($configSistema['whatsapp_sistema'] ?? '') ?>" class="link-neutro"><i class="bi bi-whatsapp text-success"></i> <?= $e($configSistema['telefone_sistema'] ?? '') ?></a></span>
			/
			<span style="margin-left: 15px"><a target="_blank" href="<?= $e($configSistema['instagram_sistema'] ?? '') ?>" class="link-neutro"><i class="bi bi-instagram" style="color:#d11144"></i> @Instagram</a></span>
		</div>
	</div>
</footer>

<img src="<?= $e($asset('img/' . $imagemStatus)) ?>" width="70px" class="img-aberto" alt="">

</body>
</html>
