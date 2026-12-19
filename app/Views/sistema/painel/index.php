<?php
$nomeSistema = (string) ($configSistema['nome_sistema'] ?? 'Delivery Interativo');
$emailSistema = (string) ($configSistema['email_sistema'] ?? '');
$telefoneSistema = (string) ($configSistema['telefone_sistema'] ?? '');
$telefoneFixo = (string) ($configSistema['telefone_fixo'] ?? '');
$enderecoSistema = (string) ($configSistema['endereco_sistema'] ?? '');
$instagramSistema = (string) ($configSistema['instagram_sistema'] ?? '');
$tipoRel = (string) ($configSistema['tipo_rel'] ?? 'PDF');
$tipoMiniatura = (string) ($configSistema['tipo_miniatura'] ?? 'Cores');
$statusWhatsapp = (string) ($configSistema['status_whatsapp'] ?? 'Sim');
$previsaoEntrega = (int) ($configSistema['previsao_entrega'] ?? 60);
$horarioAbertura = substr((string) ($configSistema['horario_abertura'] ?? '18:00:00'), 0, 5);
$horarioFechamento = substr((string) ($configSistema['horario_fechamento'] ?? '00:00:00'), 0, 5);
$textoFechamentoHorario = (string) ($configSistema['texto_fechamento_horario'] ?? '');
$statusEstabelecimento = (string) ($configSistema['status_estabelecimento'] ?? 'Aberto');
$textoFechamento = (string) ($configSistema['texto_fechamento'] ?? '');
$logoSistema = (string) ($configSistema['logo_sistema'] ?? 'logo.png');
$faviconSistema = (string) ($configSistema['favicon_sistema'] ?? 'favicon.png');
$logoRel = (string) ($configSistema['logo_rel'] ?? 'logo_rel.jpg');
$tempoAtualizar = (int) ($configSistema['tempo_atualizar'] ?? 30);
$tipoChave = (string) ($configSistema['tipo_chave'] ?? '');
$chavePix = (string) ($configSistema['chave_pix'] ?? '');
$cnpjSistema = (string) ($configSistema['cnpj_sistema'] ?? $configSistema['cnpj'] ?? '');
$diasApagar = (int) ($configSistema['dias_apagar'] ?? 30);
$impressaoAutomatica = (string) ($configSistema['impressao_automatica'] ?? 'Não');
$fonteComprovante = (int) ($configSistema['fonte_comprovante'] ?? 11);
$bannerRotativo = (string) ($configSistema['banner_rotativo'] ?? 'Sim');
$tokenWhatsapp = (string) ($configSistema['token'] ?? '');
$instanciaWhatsapp = (string) ($configSistema['instancia'] ?? '');
$pedidoMinimo = number_format((float) ($configSistema['pedido_minimo'] ?? 0), 2, '.', '');
$mostrarAberto = (string) ($configSistema['mostrar_aberto'] ?? 'Sim');
$entregaDistancia = (string) ($configSistema['entrega_distancia'] ?? 'Não');
$chaveApiMaps = (string) ($configSistema['chave_api_maps'] ?? '');
$latitudeRest = (string) ($configSistema['latitude_rest'] ?? '');
$longitudeRest = (string) ($configSistema['longitude_rest'] ?? '');
$distanciaEntregaKm = (int) ($configSistema['distancia_entrega_km'] ?? 0);
$valorKm = (int) ($configSistema['valor_km'] ?? 0);
$maisSaboresConfig = (string) ($configSistema['mais_sabores'] ?? 'Média');
$seletorApi = (string) ($configSistema['seletor_api'] ?? 'menuia');
$abrirComprovante = (string) ($configSistema['abrir_comprovante'] ?? 'Não');
$comissaoGarcon = (int) ($configSistema['comissao_garcon'] ?? 10);
$couvert = number_format((float) ($configSistema['couvert'] ?? 0), 2, '.', '');
$aberturaCaixa = (string) ($configSistema['abertura_caixa'] ?? 'Não');
$multaAtraso = number_format((float) ($configSistema['multa_atraso'] ?? 0), 2, '.', '');
$jurosAtraso = number_format((float) ($configSistema['juros_atraso'] ?? 0), 2, '.', '');
$marcaDagua = (string) ($configSistema['marca_dagua'] ?? 'Sim');
$assinaturaRecibo = (string) ($configSistema['assinatura_recibo'] ?? 'Não');
$mostrarAcessos = (string) ($configSistema['mostrar_acessos'] ?? 'Sim');
$apiMerc = (string) ($configSistema['api_merc'] ?? '');
$caixaAbertoFlag = !empty($caixaAberto);
$badgeCaixaSidebar = $caixaAbertoFlag
	? '<small style="color:#4ade80; font-weight:700;"> (Aberto)</small>'
	: '<small style="color:#f87171; font-weight:700;"> (Fechado)</small>';

$permClasses = is_array($permissoesClasses ?? null) ? $permissoesClasses : [];
$permMenus = is_array($permissoesMenus ?? null) ? $permissoesMenus : [];
$pCls = static fn (string $k): string => (string) ($permClasses[$k] ?? '');
$mCls = static fn (string $k): string => (string) ($permMenus[$k] ?? '');

$idUsuario = (int) ($usuario['id'] ?? 0);
$nomeUsuario = (string) ($usuario['nome'] ?? '');
$emailUsuario = (string) ($usuario['email'] ?? '');
$cpfUsuario = (string) ($usuario['cpf'] ?? '');
$nivelUsuario = (string) ($usuario['nivel'] ?? '');
$fotoUsuario = (string) ($usuario['foto'] ?? 'sem-foto.jpg');
$telefoneUsuario = (string) ($usuario['telefone'] ?? '');

$dataAtual = (string) ($dataAtual ?? date('Y-m-d'));
$dataMes = (string) ($dataInicioMes ?? date('Y-m-01'));
$dataAno = (string) ($dataAno ?? date('Y-01-01'));

$totalPedidosIniciados = (int) ($totalPedidosIniciadosHoje ?? 0);
$pedidosIniciadosLista = is_array($pedidosIniciadosHoje ?? null) ? $pedidosIniciadosHoje : [];
if ($totalPedidosIniciados > 1) {
	$textoPedidosNotif = 'Você possui ' . $totalPedidosIniciados . ' novos Pedidos!';
} elseif ($totalPedidosIniciados === 1) {
	$textoPedidosNotif = 'Você possui 1 novo Pedido!';
} else {
	$textoPedidosNotif = 'Você não possui novos Pedidos!';
}
?>
<!DOCTYPE HTML>
<html>
<head>
	<title><?= $e($nomeSistema) ?></title>
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<link rel="shortcut icon" href="<?= $e($asset('img/' . $faviconSistema)) ?>" type="image/x-icon">

	<script type="application/x-javascript"> addEventListener("load", function() { setTimeout(hideURLbar, 0); }, false); function hideURLbar(){ window.scrollTo(0,1); } </script>

	<!-- Bootstrap Core CSS -->
	<link href="<?= $e($asset('painel/css/bootstrap.css')) ?>" rel='stylesheet' type='text/css' />

	<!-- Custom CSS -->
	<link href="<?= $e($asset('painel/css/style.css')) ?>" rel='stylesheet' type='text/css' />

	<!-- font-awesome icons CSS -->
	<link href="<?= $e($asset('painel/css/font-awesome.css')) ?>" rel="stylesheet">
	<!-- //font-awesome icons CSS-->

	<!-- side nav css file -->
	<link href='<?= $e($asset('painel/css/SidebarNav.min.css')) ?>' media='all' rel='stylesheet' type='text/css'/>
	<!-- //side nav css file -->

	<!-- js-->
	<script src="<?= $e($asset('painel/js/jquery-1.11.1.min.js')) ?>"></script>
	<script src="<?= $e($asset('painel/js/modernizr.custom.js')) ?>"></script>

	<!--webfonts-->
	<link href="//fonts.googleapis.com/css?family=PT+Sans:400,400i,700,700i&amp;subset=cyrillic,cyrillic-ext,latin-ext" rel="stylesheet">
	<!--//webfonts-->

	<!-- chart -->
	<script src="<?= $e($asset('painel/js/Chart.js')) ?>"></script>
	<!-- //chart -->

	<!-- Metis Menu -->
	<script src="<?= $e($asset('painel/js/metisMenu.min.js')) ?>"></script>
	<script src="<?= $e($asset('painel/js/custom.js')) ?>"></script>
	<link href="<?= $e($asset('painel/css/custom.css')) ?>" rel="stylesheet">
	<!--//Metis Menu -->
	<style>
		#chartdiv {
			width: 100%;
			height: 295px;
		}
		#tabela td:last-child {
			white-space: nowrap;
		}
		#tabela td:last-child a {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			padding: 3px 4px;
			border-radius: 4px;
			transition: background-color 0.15s ease, transform 0.12s ease;
		}
		#tabela td:last-child a:hover {
			background-color: rgba(0, 0, 0, 0.06);
			transform: scale(1.12);
			text-decoration: none;
		}
		#tabela td img {
			border-radius: 6px;
			object-fit: cover;
		}
	</style>
	<!--pie-chart --><!-- index page sales reviews visitors pie chart -->
	<script src="<?= $e($asset('painel/js/pie-chart.js')) ?>" type="text/javascript"></script>
	<script type="text/javascript">

		$(document).ready(function () {
			$('#demo-pie-1').pieChart({
				barColor: '#2dde98',
				trackColor: '#eee',
				lineCap: 'round',
				lineWidth: 8,
				onStep: function (from, to, percent) {
					$(this.element).find('.pie-value').text(Math.round(percent) + '%');
				}
			});

			$('#demo-pie-2').pieChart({
				barColor: '#8e43e7',
				trackColor: '#eee',
				lineCap: 'butt',
				lineWidth: 8,
				onStep: function (from, to, percent) {
					$(this.element).find('.pie-value').text(Math.round(percent) + '%');
				}
			});

			$('#demo-pie-3').pieChart({
				barColor: '#ffc168',
				trackColor: '#eee',
				lineCap: 'square',
				lineWidth: 8,
				onStep: function (from, to, percent) {
					$(this.element).find('.pie-value').text(Math.round(percent) + '%');
				}
			});


		});

	</script>
	<!-- //pie-chart --><!-- index page sales reviews visitors pie chart -->

	<link rel="stylesheet" type="text/css" href="<?= $e($asset('painel/DataTables/datatables.min.css')) ?>"/>
	<script type="text/javascript" src="<?= $e($asset('painel/DataTables/datatables.min.js')) ?>"></script>

	<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
	<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

	<style type="text/css">
		.select2-selection__rendered {
			line-height: 36px !important;
			font-size:16px !important;
			color:#666666 !important;
		}

		.select2-selection {
			height: 36px !important;
			font-size:16px !important;
			color:#666666 !important;
		}
	</style>

	<script type="text/javascript">
		var basePainelUrl = <?= $json($url('sistema/painel')) ?>;
		var basePainelAssets = <?= $json($asset('painel')) ?>;
		var baseImgAssets = <?= $json($asset('img')) ?>;
	</script>


</head>
<body class="cbp-spmenu-push">
	<div class="main-content">
		<div class="cbp-spmenu cbp-spmenu-vertical cbp-spmenu-left" id="cbp-spmenu-s1">
			<!--left-fixed -navigation-->
			<aside class="sidebar-left" style="overflow: scroll; height:100%; scrollbar-width: thin;">
				<nav class="navbar navbar-inverse">
					<div class="navbar-header">
						<button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target=".collapse" aria-expanded="false">
							<span class="sr-only">Toggle navigation</span>
							<span class="icon-bar"></span>
							<span class="icon-bar"></span>
							<span class="icon-bar"></span>
						</button>
						<h1><a class="navbar-brand" href="<?= $e($url('sistema/painel')) ?>"><span class="fa fa-cutlery"></span> Delivery<span class="dashboard_text"><?= $e($nomeSistema) ?></span></a></h1>
					</div>
					<div class="collapse navbar-collapse" id="bs-example-navbar-collapse-1">
						<ul class="sidebar-menu">
							<li class="header">MENU NAVEGAÇÃO</li>
							<li class="treeview <?= $e($pCls('home')) ?>">
								<a href="<?= $e($url('sistema/painel')) ?>">
									<i class="fa fa-dashboard"></i> <span>Home</span>
								</a>
							</li>

							<li class="treeview <?= $e($pCls('pedidos')) ?>">
								<a href="<?= $e($url('sistema/painel?pagina=pedidos')) ?>">
									<i class="fa fa-motorcycle"></i> <span>Pedidos</span>
								</a>
							</li>

							<li class="treeview <?= $e($pCls('pedidos_esteira')) ?>">
								<a href="<?= $e($url('sistema/painel?pagina=pedidos_esteira')) ?>">
									<i class="fa fa-motorcycle"></i> <span>Pedidos Esteira</span>
								</a>
							</li>

							<li class="treeview <?= $e($pCls('pedidos_mesa')) ?>">
								<a href="<?= $e($url('sistema/painel?pagina=pedidos_mesa')) ?>">
									<i class="fa fa-table"></i> <span>Pedido Cozinha</span>
								</a>
							</li>

							<li class="treeview <?= $e($pCls('caixas')) ?>">
								<a href="<?= $e($url('sistema/painel?pagina=caixas')) ?>">
									<i class="fa fa-briefcase"></i> <span>Caixas <?= $badgeCaixaSidebar ?></span>
								</a>
							</li>

							<li class="treeview <?= $e($mCls('menu_pessoas')) ?>">
								<a href="#">
									<i class="fa fa-users"></i>
									<span>Pessoas</span>
									<i class="fa fa-angle-left pull-right"></i>
								</a>
								<ul class="treeview-menu">
									<li class="<?= $e($pCls('usuarios')) ?>"><a href="<?= $e($url('sistema/painel?pagina=usuarios')) ?>"><i class="fa fa-angle-right"></i> Usuários</a></li>
									<li class="<?= $e($pCls('funcionarios')) ?>"><a href="<?= $e($url('sistema/painel?pagina=funcionarios')) ?>"><i class="fa fa-angle-right"></i> Funcionários</a></li>
									<li class="<?= $e($pCls('clientes')) ?>"><a href="<?= $e($url('sistema/painel?pagina=clientes')) ?>"><i class="fa fa-angle-right"></i> Clientes</a></li>
									<li class="<?= $e($pCls('fornecedores')) ?>"><a href="<?= $e($url('sistema/painel?pagina=fornecedores')) ?>"><i class="fa fa-angle-right"></i> Fornecedores</a></li>
								</ul>
							</li>

							<li class="treeview <?= $e($mCls('menu_cadastros')) ?>">
								<a href="#">
									<i class="fa fa-plus"></i>
									<span>Cadastros</span>
									<i class="fa fa-angle-left pull-right"></i>
								</a>
								<ul class="treeview-menu">
									<li class="<?= $e($pCls('bairros')) ?>"><a href="<?= $e($url('sistema/painel?pagina=bairros')) ?>"><i class="fa fa-angle-right"></i> Bairros / Locais</a></li>
									<li class="<?= $e($pCls('cargos')) ?>"><a href="<?= $e($url('sistema/painel?pagina=cargos')) ?>"><i class="fa fa-angle-right"></i> Cargos</a></li>
									<li class="<?= $e($pCls('dias')) ?>"><a href="<?= $e($url('sistema/painel?pagina=dias')) ?>"><i class="fa fa-angle-right"></i> Dias Fechados</a></li>
									<?php if ($mostrarAcessos === 'Sim'): ?>
										<li class="<?= $e($pCls('grupos')) ?>"><a href="<?= $e($url('sistema/painel?pagina=grupos')) ?>"><i class="fa fa-angle-right"></i> Grupo Acessos</a></li>
										<li class="<?= $e($pCls('acessos')) ?>"><a href="<?= $e($url('sistema/painel?pagina=acessos')) ?>"><i class="fa fa-angle-right"></i> Acessos</a></li>
									<?php endif; ?>
									<li class="<?= $e($pCls('banner_rotativo')) ?>"><a href="<?= $e($url('sistema/painel?pagina=banner_rotativo')) ?>"><i class="fa fa-angle-right"></i> Banner Rotativo</a></li>
									<li class="<?= $e($pCls('mesas')) ?>"><a href="<?= $e($url('sistema/painel?pagina=mesas')) ?>"><i class="fa fa-angle-right"></i> Mesas</a></li>
									<li class="<?= $e($pCls('cupons')) ?>"><a href="<?= $e($url('sistema/painel?pagina=cupons')) ?>"><i class="fa fa-angle-right"></i> Cupons de Desconto</a></li>
									<li class="<?= $e($pCls('adicionais')) ?>"><a href="<?= $e($url('sistema/painel?pagina=adicionais')) ?>"><i class="fa fa-angle-right"></i> Adicionais</a></li>
									<li class="<?= $e($pCls('formas_pgto')) ?>"><a href="<?= $e($url('sistema/painel?pagina=formas_pgto')) ?>"><i class="fa fa-angle-right"></i> Formas de Pagamento</a></li>
									<li class="<?= $e($pCls('frequencias')) ?>"><a href="<?= $e($url('sistema/painel?pagina=frequencias')) ?>"><i class="fa fa-angle-right"></i> Frequências</a></li>
								</ul>
							</li>

							<li class="treeview <?= $e($mCls('menu_produtos')) ?>">
								<a href="#">
									<i class="fa fa-cutlery"></i>
									<span>Produtos</span>
									<i class="fa fa-angle-left pull-right"></i>
								</a>
								<ul class="treeview-menu">
									<li class="<?= $e($pCls('produtos')) ?>"><a href="<?= $e($url('sistema/painel?pagina=produtos')) ?>"><i class="fa fa-angle-right"></i> Produtos</a></li>
									<li class="<?= $e($pCls('categorias')) ?>"><a href="<?= $e($url('sistema/painel?pagina=categorias')) ?>"><i class="fa fa-angle-right"></i> Categorias</a></li>
									<li class="<?= $e($pCls('estoque')) ?>"><a href="<?= $e($url('sistema/painel?pagina=estoque')) ?>"><i class="fa fa-angle-right"></i> Estoque</a></li>
									<li class="<?= $e($pCls('entradas')) ?>"><a href="<?= $e($url('sistema/painel?pagina=entradas')) ?>"><i class="fa fa-angle-right"></i> Entradas</a></li>
									<li class="<?= $e($pCls('saidas')) ?>"><a href="<?= $e($url('sistema/painel?pagina=saidas')) ?>"><i class="fa fa-angle-right"></i> Saídas</a></li>
								</ul>
							</li>

							<li class="treeview <?= $e($mCls('menu_financeiro')) ?>">
								<a href="#">
									<i class="fa fa-dollar"></i>
									<span>Financeiro</span>
									<i class="fa fa-angle-left pull-right"></i>
								</a>
								<ul class="treeview-menu">
									<li class="<?= $e($pCls('vendas')) ?>"><a href="<?= $e($url('sistema/painel?pagina=vendas')) ?>"><i class="fa fa-angle-right"></i> Vendas / Pedidos</a></li>
									<li class="<?= $e($pCls('lista_pedidos_mesas')) ?>"><a href="<?= $e($url('sistema/painel?pagina=lista_pedidos_mesas')) ?>"><i class="fa fa-angle-right"></i> Lista Pedidos Mesas</a></li>
									<li class="<?= $e($pCls('pagar')) ?>"><a href="<?= $e($url('sistema/painel?pagina=pagar')) ?>"><i class="fa fa-angle-right"></i> Contas à Pagar</a></li>
									<li class="<?= $e($pCls('receber')) ?>"><a href="<?= $e($url('sistema/painel?pagina=receber')) ?>"><i class="fa fa-angle-right"></i> Contas à Receber</a></li>
									<li class="<?= $e($pCls('compras')) ?>"><a href="<?= $e($url('sistema/painel?pagina=compras')) ?>"><i class="fa fa-angle-right"></i> Compras</a></li>
									<li class="<?= $e($pCls('comissoes')) ?>"><a href="<?= $e($url('sistema/painel?pagina=comissoes')) ?>"><i class="fa fa-angle-right"></i> Lista de Comissões</a></li>
								</ul>
							</li>

							<li class="treeview <?= $e($mCls('menu_relatorio')) ?>">
								<a href="#">
									<i class="fa fa-file-pdf-o"></i>
									<span>Relatórios</span>
									<i class="fa fa-angle-left pull-right"></i>
								</a>
								<ul class="treeview-menu">
									<li class="<?= $e($pCls('rel_produtos')) ?>"><a href="<?= $e($url('sistema/painel/rel/produtos')) ?>" target="_blank"><i class="fa fa-angle-right"></i> Produtos</a></li>
									<li class="<?= $e($pCls('rel_contas')) ?>"><a href="" data-toggle="modal" data-target="#RelCon"><i class="fa fa-angle-right"></i> Relatório de Contas</a></li>
									<li class="<?= $e($pCls('rel_financeiro')) ?>"><a href="" data-toggle="modal" data-target="#modalRelFin"><i class="fa fa-angle-right"></i> Rel Financeiro</a></li>
									<li class="<?= $e($pCls('rel_lucro')) ?>"><a href="" data-toggle="modal" data-target="#RelLucro"><i class="fa fa-angle-right"></i> Demonstrativo de Lucro</a></li>
									<li class="<?= $e($pCls('rel_vendas')) ?>"><a href="" data-toggle="modal" data-target="#RelVen"><i class="fa fa-angle-right"></i> Vendas / Pedidos</a></li>
									<li class="<?= $e($pCls('rel_sintetico_despesas')) ?>"><a href="" data-toggle="modal" data-target="#modalRelSinDesp"><i class="fa fa-angle-right"></i> Sintético Despesas</a></li>
									<li class="<?= $e($pCls('rel_sintetico_receber')) ?>"><a href="" data-toggle="modal" data-target="#modalRelSinRec"><i class="fa fa-angle-right"></i> Sintético Recebimentos</a></li>
									<li class="<?= $e($pCls('rel_sintetico_receber')) ?>"><a href="<?= $e($url('sistema/painel/rel/sintetico-inadimplentes')) ?>" target="_blank"><i class="fa fa-angle-right"></i> Clientes Inadimplentes</a></li>
									<li class="<?= $e($pCls('rel_balanco')) ?>"><a href="<?= $e($url('sistema/painel/rel/balanco-anual')) ?>" target="_blank"><i class="fa fa-angle-right"></i> Balanço Anual</a></li>
								</ul>
							</li>

							<li class="treeview <?= $e($pCls('novo_pedido')) ?>">
								<a href="<?= $e($url('sistema/painel?pagina=novo_pedido')) ?>">
									<i class="fa fa-columns"></i> <span>Pedido Mesa</span>
								</a>
							</li>

							<li class="treeview <?= $e($pCls('pedido_balcao')) ?>">
								<form method="POST" action="<?= $e($url('index')) ?>" target="_blank" style="margin:0;">
									<input type="hidden" name="id_mesa" value="">
									<input type="hidden" name="id_abertura_mesa" value="">
									<input type="hidden" name="pedido_balcao" value="BALCÃO">
									<button type="submit" style="background:transparent; color:#b8c7ce; border:none; outline:none; font-size:14px; padding:12px 5px 12px 15px; width:100%; text-align:left;">
										<i class="fa fa-calculator"></i> <span style="margin-left:5px;">Pedido Balcão</span>
									</button>
								</form>
							</li>

							<li class="treeview <?= $e($pCls('tarefas')) ?>">
								<a href="<?= $e($url('sistema/painel?pagina=tarefas')) ?>">
									<i class="fa fa-calendar"></i> <span>Tarefas / Agenda</span>
								</a>
							</li>

							<li class="treeview <?= $e($pCls('anotacoes')) ?>">
								<a href="<?= $e($url('sistema/painel?pagina=anotacoes')) ?>">
									<i class="fa fa-sticky-note"></i> <span>Anotações</span>
								</a>
							</li>

							<li class="treeview <?= $e($pCls('minhas_comissoes')) ?>">
								<a href="<?= $e($url('sistema/painel?pagina=minhas_comissoes')) ?>">
									<i class="fa fa-usd"></i> <span>Minhas Comissões</span>
								</a>
							</li>

						</ul>
					</div>
					<!-- /.navbar-collapse -->
				</nav>
			</aside>
		</div>
		<!--left-fixed -navigation-->

		<!-- header-starts -->
		<div class="sticky-header header-section ">
			<div class="header-left">
				<!--toggle button start-->
				<button id="showLeftPush" data-toggle="collapse" data-target=".collapse"><i class="fa fa-bars"></i></button>
				<!--toggle button end-->
				<div class="profile_details_left"><!--notifications of menu start -->
					<ul class="nofitications-dropdown">
						<li class="dropdown head-dpdn">
							<a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><i class="fa fa-cutlery" style="color:#FFF"></i><span class="badge"><?= $totalPedidosIniciados ?></span></a>
							<ul class="dropdown-menu">
								<li>
									<div class="notification_header">
										<h3><?= $e($textoPedidosNotif) ?></h3>
									</div>
								</li>

								<?php foreach ($pedidosIniciadosLista as $pedNotif): ?>
									<li>
										<a href="<?= $e($url('sistema/painel?pagina=pedidos')) ?>">
											<div class="user_img"><img src="<?= $e($asset('painel/images/user.png')) ?>" alt=""></div>
											<div class="notification_desc">
												<p><b>Pedido <?= (int) $pedNotif['id'] ?></b> Valor: <span style="color:green !important"><?= $e((string) $pedNotif['valor_formatado']) ?></span></p>
												<p><span>Cliente <?= $e((string) ($pedNotif['nome_cliente'] ?? 'Nenhum!')) ?></span></p>
											</div>
											<div class="clearfix"></div>
										</a>
									</li>
									<hr style="margin:2px">
								<?php endforeach; ?>

								<li>
									<div class="notification_bottom">
										<a href="<?= $e($url('sistema/painel?pagina=pedidos')) ?>">Ir para os Pedidos</a>
									</div>
								</li>
							</ul>
						</li>
					</ul>
					<div class="clearfix"> </div>
				</div>

			</div>
			<div class="header-right">

				<div class="profile_details">
					<ul>
						<li class="dropdown profile_details_drop">
							<a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
								<div class="profile_img">
									<span class="prfil-img"><img src="<?= $e($asset('painel/images/perfil/' . $fotoUsuario)) ?>" alt="" width="50px" height="50px"> </span>
									<div class="user-name esc">
										<p><?= $e($nomeUsuario) ?></p>
										<span><?= $e($nivelUsuario) ?></span>
									</div>
									<i class="fa fa-angle-down lnr"></i>
									<i class="fa fa-angle-up lnr"></i>
									<div class="clearfix"></div>
								</div>
							</a>
							<ul class="dropdown-menu drp-mnu">
								<li class="<?= $e($pCls('configuracoes')) ?>"> <a href="" data-toggle="modal" data-target="#modalConfig"><i class="fa fa-cog"></i> Configurações</a> </li>
								<li> <a href="" data-toggle="modal" data-target="#modalPerfil"><i class="fa fa-user"></i> Perfil</a> </li>
								<li> <a href="<?= $e($url('sistema/painel/logout')) ?>"><i class="fa fa-sign-out"></i> Sair</a> </li>
							</ul>
						</li>
					</ul>
				</div>
				<div class="clearfix"> </div>
			</div>
			<div class="clearfix"> </div>
		</div>
		<!-- //header-ends -->

		<!-- main content start-->
		<div id="page-wrapper">
			<?php $partial('sistema/painel/paginas/' . $pagina); ?>
		</div>

	</div>

	<!-- new added graphs chart js-->
	<script src="<?= $e($asset('painel/js/Chart.bundle.js')) ?>"></script>
	<script src="<?= $e($asset('painel/js/utils.js')) ?>"></script>

	<!-- Classie --><!-- for toggle left push menu script -->
	<script src="<?= $e($asset('painel/js/classie.js')) ?>"></script>
	<script>
		var menuLeft = document.getElementById( 'cbp-spmenu-s1' ),
		showLeftPush = document.getElementById( 'showLeftPush' ),
		body = document.body;

		showLeftPush.onclick = function() {
			classie.toggle( this, 'active' );
			classie.toggle( body, 'cbp-spmenu-push-toright' );
			classie.toggle( menuLeft, 'cbp-spmenu-open' );
			disableOther( 'showLeftPush' );
		};


		function disableOther( button ) {
			if( button !== 'showLeftPush' ) {
				classie.toggle( showLeftPush, 'disabled' );
			}
		}
	</script>
	<!-- //Classie --><!-- //for toggle left push menu script -->

	<!--scrolling js-->
	<script src="<?= $e($asset('painel/js/jquery.nicescroll.js')) ?>"></script>
	<script src="<?= $e($asset('painel/js/scripts.js')) ?>"></script>
	<!--//scrolling js-->

	<!-- side nav js -->
	<script src='<?= $e($asset('painel/js/SidebarNav.min.js')) ?>' type='text/javascript'></script>
	<script>
		$('.sidebar-menu').SidebarNav()
	</script>
	<!-- //side nav js -->

	<!-- Bootstrap Core JavaScript -->
	<script src="<?= $e($asset('painel/js/bootstrap.js')) ?>"> </script>
	<!-- //Bootstrap Core JavaScript -->

	<!-- Mascaras JS -->
	<script type="text/javascript" src="<?= $e($asset('js/mascaras.js')) ?>"></script>

	<!-- Ajax para funcionar Mascaras JS -->
	<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.11/jquery.mask.min.js"></script>


<!-- Modal Perfil -->
<div class="modal fade" id="modalPerfil" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="exampleModalLabel">Alterar Dados</h4>
				<button id="btn-fechar-perfil" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -25px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<form id="form-perfil">
			<div class="modal-body">

					<div class="row">
						<div class="col-md-6">
								<label>Nome</label>
								<input type="text" class="form-control" id="nome_perfil" name="nome" placeholder="Seu Nome" value="<?= $e($nomeUsuario) ?>" required>
						</div>

						<div class="col-md-6">
								<label>Email</label>
								<input type="email" class="form-control" id="email_perfil" name="email" placeholder="Seu Nome" value="<?= $e($emailUsuario) ?>" required>
						</div>
					</div>

					<div class="row">
						<div class="col-md-6">
								<label>Telefone</label>
								<input type="text" class="form-control" id="telefone_perfil" name="telefone" placeholder="Seu Telefone" value="<?= $e($telefoneUsuario) ?>" required>
						</div>

						<div class="col-md-6">
								<label>CPF</label>
								<input type="text" class="form-control" id="cpf_perfil" name="cpf" placeholder="Seu CPF" value="<?= $e($cpfUsuario) ?>">
						</div>
					</div>

					<div class="row">
						<div class="col-md-6">
								<label>Senha</label>
								<input type="password" class="form-control" id="senha_perfil" name="senha" placeholder="Nova Senha (opcional)" value="" autocomplete="new-password">
						</div>

						<div class="col-md-6">
								<label>Confirmar Senha</label>
								<input type="password" class="form-control" id="conf_senha_perfil" name="conf_senha" placeholder="Confirmar Senha" value="" autocomplete="new-password">
						</div>
					</div>

					<div class="row">
						<div class="col-md-6">
								<label>Foto</label>
								<input type="file" class="form-control" id="foto_perfil" name="foto" value="<?= $e($fotoUsuario) ?>" onchange="carregarImgPerfil()">
						</div>

						<div class="col-md-6">
							<img src="<?= $e($asset('painel/images/perfil/' . $fotoUsuario)) ?>" width="80px" id="target-usu">
						</div>
					</div>

					<input type="hidden" name="id_usuario" value="<?= $idUsuario ?>">

				<br>
				<small><div id="msg-perfil" align="center"></div></small>
			</div>
			<div class="modal-footer">
				<button type="submit" class="btn btn-primary">Salvar</button>
			</div>
			</form>
		</div>
	</div>
</div>


<!-- Modal Config -->
<div class="modal fade" id="modalConfig" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="exampleModalLabel">Editar Configurações</h4>
				<button id="btn-fechar-config" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -25px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<form id="form-config">
			<div class="modal-body">

					<div class="row">
						<div class="col-md-3">
								<label>Nome do Projeto</label>
								<input type="text" class="form-control" id="nome_sistema" name="nome_sistema" placeholder="Delivery Interativo" value="<?= $e($nomeSistema) ?>" required>
						</div>

						<div class="col-md-3">
								<label>Email Sistema</label>
								<input type="email" class="form-control" id="email_sistema" name="email_sistema" placeholder="Email do Sistema" value="<?= $e($emailSistema) ?>" >
						</div>

						<div class="col-md-3">
								<label>Telefone Sistema</label>
								<input type="text" class="form-control" id="telefone_sistema" name="telefone_sistema" placeholder="Telefone do Sistema" value="<?= $e($telefoneSistema) ?>" required>
						</div>

						<div class="col-md-3">
								<label>Telefone Fixo</label>
								<input type="text" class="form-control" id="telefone_fixo" name="telefone_fixo" placeholder="Telefone Fixo" value="<?= $e($telefoneFixo) ?>" >
						</div>
					</div>

					<div class="row">
						<div class="col-md-6">
								<label>Endereço <small>(Rua Número Bairro e Cidade)</small></label>
								<input type="text" class="form-control" id="endereco_sistema" name="endereco_sistema" placeholder="Rua X..." value="<?= $e($enderecoSistema) ?>" >
						</div>

						<div class="col-md-6">
								<label>Instagram</label>
								<input type="text" class="form-control" id="instagram_sistema" name="instagram_sistema" placeholder="Link do Instagram" value="<?= $e($instagramSistema) ?>">
						</div>
					</div>

					<div class="row">
						<div class="col-md-3">
								<label>Tipo Relatório</label>
								<select class="form-control" name="tipo_rel">
									<option value="PDF" <?= $tipoRel === 'PDF' ? 'selected' : '' ?> >PDF</option>
									<option value="HTML" <?= $tipoRel === 'HTML' ? 'selected' : '' ?> >HTML</option>
								</select>
						</div>

						<div class="col-md-3">
								<label>Mostrar Miniaturas</label>
								<select class="form-control" name="tipo_miniatura">
									<option value="Cores" <?= $tipoMiniatura === 'Cores' ? 'selected' : '' ?> >Cores</option>
									<option value="Foto" <?= $tipoMiniatura === 'Foto' ? 'selected' : '' ?> >Foto</option>
								</select>
						</div>

						<div class="col-md-3">
								<label>Status Whatsapp</label>
								<select class="form-control" name="status_whatsapp">
									<option value="Sim" <?= $statusWhatsapp === 'Sim' ? 'selected' : '' ?> >Sim</option>
									<option value="Não" <?= $statusWhatsapp === 'Não' ? 'selected' : '' ?> >Não</option>
									<option value="Api" <?= $statusWhatsapp === 'Api' ? 'selected' : '' ?> >Api</option>
								</select>
						</div>

						<div class="col-md-3">
								<label>Previsão Entrega <small>Minutos</small></label>
								<input type="number" class="form-control" id="previsao_entrega" name="previsao_entrega" placeholder="Previsão Minutos" value="<?= $previsaoEntrega ?>" required>
						</div>
					</div>

					<div class="row">
						<div class="col-md-2">
								<label>Abertura</label>
								<input type="time" name="horario_abertura" class="form-control" value="<?= $e($horarioAbertura) ?>">
						</div>

						<div class="col-md-2">
								<label>Fechamento</label>
								<input type="time" name="horario_fechamento" class="form-control" value="<?= $e($horarioFechamento) ?>">
						</div>

						<div class="col-md-8">
							<label>Texto Fechamento <small>Fora do Horário</small></label>
								<input maxlength="255" type="text" name="texto_fechamento_horario" class="form-control" value="<?= $e($textoFechamentoHorario) ?>" placeholder="Texto que vai aparecer quando o cliente tentar fazer pedido fora do horário de funcionamento">
						</div>
					</div>

					<div class="row">
						<div class="col-md-3">
								<label>Estabelecimento</label>
								<select class="form-control" name="status_estabelecimento">
									<option value="Aberto" <?= $statusEstabelecimento === 'Aberto' ? 'selected' : '' ?> >Aberto</option>
									<option value="Fechado" <?= $statusEstabelecimento === 'Fechado' ? 'selected' : '' ?> >Fechado</option>
								</select>
						</div>
						<div class="col-md-9">
							<label>Texto Fechamento <small>(Imprevisto)</small></label>
								<input maxlength="255" type="text" name="texto_fechamento" class="form-control" value="<?= $e($textoFechamento) ?>" placeholder="Caso marque a opção de Estabelecimento Fechado, coloque aqui o texto que deseja aparecer">
						</div>
					</div>

					<div class="row">
						<div class="col-md-3">
								<label>Atualizar Pedidos</label>
								<input type="number" name="tempo_atualizar" class="form-control" value="<?= $tempoAtualizar ?>" placeholder="Tempo Segundos" min="5">
						</div>

						<div class="col-md-3">
								<label>CNPJ da Loja</label>
								<input type="text" name="cnpj_sistema" id="cnpj" class="form-control" value="<?= $e($cnpjSistema) ?>" placeholder="CNPJ caso tenha">
						</div>

						<div class="col-md-3">
								<label>Tipo Chave Pix</label>
								<select class="form-control" name="tipo_chave">
									<option value="CNPJ" <?= $tipoChave === 'CNPJ' ? 'selected' : '' ?>>CNPJ</option>
									<option value="CPF" <?= $tipoChave === 'CPF' ? 'selected' : '' ?>>CPF</option>
									<option value="Código" <?= $tipoChave === 'Código' ? 'selected' : '' ?>>Código</option>
									<option value="Telefone" <?= $tipoChave === 'Telefone' ? 'selected' : '' ?>>Telefone</option>
									<option value="Email" <?= $tipoChave === 'Email' ? 'selected' : '' ?>>Email</option>
								</select>
						</div>

						<div class="col-md-3">
								<label>Chave Pix</label>
								<input type="text" name="chave_pix" class="form-control" value="<?= $e($chavePix) ?>" placeholder="Chave Pix">
						</div>
					</div>

					<div class="row">
						<div class="col-md-3">
								<label>Dias Limpar Banco</label>
								<input type="number" name="dias_apagar" id="dias_apagar" class="form-control" value="<?= $diasApagar ?>" placeholder="Limpar Banco de Dados" min="1">
						</div>

						<div class="col-md-3">
								<label>Impressão Automática</label>
								<select class="form-control" name="impressao_automatica">
									<option value="Sim" <?= $impressaoAutomatica === 'Sim' ? 'selected' : '' ?>>Sim (Painel Pedidos)</option>
									<option value="Site" <?= $impressaoAutomatica === 'Site' ? 'selected' : '' ?>>Sim (Pedido Cliente Site)</option>
									<option value="Não" <?= $impressaoAutomatica === 'Não' ? 'selected' : '' ?>>Não</option>
								</select>
						</div>

						<div class="col-md-3">
								<label>Fonte Comprovante</label>
								<input type="number" name="fonte_comprovante" id="fonte_comprovante" class="form-control" value="<?= $fonteComprovante ?>" placeholder="Tamanho Letra" min="8">
						</div>

						<div class="col-md-3">
								<label>Banner Rotativo</label>
								<select class="form-control" name="banner_rotativo">
									<option value="Sim" <?= $bannerRotativo === 'Sim' ? 'selected' : '' ?>>Sim</option>
									<option value="Não" <?= $bannerRotativo === 'Não' ? 'selected' : '' ?>>Não</option>
								</select>
						</div>
					</div>

					<div class="row">
						<div class="col-md-3">
								<label>Token API WhatsApp</label>
								<input type="text" name="token" id="token" class="form-control" value="<?= $e($tokenWhatsapp) ?>" placeholder="Token da API (opcional)">
						</div>
						<div class="col-md-4">
								<label>Instância API WhatsApp</label>
								<input type="text" name="instancia" id="instancia" class="form-control" value="<?= $e($instanciaWhatsapp) ?>" placeholder="Instância da API (opcional)">
						</div>
						<div class="col-md-2">
								<label>Pedido Mínimo</label>
								<input type="text" name="pedido_minimo" id="pedido_minimo" class="form-control" value="<?= $e($pedidoMinimo) ?>" placeholder="Valor Mínimo">
						</div>
						<div class="col-md-3">
								<label>Mostrar Aberto</label>
								<select class="form-control" name="mostrar_aberto">
									<option value="Sim" <?= $mostrarAberto === 'Sim' ? 'selected' : '' ?>>Sim</option>
									<option value="Não" <?= $mostrarAberto === 'Não' ? 'selected' : '' ?>>Não</option>
								</select>
						</div>
					</div>

					<div class="row">
						<div class="col-md-3">
								<label>Tipo de Frete</label>
								<select class="form-control" name="entrega_distancia">
									<option value="Sim" <?= $entregaDistancia === 'Sim' ? 'selected' : '' ?>>Por Distância</option>
									<option value="Não" <?= $entregaDistancia === 'Não' ? 'selected' : '' ?>>Local / Bairro</option>
								</select>
						</div>
						<div class="col-md-3">
								<label>Chave API Maps</label>
								<input type="text" name="chave_api_maps" id="chave_api_maps" class="form-control" value="<?= $e($chaveApiMaps) ?>" placeholder="API Google Maps">
						</div>
						<div class="col-md-3">
								<label>Latitude Restaurante</label>
								<input type="text" name="latitude_rest" id="latitude_rest" class="form-control" value="<?= $e($latitudeRest) ?>" placeholder="Coordenadas Latitude">
						</div>
						<div class="col-md-3">
								<label>Longitude Restaurante</label>
								<input type="text" name="longitude_rest" id="longitude_rest" class="form-control" value="<?= $e($longitudeRest) ?>" placeholder="Coordenadas Longitude">
						</div>
					</div>

					<div class="row">
						<div class="col-md-4">
								<label>Distância Máxima Entrega KM</label>
								<input type="number" name="distancia_entrega_km" id="distancia_entrega_km" class="form-control" value="<?= $distanciaEntregaKm ?>" placeholder="Entregar até x KM" min="0">
						</div>
						<div class="col-md-3">
								<label>Valor por KM</label>
								<input type="number" name="valor_km" id="valor_km" class="form-control" value="<?= $valorKm ?>" placeholder="Valor cobrado por KM" min="0">
						</div>
						<div class="col-md-5">
								<label>Cobrar Mais Sabores</label>
								<select class="form-control" name="mais_sabores">
									<option value="Média" <?= $maisSaboresConfig === 'Média' ? 'selected' : '' ?>>Média dos Valores</option>
									<option value="Maior Valor" <?= $maisSaboresConfig === 'Maior Valor' ? 'selected' : '' ?>>Maior Valor</option>
								</select>
						</div>
					</div>

					<div class="row">
						<div class="col-md-3">
								<label>Seletor API WhatsApp</label>
								<select class="form-control" name="seletor_api">
									<option value="menuia" <?= $seletorApi === 'menuia' ? 'selected' : '' ?>>Menuia</option>
									<option value="wm" <?= $seletorApi === 'wm' ? 'selected' : '' ?>>WordMensagens</option>
									<option value="newtek" <?= $seletorApi === 'newtek' ? 'selected' : '' ?>>Newtek</option>
								</select>
						</div>

						<div class="col-md-3">
								<label>Abrir Comprovante</label>
								<select class="form-control" name="abrir_comprovante">
									<option value="Sim" <?= $abrirComprovante === 'Sim' ? 'selected' : '' ?>>Sim</option>
									<option value="Não" <?= $abrirComprovante === 'Não' ? 'selected' : '' ?>>Não</option>
								</select>
						</div>

						<div class="col-md-3">
								<label>Comissão Garçon %</label>
								<input type="number" name="comissao_garcon" id="comissao_garcon" class="form-control" value="<?= $e((string) $comissaoGarcon) ?>" min="0" placeholder="10">
						</div>

						<div class="col-md-3">
								<label>Taxa Couvert R$</label>
								<input type="text" name="couvert" id="couvert" class="form-control" value="<?= $e($couvert) ?>" placeholder="0.00">
						</div>
					</div>

					<div class="row">
						<div class="col-md-3">
								<label>Abertura Obrigatória Caixa</label>
								<select class="form-control" name="abertura_caixa">
									<option value="Não" <?= $aberturaCaixa === 'Não' ? 'selected' : '' ?>>Não</option>
									<option value="Sim" <?= $aberturaCaixa === 'Sim' ? 'selected' : '' ?>>Sim</option>
								</select>
						</div>
						<div class="col-md-3">
								<label>Multa Atraso Conta R$</label>
								<input type="text" name="multa_atraso" class="form-control" value="<?= $e($multaAtraso) ?>" placeholder="0.00">
						</div>
						<div class="col-md-3">
								<label>Juros Atraso Dia %</label>
								<input type="text" name="juros_atraso" class="form-control" value="<?= $e($jurosAtraso) ?>" placeholder="0.00">
						</div>
						<div class="col-md-3">
								<label>Marca D'água Relatório</label>
								<select class="form-control" name="marca_dagua">
									<option value="Sim" <?= $marcaDagua === 'Sim' ? 'selected' : '' ?>>Sim</option>
									<option value="Não" <?= $marcaDagua === 'Não' ? 'selected' : '' ?>>Não</option>
								</select>
						</div>
					</div>

					<div class="row">
						<div class="col-md-3">
								<label>Assinatura Recibo</label>
								<select class="form-control" name="assinatura_recibo">
									<option value="Não" <?= $assinaturaRecibo === 'Não' ? 'selected' : '' ?>>Não</option>
									<option value="Sim" <?= $assinaturaRecibo === 'Sim' ? 'selected' : '' ?>>Sim</option>
								</select>
						</div>
						<div class="col-md-3">
								<label>Mostrar Menu Acessos</label>
								<select class="form-control" name="mostrar_acessos">
									<option value="Sim" <?= $mostrarAcessos === 'Sim' ? 'selected' : '' ?>>Sim</option>
									<option value="Não" <?= $mostrarAcessos === 'Não' ? 'selected' : '' ?>>Não</option>
								</select>
						</div>
						<div class="col-md-6">
								<label>Token API Mercado Pago</label>
								<input type="text" name="api_merc" class="form-control" value="<?= $e($apiMerc) ?>" placeholder="Access Token Mercado Pago (opcional)" <?= empty($ehAdmin) ? 'readonly' : '' ?>>
						</div>
					</div>

					<div class="row">
						<div class="col-md-4">
								<div class="form-group">
									<label>Logo (*PNG)</label>
									<input class="form-control" type="file" name="foto-logo" onChange="carregarImgLogo();" id="foto-logo">
								</div>
							</div>
							<div class="col-md-2">
								<div id="divImg">
									<img src="<?= $e($asset('img/' . $logoSistema)) ?>" width="80px" id="target-logo">
								</div>
							</div>

							<div class="col-md-4">
								<div class="form-group">
									<label>Ícone (*Png)</label>
									<input class="form-control" type="file" name="foto-icone" onChange="carregarImgIcone();" id="foto-icone">
								</div>
							</div>
							<div class="col-md-2">
								<div id="divImg">
									<img src="<?= $e($asset('img/' . $faviconSistema)) ?>" width="50px" id="target-icone">
								</div>
							</div>
					</div>

					<div class="row">
							<div class="col-md-4">
								<div class="form-group">
									<label>Logo Relatório (*Jpg)</label>
									<input class="form-control" type="file" name="foto-logo-rel" onChange="carregarImgLogoRel();" id="foto-logo-rel">
								</div>
							</div>
							<div class="col-md-2">
								<div id="divImg">
									<img src="<?= $e($asset('img/' . $logoRel)) ?>" width="80px" id="target-logo-rel">
								</div>
							</div>
					</div>

				<br>
				<small><div id="msg-config" align="center"></div></small>
			</div>
			<div class="modal-footer">
				<button type="submit" class="btn btn-primary">Salvar</button>
			</div>
			</form>
		</div>
	</div>
</div>


<!-- Modal Rel Contas -->
<div class="modal fade" id="RelCon" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="exampleModalLabel">Relatório de Contas
					<small>(
						<a href="#" onclick="datas('1980-01-01', 'tudo-Con', 'Con'); return false;">
							<span style="color:#000" id="tudo-Con">Tudo</span>
						</a> /
						<a href="#" onclick="datas(<?= $js($dataAtual) ?>, 'hoje-Con', 'Con'); return false;">
							<span id="hoje-Con">Hoje</span>
						</a> /
						<a href="#" onclick="datas(<?= $js($dataMes) ?>, 'mes-Con', 'Con'); return false;">
							<span style="color:#000" id="mes-Con">Mês</span>
						</a> /
						<a href="#" onclick="datas(<?= $js($dataAno) ?>, 'ano-Con', 'Con'); return false;">
							<span style="color:#000" id="ano-Con">Ano</span>
						</a>
					)</small>
				</h4>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<form method="post" action="<?= $e($url('sistema/painel/rel/contas')) ?>" target="_blank">
				<div class="modal-body">

					<div class="row">
						<div class="col-md-4">
							<div class="form-group">
								<label>Data Inicial</label>
								<input type="date" class="form-control" name="dataInicial" id="dataInicialRel-Con" value="<?= $e($dataAtual) ?>" required>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label>Data Final</label>
								<input type="date" class="form-control" name="dataFinal" id="dataFinalRel-Con" value="<?= $e($dataAtual) ?>" required>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label>Pago</label>
								<select class="form-control" name="pago" style="width:100%;">
									<option value="">Todas</option>
									<option value="Sim">Somente Pagas</option>
									<option value="Não">Pendentes</option>
								</select>
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label>Pagar / Receber</label>
								<select class="form-control sel13" name="tabela" style="width:100%;">
									<option value="pagar">Contas à Pagar</option>
									<option value="receber">Contas à Receber</option>
								</select>
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">
								<label>Consultar Por</label>
								<select class="form-control sel13" name="busca" style="width:100%;">
									<option value="data_venc">Data de Vencimento</option>
									<option value="data_pgto">Data de Pagamento</option>
								</select>
							</div>
						</div>
					</div>

				</div>

				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Gerar Relatório</button>
				</div>
			</form>
		</div>
	</div>
</div>


<!-- Modal Rel Lucro -->
<div class="modal fade" id="RelLucro" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="exampleModalLabel">Demonstrativo de Lucro
					<small>(
						<a href="#" onclick="datas('1980-01-01', 'tudo-Luc', 'Luc'); return false;">
							<span style="color:#000" id="tudo-Luc">Tudo</span>
						</a> /
						<a href="#" onclick="datas(<?= $js($dataAtual) ?>, 'hoje-Luc', 'Luc'); return false;">
							<span id="hoje-Luc">Hoje</span>
						</a> /
						<a href="#" onclick="datas(<?= $js($dataMes) ?>, 'mes-Luc', 'Luc'); return false;">
							<span style="color:#000" id="mes-Luc">Mês</span>
						</a> /
						<a href="#" onclick="datas(<?= $js($dataAno) ?>, 'ano-Luc', 'Luc'); return false;">
							<span style="color:#000" id="ano-Luc">Ano</span>
						</a>
					)</small>
				</h4>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<form method="post" action="<?= $e($url('sistema/painel/rel/lucro')) ?>" target="_blank">
				<div class="modal-body">

					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label>Data Inicial</label>
								<input type="date" class="form-control" name="dataInicial" id="dataInicialRel-Luc" value="<?= $e($dataAtual) ?>" required>
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">
								<label>Data Final</label>
								<input type="date" class="form-control" name="dataFinal" id="dataFinalRel-Luc" value="<?= $e($dataAtual) ?>" required>
							</div>
						</div>
					</div>

				</div>

				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Gerar Relatório</button>
				</div>
			</form>
		</div>
	</div>
</div>


<!-- Modal Rel Vendas -->
<div class="modal fade" id="RelVen" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="exampleModalLabel">Relatório de Vendas
					<small>(
						<a href="#" onclick="datas('1980-01-01', 'tudo-Ven', 'Ven'); return false;">
							<span style="color:#000" id="tudo-Ven">Tudo</span>
						</a> /
						<a href="#" onclick="datas(<?= $js($dataAtual) ?>, 'hoje-Ven', 'Ven'); return false;">
							<span id="hoje-Ven">Hoje</span>
						</a> /
						<a href="#" onclick="datas(<?= $js($dataMes) ?>, 'mes-Ven', 'Ven'); return false;">
							<span style="color:#000" id="mes-Ven">Mês</span>
						</a> /
						<a href="#" onclick="datas(<?= $js($dataAno) ?>, 'ano-Ven', 'Ven'); return false;">
							<span style="color:#000" id="ano-Ven">Ano</span>
						</a>
					)</small>
				</h4>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<form method="post" action="<?= $e($url('sistema/painel/rel/vendas')) ?>" target="_blank">
				<div class="modal-body">

					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label>Data Inicial</label>
								<input type="date" class="form-control" name="dataInicial" id="dataInicialRel-Ven" value="<?= $e($dataAtual) ?>" required>
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">
								<label>Data Final</label>
								<input type="date" class="form-control" name="dataFinal" id="dataFinalRel-Ven" value="<?= $e($dataAtual) ?>" required>
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label>Status</label>
								<select class="form-control" name="status" style="width:100%;">
									<option value="">Todas</option>
									<option value="Finalizado">Finalizadas</option>
									<option value="Cancelado">Canceladas</option>
								</select>
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">
								<label>Forma PGTO</label>
								<select class="form-control" name="forma_pgto" style="width:100%;">
									<option value="">Todas</option>
									<option value="Dinheiro">Dinheiro</option>
									<option value="Pix">Pix</option>
									<option value="Cartão de Crédito">Cartão de Crédito</option>
									<option value="Cartão de Débito">Cartão de Débito</option>
								</select>
							</div>
						</div>
					</div>

				</div>

				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Gerar Relatório</button>
				</div>
			</form>
		</div>
	</div>
</div>


<!-- Modal Relatório Financeiro (Módulo 18) -->
<div class="modal fade" id="modalRelFin" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title">Relatório Financeiro</h4>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px"><span aria-hidden="true">&times;</span></button>
			</div>
			<form method="post" action="<?= $e($url('sistema/painel/rel/financeiro')) ?>" target="_blank">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label>Data Inicial</label>
								<input type="date" class="form-control" name="dataInicial" value="<?= $e($dataMes) ?>" required>
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">
								<label>Data Final</label>
								<input type="date" class="form-control" name="dataFinal" value="<?= $e($dataAtual) ?>" required>
							</div>
						</div>
					</div>
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label>Tipo</label>
								<select class="form-control" name="filtro_tipo">
									<option value="receber">Entradas / Ganhos</option>
									<option value="pagar">Saídas / Despesas</option>
								</select>
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">
								<label>Tipo de Data</label>
								<select class="form-control" name="filtro_data">
									<option value="data_venc">Vencimento</option>
									<option value="data_lanc">Lançamento</option>
									<option value="data_pgto">Pagamento</option>
								</select>
							</div>
						</div>
					</div>
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label>Lançamento / Referência</label>
								<select class="form-control" name="filtro_lancamento">
									<option value="">Todos</option>
									<option value="Conta">Conta</option>
									<option value="Delivery">Delivery / Retirada</option>
									<option value="Venda">Venda Mesa</option>
									<option value="Balcão">Balcão</option>
									<option value="Comissão">Comissão</option>
									<option value="Compra">Compra</option>
								</select>
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">
								<label>Status Pagamento</label>
								<select class="form-control" name="filtro_pendentes">
									<option value="">Todos</option>
									<option value="Sim">Pagos / Recebidos</option>
									<option value="Não">Pendentes</option>
								</select>
							</div>
						</div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Gerar Relatório</button>
				</div>
			</form>
		</div>
	</div>
</div>

<!-- Modal Relatório Sintético Despesas (Módulo 18) -->
<div class="modal fade" id="modalRelSinDesp" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title">Relatório Sintético de Despesas</h4>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px"><span aria-hidden="true">&times;</span></button>
			</div>
			<form method="post" action="<?= $e($url('sistema/painel/rel/sintetico-despesas')) ?>" target="_blank">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label>Data Inicial</label>
								<input type="date" class="form-control" name="dataInicial" value="<?= $e($dataMes) ?>" required>
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">
								<label>Data Final</label>
								<input type="date" class="form-control" name="dataFinal" value="<?= $e($dataAtual) ?>" required>
							</div>
						</div>
					</div>
					<div class="row">
						<div class="col-md-4">
							<div class="form-group">
								<label>Agrupar Por</label>
								<select class="form-control" name="filtro_lancamento">
									<option value="fornecedor">Fornecedor</option>
									<option value="funcionario">Funcionário</option>
								</select>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label>Data</label>
								<select class="form-control" name="filtro_data">
									<option value="data_venc">Vencimento</option>
									<option value="data_lanc">Lançamento</option>
									<option value="data_pgto">Pagamento</option>
								</select>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label>Status</label>
								<select class="form-control" name="filtro_pendentes">
									<option value="">Todos</option>
									<option value="Sim">Pagas</option>
									<option value="Não">Pendentes</option>
								</select>
							</div>
						</div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Gerar Relatório</button>
				</div>
			</form>
		</div>
	</div>
</div>

<!-- Modal Relatório Sintético Recebimentos (Módulo 18) -->
<div class="modal fade" id="modalRelSinRec" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title">Relatório Sintético de Recebimentos</h4>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -20px"><span aria-hidden="true">&times;</span></button>
			</div>
			<form method="post" action="<?= $e($url('sistema/painel/rel/sintetico-recebimentos')) ?>" target="_blank">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label>Data Inicial</label>
								<input type="date" class="form-control" name="dataInicial" value="<?= $e($dataMes) ?>" required>
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">
								<label>Data Final</label>
								<input type="date" class="form-control" name="dataFinal" value="<?= $e($dataAtual) ?>" required>
							</div>
						</div>
					</div>
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label>Data</label>
								<select class="form-control" name="filtro_data">
									<option value="data_venc">Vencimento</option>
									<option value="data_lanc">Lançamento</option>
									<option value="data_pgto">Pagamento</option>
								</select>
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">
								<label>Status</label>
								<select class="form-control" name="filtro_pendentes">
									<option value="">Todos</option>
									<option value="Sim">Recebidas</option>
									<option value="Não">Pendentes</option>
								</select>
							</div>
						</div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Gerar Relatório</button>
				</div>
			</form>
		</div>
	</div>
</div>


<script type="text/javascript">
	function carregarImgPerfil() {
		var target = document.getElementById('target-usu');
		var file = document.querySelector("#foto_perfil").files[0];

		var reader = new FileReader();

		reader.onloadend = function () {
			target.src = reader.result;
		};

		if (file) {
			reader.readAsDataURL(file);
		} else {
			target.src = "";
		}
	}
</script>

<script type="text/javascript">
	$("#form-perfil").submit(function (event) {
		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: <?= $json($url('sistema/painel/editar-perfil')) ?>,
			type: 'POST',
			data: formData,

			success: function (mensagem) {
				$('#msg-perfil').text('');
				$('#msg-perfil').removeClass();
				if (mensagem.trim() == "Editado com Sucesso") {
					$('#btn-fechar-perfil').click();
					location.reload();
				} else {
					$('#msg-perfil').addClass('text-danger');
					$('#msg-perfil').text(mensagem);
				}
			},

			cache: false,
			contentType: false,
			processData: false,
		});
	});
</script>

<script type="text/javascript">
	$("#form-config").submit(function (event) {
		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: <?= $json($url('sistema/painel/editar-config')) ?>,
			type: 'POST',
			data: formData,

			success: function (mensagem) {
				$('#msg-config').text('');
				$('#msg-config').removeClass();
				if (mensagem.trim() == "Editado com Sucesso") {
					$('#btn-fechar-config').click();
					location.reload();
				} else {
					$('#msg-config').addClass('text-danger');
					$('#msg-config').text(mensagem);
				}
			},

			cache: false,
			contentType: false,
			processData: false,
		});
	});
</script>

<script type="text/javascript">
	function carregarImgLogo() {
		var target = document.getElementById('target-logo');
		var file = document.querySelector("#foto-logo").files[0];
		var reader = new FileReader();

		reader.onloadend = function () {
			target.src = reader.result;
		};

		if (file) {
			reader.readAsDataURL(file);
		} else {
			target.src = "";
		}
	}

	function carregarImgLogoRel() {
		var target = document.getElementById('target-logo-rel');
		var file = document.querySelector("#foto-logo-rel").files[0];
		var reader = new FileReader();

		reader.onloadend = function () {
			target.src = reader.result;
		};

		if (file) {
			reader.readAsDataURL(file);
		} else {
			target.src = "";
		}
	}

	function carregarImgIcone() {
		var target = document.getElementById('target-icone');
		var file = document.querySelector("#foto-icone").files[0];
		var reader = new FileReader();

		reader.onloadend = function () {
			target.src = reader.result;
		};

		if (file) {
			reader.readAsDataURL(file);
		} else {
			target.src = "";
		}
	}

	function datas(data, id, campo) {
		var data_atual = <?= $json($dataAtual) ?>;
		var separarData = data_atual.split("-");
		var mes = separarData[1];
		var ano = separarData[0];

		var separarId = id.split("-");

		if (separarId[0] == 'tudo') {
			data_atual = '2100-12-31';
		}

		if (separarId[0] == 'ano') {
			data_atual = ano + '-12-31';
		}

		if (separarId[0] == 'mes') {
			var ultimoDia = new Date(parseInt(ano, 10), parseInt(mes, 10), 0).getDate();
			data_atual = ano + '-' + mes + '-' + String(ultimoDia).padStart(2, '0');
		}

		$('#dataInicialRel-' + campo).val(data);
		$('#dataFinalRel-' + campo).val(data_atual);

		document.getElementById('hoje-' + campo).style.color = "#000";
		document.getElementById('mes-' + campo).style.color = "#000";
		document.getElementById('tudo-' + campo).style.color = "#000";
		document.getElementById('ano-' + campo).style.color = "#000";
		document.getElementById(id).style.color = "blue";
	}
</script>

</body>
</html>
