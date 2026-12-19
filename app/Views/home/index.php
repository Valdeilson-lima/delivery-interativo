<?php $partial('layouts/cabecalho'); ?>
<?php
$tipoMiniatura = (string) ($configSistema['tipo_miniatura'] ?? 'Cores');
$bannerRotativoAtivo = ((string) ($configSistema['banner_rotativo'] ?? 'Sim')) === 'Sim';
$mostrarAberto = ((string) ($configSistema['mostrar_aberto'] ?? 'Sim')) === 'Sim';
$imagemStatus = (string) ($situacaoFuncionamento['imagem'] ?? 'aberto.png');
$bannersLista = is_array($banners ?? null) ? $banners : [];
$combosLista = is_array($combos ?? null) ? $combos : [];
$promocoesLista = is_array($promocoes ?? null) ? $promocoes : [];
$idMesaAtiva = (int) ($idMesaSessao ?? 0);
$nomeMesaAtiva = (string) ($nomeMesaSessao ?? '');
$ehPedidoBalcao = !empty($pedidoBalcaoSessao);
$idEdicaoAtivo = (int) ($idEdicaoSessao ?? 0);
$tituloSecaoCardapio = $idEdicaoAtivo > 0
    ? 'Editando Pedido #' . $idEdicaoAtivo
    : ($idMesaAtiva > 0 ? 'Pedido Mesa' : ($ehPedidoBalcao ? 'Pedido Balcão' : 'Nosso Cardápio'));
?>

<link rel="stylesheet" href="<?= $e($asset('css/style_cards_index.css')) ?>">

<style type="text/css">
.img-aberto {
  animation-duration: 2s;
  animation-name: slidein;
  opacity:0.9;
  position:fixed;
  bottom:10px;
  left:0;
  z-index:300;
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
				<?php if ($idEdicaoAtivo > 0): ?>
					<span class="badge bg-info text-dark ms-1">Editando Pedido #<?= $idEdicaoAtivo ?></span>
				<?php elseif ($idMesaAtiva > 0 && $nomeMesaAtiva !== ''): ?>
					<span class="badge bg-danger ms-1"><?= $e($nomeMesaAtiva) ?></span>
				<?php elseif ($ehPedidoBalcao): ?>
					<span class="badge bg-primary ms-1">Pedido Balcão</span>
				<?php else: ?>
					<?= $e($configSistema['nome_sistema'] ?? ($app['nome'] ?? 'Delivery Interativo')) ?>
				<?php endif; ?>
			</a>

			<div class="d-flex align-items-center gap-2">
				<?php if ($idEdicaoAtivo > 0): ?>
					<a href="<?= $e($url('?sair_edicao=1')) ?>" class="btn btn-outline-secondary btn-sm" style="font-size:11px; padding:2px 8px;">Sair da Edição</a>
				<?php elseif ($idMesaAtiva > 0): ?>
					<a href="<?= $e($url('?sair_mesa=1')) ?>" class="btn btn-outline-secondary btn-sm" style="font-size:11px; padding:2px 8px;">Sair da Mesa</a>
				<?php elseif ($ehPedidoBalcao): ?>
					<a href="<?= $e($url('?sair_balcao=1')) ?>" class="btn btn-outline-secondary btn-sm" style="font-size:11px; padding:2px 8px;">Sair do Balcão</a>
				<?php endif; ?>
				<?php $partial('partials/icone-carrinho'); ?>
			</div>

		</div>
	</nav>

	<?php if ($idMesaAtiva <= 0 && $bannerRotativoAtivo && !empty($bannersLista)): ?>
		<div id="carouselExampleControls" class="carousel slide ocultar-banner-web" data-bs-ride="carousel" data-bs-interval="4000" style="margin-top: 50px; background: #fcd142">
			<div class="carousel-inner">
				<?php foreach ($bannersLista as $idxBanner => $banner): ?>
					<?php
					$fotoBanner = (string) ($banner['foto'] ?? 'sem-foto.jpg');
					$urlCatBanner = trim((string) ($banner['url_categoria'] ?? ''));
					$hrefBanner = $urlCatBanner !== '' ? $url('categoria-' . rawurlencode($urlCatBanner)) : '#';
					?>
					<div class="carousel-item <?= $idxBanner === 0 ? 'active' : '' ?>">
						<a href="<?= $e($hrefBanner) ?>">
							<img class="d-block w-100" src="<?= $e($asset('painel/images/banner_rotativo/' . $fotoBanner)) ?>" alt="Banner" width="100%">
						</a>
					</div>
				<?php endforeach; ?>
			</div>
			<button class="carousel-control-prev" type="button" data-bs-target="#carouselExampleControls" data-bs-slide="prev">
				<span class="carousel-control-prev-icon" aria-hidden="true"></span>
				<span class="visually-hidden">Anterior</span>
			</button>
			<button class="carousel-control-next" type="button" data-bs-target="#carouselExampleControls" data-bs-slide="next">
				<span class="carousel-control-next-icon" aria-hidden="true"></span>
				<span class="visually-hidden">Próximo</span>
			</button>
		</div>
	<?php endif; ?>

	<!-- Menu Start -->
	<div class="container-xxl py-5 margin_top_web" style="margin-bottom: 60px; margin-top: 20px;">
		<div class="margem_container">
			<div class="text-center ocultar-mobile" style="margin-bottom: 15px">
				<h5 class="section-title ff-secondary text-center text-primary fw-normal"><span style="color:#FEA116"><?= $e($tituloSecaoCardapio) ?></span></h5>
			</div>
			<div class="tab-class text-center">
				<ul class="nav nav-pills d-inline-flex justify-content-center border-bottom mb-4" style="width:100%;">
					<li class="nav-item" style="width:34%;">
						<a class="d-flex align-items-center text-start mx-3 ms-0 pb-3 active link-neutro" data-bs-toggle="pill" href="#tab-1">
							<img class="icone_mobile" src="<?= $e($asset('img/icone1.png')) ?>" width="50px" height="50px" alt="Categorias">
							<div class="ps-1">
								<small class="text-body titulo_icones">Categorias</small>
								<h6 class="mt-n1 mb-0 subtitulo_icones" style="font-size: 12px">Produtos</h6>
							</div>
						</a>
					</li>
					<li class="nav-item" style="width:34%;">
						<a class="d-flex align-items-center text-start mx-3 pb-3 link-neutro" data-bs-toggle="pill" href="#tab-2">
							<img class="icone_mobile" src="<?= $e($asset('img/icone2.png')) ?>" width="50px" height="50px" alt="Combos">
							<div class="ps-1">
								<small class="text-body titulo_icones">Combos</small>
								<h6 class="mt-n1 mb-0 subtitulo_icones" style="font-size: 12px">Diversos</h6>
							</div>
						</a>
					</li>
					<li class="nav-item" style="width:32%;">
						<a class="d-flex align-items-center text-start mx-3 me-0 pb-3 link-neutro" data-bs-toggle="pill" href="#tab-3">
							<img class="icone_mobile" src="<?= $e($asset('img/icone3.png')) ?>" width="50px" height="50px" alt="Promoções">
							<div class="ps-1">
								<small class="text-body titulo_icones">Promoções</small>
								<h6 class="mt-n1 mb-0 subtitulo_icones" style="font-size: 12px">Ofertas</h6>
							</div>
						</a>
					</li>
				</ul>

				<div class="tab-content">
					<div id="tab-1" class="tab-pane fade show p-0 active">
						<div class="row g-4">
							<?php foreach ($categorias as $categoria): ?>
								<?php
								$foto = (string) ($categoria['foto'] ?? 'sem-foto.jpg');
								$nome = (string) ($categoria['nome'] ?? '');
								$descricaoCat = (string) ($categoria['descricao'] ?? '');
								$slug = (string) ($categoria['url'] ?? '');
								$mostrar = (string) ($categoria['mostrar'] ?? '');
								$maisSaboresCat = (string) ($categoria['mais_sabores'] ?? 'Não');
								$rotaCategoria = $maisSaboresCat === 'Sim'
									? 'categoria-sabores-' . rawurlencode($slug)
									: 'categoria-' . rawurlencode($slug);
								?>
								<div class="col-md-6 <?= $e($mostrar) ?>">
									<a href="<?= $e($url($rotaCategoria)) ?>" class="link-neutro">
										<div class="d-flex align-items-center">
											<img class="flex-shrink-0 img-fluid" src="<?= $e($asset('painel/images/categorias/' . $foto)) ?>" alt="<?= $e($nome) ?>" style="width: 80px;">
											<div class="w-100 d-flex flex-column text-start ps-4">
												<h5 class="d-flex justify-content-between border-bottom pb-2">
													<span class="titulo_itens" style="color:#2d2e2e;"><?= $e($nome) ?></span>
													<span class="text-primary"></span>
												</h5>
												<small class="fst-italic subtitulo_itens" style="color:#474747"><?= $e($descricaoCat) ?></small>
											</div>
										</div>
									</a>
								</div>
							<?php endforeach; ?>
						</div>
					</div>

					<div id="tab-2" class="tab-pane fade show p-0">
						<div class="row g-4">
							<?php foreach ($combosLista as $prodCombo): ?>
								<div class="col-md-6">
									<a href="<?= $e($url((string) $prodCombo['rota_destino'])) ?>" class="link-neutro">
										<div class="d-flex align-items-center">
											<img class="flex-shrink-0 img-fluid" src="<?= $e($asset('painel/images/produtos/' . (string) $prodCombo['foto'])) ?>" alt="" style="width: 70px;">
											<div class="w-100 d-flex flex-column text-start ps-4">
												<span class="d-flex justify-content-between border-bottom pb-2">
													<span class="titulo_itens" style="color:#2d2e2e;"><?= $e((string) $prodCombo['nome']) ?></span>
													<span class="text-primary valor_itens"><span class="ocultar-mobile">R$ </span><?= $e((string) $prodCombo['valor_venda_formatado']) ?></span>
												</span>
												<small class="fst-italic subtitulo_itens" style="color:#474747"><?= $e((string) $prodCombo['descricao_curta']) ?></small>
											</div>
										</div>
									</a>
								</div>
							<?php endforeach; ?>
						</div>
					</div>

					<div id="tab-3" class="tab-pane fade show p-0">
						<div class="row g-4">
							<?php foreach ($promocoesLista as $prodPromo): ?>
								<?php
								$emPromo = !empty($prodPromo['em_promocao']);
								$descPerc = (int) ($prodPromo['desconto_percentual'] ?? 0);
								?>
								<div class="col-md-6">
									<a href="<?= $e($url((string) $prodPromo['rota_destino'])) ?>" class="link-neutro">
										<div class="d-flex align-items-center">
											<img class="flex-shrink-0 img-fluid" src="<?= $e($asset('painel/images/produtos/' . (string) $prodPromo['foto'])) ?>" alt="" style="width: 70px;">
											<div class="w-100 d-flex flex-column text-start ps-4">
												<span class="d-flex justify-content-between align-items-center border-bottom pb-2">
													<span class="titulo_itens" style="color:#2d2e2e;">
														<?= $e((string) $prodPromo['nome']) ?>
														<?php if ($descPerc > 0): ?>
															<span class="badge bg-danger ms-1" style="font-size:10px;">-<?= $descPerc ?>%</span>
														<?php endif; ?>
													</span>
													<span class="text-primary valor_itens">
														<?php if ($emPromo): ?>
															<del class="text-muted me-1" style="font-size:11px;">R$ <?= $e((string) $prodPromo['valor_venda_formatado']) ?></del>
															<span class="text-success fw-bold"><span class="ocultar-mobile">R$ </span><?= $e((string) $prodPromo['val_promocional_formatado']) ?></span>
														<?php else: ?>
															<span class="ocultar-mobile">R$ </span><?= $e((string) $prodPromo['valor_venda_formatado']) ?>
														<?php endif; ?>
													</span>
												</span>
												<small class="fst-italic subtitulo_itens" style="color:#474747"><?= $e((string) $prodPromo['descricao_curta']) ?></small>
											</div>
										</div>
									</a>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<!-- Menu End -->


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
			<span class="ocultar-mobile" style="margin-left: 15px"> / <a href="<?= $e($url('sistema')) ?>" class="link-neutro"><i class="bi bi-lock" style="color:red"></i> Painel Sistema</a></span>
		</div>
	</div>
</footer>

<?php if (!($imagemStatus === 'aberto.png' && !$mostrarAberto)): ?>
<img src="<?= $e($asset('img/' . $imagemStatus)) ?>" width="70px" class="img-aberto" alt="">
<?php endif; ?>

</body>
</html>
