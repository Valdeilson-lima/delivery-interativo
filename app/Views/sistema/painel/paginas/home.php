<?php
/** @var Closure(string=): string $url */
/** @var Closure(string): string $asset */
/** @var Closure(string): string $e */
/** @var Closure(mixed): string $json */

$totalClientes = (int) ($totalClientes ?? 0);
$contasPagarHoje = (int) ($contasPagarHoje ?? 0);
$contasReceberHoje = (int) ($contasReceberHoje ?? 0);
$estoqueBaixo = (int) ($estoqueBaixo ?? 0);
$saldoTotalDiaFormatado = (string) ($saldoTotalDiaFormatado ?? '0,00');
$classeSaldoDia = (string) ($classeSaldoDia ?? 'dollar2');
$mesesDespesas = $dadosMesesDespesas ?? [];
$mesesVendas = $dadosMesesVendas ?? [];
$dadosMesesDespesas = is_array($mesesDespesas) ? $mesesDespesas : array_fill(0, 12, 0.0);
$dadosMesesVendas = is_array($mesesVendas) ? $mesesVendas : array_fill(0, 12, 0.0);
$dadosMesesDespesas = array_map(static fn(mixed $valor): float => (float) $valor, array_pad(array_slice($dadosMesesDespesas, 0, 12), 12, 0.0));
$dadosMesesVendas = array_map(static fn(mixed $valor): float => (float) $valor, array_pad(array_slice($dadosMesesVendas, 0, 12), 12, 0.0));
?>

<div class="main-page">

	<?php if (($configSistema['ativo'] ?? 'Sim') === ''): ?>
	<div style="background: #ffc341; color:#3e3e3e; padding:10px; font-size:14px; margin-bottom:10px">
		<div><i class="fa fa-info-circle"></i> <b>Aviso: </b> Prezado Cliente, não identificamos o pagamento de sua última mensalidade, entre em contato conosco o mais rápido possivel para regularizar o pagamento, caso contrário seu acesso ao sistema será desativado.</div>
	</div>
	<?php endif; ?>

	<div class="col_3">

		<a href="<?= $e($url('sistema/painel?pagina=clientes')) ?>">
			<div class="col-md-3 widget widget1">
				<div class="r3_counter_box">
					<i class="pull-left fa fa-users icon-rounded"></i>
					<div class="stats">
						<h5><strong><big><big><?= $totalClientes ?></big></big></strong></h5>
					</div>
					<hr style="margin-top:10px">
					<div align="center"><span>Total de Clientes</span></div>
				</div>
			</div>
		</a>

		<a href="<?= $e($url('sistema/painel?pagina=pagar')) ?>">
			<div class="col-md-3 widget widget1">
				<div class="r3_counter_box">
					<i class="pull-left fa fa-money user1 icon-rounded"></i>
					<div class="stats">
						<h5><strong><big><big><?= $contasPagarHoje ?></big></big></strong></h5>
					</div>
					<hr style="margin-top:10px">
					<div align="center"><span>Contas à Pagar Hoje</span></div>
				</div>
			</div>
		</a>

		<a href="<?= $e($url('sistema/painel?pagina=receber')) ?>">
			<div class="col-md-3 widget widget1">
				<div class="r3_counter_box">
					<i class="pull-left fa fa-money dollar2 icon-rounded"></i>
					<div class="stats">
						<h5><strong><big><big><?= $contasReceberHoje ?></big></big></strong></h5>
					</div>
					<hr style="margin-top:10px">
					<div align="center"><span>Contas à Receber Hoje</span></div>
				</div>
			</div>
		</a>

		<a href="<?= $e($url('sistema/painel?pagina=estoque')) ?>">
			<div class="col-md-3 widget widget1">
				<div class="r3_counter_box">
					<i class="pull-left fa fa-pie-chart dollar1 icon-rounded"></i>
					<div class="stats">
						<h5><strong><big><big><?= $estoqueBaixo ?></big></big></strong></h5>
					</div>
					<hr style="margin-top:10px">
					<div align="center"><span>Produtos Estoque Baixo</span></div>
				</div>
			</div>
		</a>

		<div class="col-md-3 widget">
			<div class="r3_counter_box">
				<i class="pull-left fa fa-usd <?= $e($classeSaldoDia) ?> icon-rounded"></i>
				<div class="stats">
					<h5><strong><big><?= $e($saldoTotalDiaFormatado) ?></big></strong></h5>
				</div>
				<hr style="margin-top:10px">
				<div align="center"><span>R$ Saldo do Dia</span></div>
			</div>
		</div>
		<div class="clearfix"> </div>
	</div>

	<div class="row-one widgettable">
		<div class="col-md-12 content-top-2 card">
			<div class="agileinfo-cdr">
				<div class="card-header">
					<h3>Vendas e Gastos</h3>
				</div>

				<div id="Linegraph" style="width: 98%; height: 350px"></div>
			</div>
		</div>
		<div class="clearfix"> </div>
	</div>

	<?php
	$resumoTar = is_array($resumoTarefas ?? null) ? $resumoTarefas : ['atrasadas' => 0, 'pendentes' => 0, 'hoje' => 0];
	$anotacoesLista = is_array($anotacoesHome ?? null) ? $anotacoesHome : [];
	?>
	<div class="row" style="margin-top: 20px;">
		<div class="col-md-5">
			<div class="bs-example widget-shadow" style="padding:15px;">
				<h4 style="margin-top:0;"><i class="fa fa-calendar text-primary"></i> Minhas Tarefas</h4>
				<hr style="margin:8px 0;">
				<p style="margin-bottom:6px;">
					<span class="label label-danger">Atrasadas: <?= (int) ($resumoTar['atrasadas'] ?? 0) ?></span>
					<span class="label label-warning" style="margin-left:6px;">Pendentes: <?= (int) ($resumoTar['pendentes'] ?? 0) ?></span>
					<span class="label label-info" style="margin-left:6px;">Hoje: <?= (int) ($resumoTar['hoje'] ?? 0) ?></span>
				</p>
				<a href="<?= $e($url('sistema/painel?pagina=tarefas')) ?>" class="btn btn-xs btn-primary" style="margin-top:6px;">Abrir Agenda de Tarefas</a>
			</div>
		</div>
		<div class="col-md-7">
			<div class="bs-example widget-shadow" style="padding:15px;">
				<h4 style="margin-top:0;"><i class="fa fa-sticky-note text-warning"></i> Anotações Fixadas</h4>
				<hr style="margin:8px 0;">
				<?php if (!empty($anotacoesLista)): ?>
					<?php foreach ($anotacoesLista as $anot): ?>
						<div style="border-bottom:1px solid #eee; padding:6px 0;">
							<b><?= $e((string) ($anot['titulo'] ?? '')) ?></b>
							<small class="text-muted"> — <?= $e((string) ($anot['nome_usuario'] ?? '')) ?></small>
							<div style="font-size:12px; color:#555; margin-top:2px;"><?= nl2br($e(mb_strimwidth(strip_tags((string) ($anot['msg'] ?? '')), 0, 220, '...'))) ?></div>
						</div>
					<?php endforeach; ?>
				<?php else: ?>
					<small class="text-muted">Nenhuma anotação fixada na home.</small>
				<?php endif; ?>
			</div>
		</div>
	</div>

</div>

<!-- for index page weekly sales java script -->
<script src="<?= $e($asset('painel/js/SimpleChart.js')) ?>"></script>
<script>
	var saldo_mes = <?= $json($dadosMesesDespesas) ?>;
	var saldo_mes_venda = <?= $json($dadosMesesVendas) ?>;

	var graphdata1 = {
		linecolor: "#e32424",
		title: "Despesas",
		values: [
			{ X: "Janeiro", Y: parseFloat(saldo_mes[0] || 0) },
			{ X: "Fevereiro", Y: parseFloat(saldo_mes[1] || 0) },
			{ X: "Março", Y: parseFloat(saldo_mes[2] || 0) },
			{ X: "Abril", Y: parseFloat(saldo_mes[3] || 0) },
			{ X: "Maio", Y: parseFloat(saldo_mes[4] || 0) },
			{ X: "Junho", Y: parseFloat(saldo_mes[5] || 0) },
			{ X: "Julho", Y: parseFloat(saldo_mes[6] || 0) },
			{ X: "Agosto", Y: parseFloat(saldo_mes[7] || 0) },
			{ X: "Setembro", Y: parseFloat(saldo_mes[8] || 0) },
			{ X: "Outubro", Y: parseFloat(saldo_mes[9] || 0) },
			{ X: "Novembro", Y: parseFloat(saldo_mes[10] || 0) },
			{ X: "Dezembro", Y: parseFloat(saldo_mes[11] || 0) }
		]
	};

	var graphdata2 = {
		linecolor: "#109447",
		title: "Vendas",
		values: [
			{ X: "Janeiro", Y: parseFloat(saldo_mes_venda[0] || 0) },
			{ X: "Fevereiro", Y: parseFloat(saldo_mes_venda[1] || 0) },
			{ X: "Março", Y: parseFloat(saldo_mes_venda[2] || 0) },
			{ X: "Abril", Y: parseFloat(saldo_mes_venda[3] || 0) },
			{ X: "Maio", Y: parseFloat(saldo_mes_venda[4] || 0) },
			{ X: "Junho", Y: parseFloat(saldo_mes_venda[5] || 0) },
			{ X: "Julho", Y: parseFloat(saldo_mes_venda[6] || 0) },
			{ X: "Agosto", Y: parseFloat(saldo_mes_venda[7] || 0) },
			{ X: "Setembro", Y: parseFloat(saldo_mes_venda[8] || 0) },
			{ X: "Outubro", Y: parseFloat(saldo_mes_venda[9] || 0) },
			{ X: "Novembro", Y: parseFloat(saldo_mes_venda[10] || 0) },
			{ X: "Dezembro", Y: parseFloat(saldo_mes_venda[11] || 0) }
		]
	};

	$(function () {
		$("#Linegraph").SimpleChart({
			ChartType: "Line",
			toolwidth: "50",
			toolheight: "25",
			axiscolor: "#E6E6E6",
			textcolor: "#6E6E6E",
			showlegends: true,
			data: [graphdata2, graphdata1],
			legendsize: "30",
			legendposition: 'bottom',
			xaxislabel: 'Meses',
			title: '',
			yaxislabel: 'Totais R$'
		});
	});
</script>
<!-- //for index page weekly sales java script -->
