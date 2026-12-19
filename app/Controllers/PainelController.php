<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\Painel\BasePainelController;
use App\Core\Session;
use App\Models\Adicional;
use App\Models\Anotacao;
use App\Models\Bairro;
use App\Models\Caixa;
use App\Models\Cargo;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\ConfiguracaoSistema;
use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\FormaPgto;
use App\Models\Fornecedor;
use App\Models\Frequencia;
use App\Models\GrupoAcesso;
use App\Models\Produto;
use App\Models\Tarefa;
use App\Models\Usuario;
use App\Models\UsuarioPermissao;
use App\Models\Venda;

final class PainelController extends BasePainelController
{
    /**
     * Páginas permitidas no painel administrativo.
     *
     * @var list<string>
     */
    private const PAGINAS_PERMITIDAS = [
        'home',
        'pedidos',
        'pedidos_esteira',
        'pedidos_mesa',
        'novo_pedido',
        'caixas',
        'usuarios',
        'funcionarios',
        'clientes',
        'fornecedores',
        'bairros',
        'cargos',
        'dias',
        'grupos',
        'acessos',
        'banner_rotativo',
        'mesas',
        'cupons',
        'adicionais',
        'formas_pgto',
        'frequencias',
        'produtos',
        'categorias',
        'estoque',
        'entradas',
        'saidas',
        'vendas',
        'lista_pedidos_mesas',
        'pagar',
        'receber',
        'compras',
        'comissoes',
        'minhas_comissoes',
        'tarefas',
        'anotacoes',
    ];

    public function index(): void
    {
        $usuario = $this->exigirAutenticacao(false);

        if ($usuario === null) {
            return;
        }

        $visibilidade = (new UsuarioPermissao())->resolverVisibilidadePainel($usuario);
        $classesPerm = $visibilidade['classes'];
        $menusPerm = $visibilidade['menus'];
        $pagInicial = $visibilidade['pag_inicial'];

        $paginaSolicitada = trim($this->request->queryString('pagina', ''));
        if ($paginaSolicitada === '') {
            $pagina = $pagInicial;
        } else {
            $pagina = in_array($paginaSolicitada, self::PAGINAS_PERMITIDAS, true) ? $paginaSolicitada : $pagInicial;
        }

        if (($classesPerm[$pagina] ?? 'ocultar') === 'ocultar') {
            if (($classesPerm[$pagInicial] ?? 'ocultar') === 'ocultar') {
                $this->redirect('sistema');
                return;
            }
            $this->redirect('sistema/painel?pagina=' . rawurlencode($pagInicial));
            return;
        }

        $configSistema = (new ConfiguracaoSistema())->obter();
        $idUsuarioLogado = (int) ($usuario['id'] ?? 0);
        $caixaAbertoRow = (new Caixa())->buscarAbertoPorOperador($idUsuarioLogado);
        $caixaAberto = $caixaAbertoRow !== null;

        // Guard de abertura obrigatória de caixa (Módulo 18)
        $paginasExigemCaixa = ['pagar', 'receber', 'compras', 'pedidos', 'pedidos_esteira', 'pedidos_mesa', 'novo_pedido'];
        if (
            ((string) ($configSistema['abertura_caixa'] ?? 'Não')) === 'Sim'
            && !$visibilidade['eh_admin']
            && !$caixaAberto
            && in_array($pagina, $paginasExigemCaixa, true)
        ) {
            $this->redirect('sistema/painel?pagina=caixas&alerta_caixa=1');
            return;
        }

        $dataAtual = date('Y-m-d');
        $dataOntem = date('Y-m-d', strtotime('-1 day'));
        $dataInicioMes = date('Y-m-01');
        $dataFinalMes = date('Y-m-t');
        $dataAno = date('Y-01-01');

        $vendaModel = new Venda();
        $totalPedidosIniciados = $vendaModel->contarPedidosIniciadosHoje();
        $pedidosIniciados = $vendaModel->listarPedidosIniciadosHoje(6);
        foreach ($pedidosIniciados as &$ped) {
            $ped['valor_formatado'] = $this->formatarMoeda((float) ($ped['valor'] ?? 0));
        }
        unset($ped);

        $ehAdminOuGerente = in_array((string) ($usuario['nivel'] ?? ''), ['Administrador', 'Gerente'], true);

        $dadosPagina = [
            'usuario' => $usuario,
            'pagina' => $pagina,
            'permissoesClasses' => $classesPerm,
            'permissoesMenus' => $menusPerm,
            'ehAdmin' => $visibilidade['eh_admin'],
            'ehAdminOuGerente' => $ehAdminOuGerente,
            'caixaAberto' => $caixaAberto,
            'alertaCaixa' => trim($this->request->queryString('alerta_caixa', '')) === '1',
            'dataAtual' => $dataAtual,
            'dataOntem' => $dataOntem,
            'dataInicioMes' => $dataInicioMes,
            'dataFinalMes' => $dataFinalMes,
            'dataAno' => $dataAno,
            'totalPedidosIniciadosHoje' => $totalPedidosIniciados,
            'pedidosIniciadosHoje' => $pedidosIniciados,
        ];

        if ($pagina === 'home') {
            $pagarModel = new ContaPagar();
            $receberModel = new ContaReceber();

            $totalDebitosDia = $pagarModel->totalPagoNoDia();
            $totalGanhosDia = $receberModel->totalRecebidoNoDia();
            $totalVendasDia = $vendaModel->totalVendasNoDia();
            $saldoTotalDia = $totalVendasDia + $totalGanhosDia - $totalDebitosDia;
            $anoAtual = (int) date('Y');

            $dadosPagina['totalClientes'] = (new Cliente())->contarTodos();
            $dadosPagina['contasPagarHoje'] = $pagarModel->contarVencendoHojePendentes();
            $dadosPagina['contasReceberHoje'] = $receberModel->contarVencendoHojePendentes();
            $dadosPagina['estoqueBaixo'] = (new Produto())->contarEstoqueBaixo();
            $dadosPagina['saldoTotalDiaFormatado'] = $this->formatarMoeda($saldoTotalDia);
            $dadosPagina['classeSaldoDia'] = $saldoTotalDia < 0 ? 'user1' : 'dollar2';
            $dadosPagina['dadosMesesDespesas'] = $pagarModel->totaisPagosMensaisPorAno($anoAtual);
            $dadosPagina['dadosMesesVendas'] = $vendaModel->totaisMensaisPorAno($anoAtual);
            $dadosPagina['resumoTarefas'] = (new Tarefa())->resumoUsuario($idUsuarioLogado);
            $dadosPagina['anotacoesHome'] = (new Anotacao())->listarParaHome($idUsuarioLogado);
        } elseif ($pagina === 'usuarios' || $pagina === 'funcionarios') {
            $dadosPagina['cargos'] = (new Cargo())->listarOrdenadoPorNome();
        } elseif ($pagina === 'clientes') {
            $dadosPagina['bairros'] = (new Bairro())->listarOrdenadoPorNome();
        } elseif ($pagina === 'produtos') {
            $dadosPagina['categorias'] = (new Categoria())->listarOrdenadoPorId();
            $dadosPagina['adicionaisGlobais'] = (new Adicional())->listarGlobaisOrdenadoPorNome();
        } elseif ($pagina === 'pagar') {
            $dadosPagina['fornecedores'] = (new Fornecedor())->listarOrdenadoPorNome();
            $dadosPagina['funcionarios'] = (new Usuario())->listarOrdenadoPorNome();
            $dadosPagina['frequencias'] = (new Frequencia())->listarOrdenadoPorId();
            $dadosPagina['formasPgto'] = (new FormaPgto())->listarOrdenadoPorId();
        } elseif ($pagina === 'receber') {
            $dadosPagina['clientes'] = (new Cliente())->listarOrdenadoPorNome();
            $dadosPagina['frequencias'] = (new Frequencia())->listarOrdenadoPorId();
            $dadosPagina['formasPgto'] = (new FormaPgto())->listarOrdenadoPorId();
        } elseif ($pagina === 'compras') {
            $dadosPagina['produtosComEstoque'] = (new Produto())->listarComEstoqueOrdenadoPorNome();
            $dadosPagina['fornecedores'] = (new Fornecedor())->listarOrdenadoPorNome();
        } elseif ($pagina === 'pedidos' || $pagina === 'pedidos_esteira' || $pagina === 'pedidos_mesa') {
            $dadosPagina['segundosAtualizar'] = max(5, (int) ($configSistema['tempo_atualizar'] ?? 30)) * 1000;
            $dadosPagina['entregadores'] = (new Usuario())->listarEntregadores();
            $dadosPagina['formasPgto'] = (new FormaPgto())->listarOrdenadoPorId();
        } elseif ($pagina === 'acessos') {
            $dadosPagina['gruposAcessos'] = (new GrupoAcesso())->listarOrdenadoPorId();
        } elseif ($pagina === 'banner_rotativo') {
            $dadosPagina['categorias'] = (new Categoria())->listarOrdenadoPorId();
        } elseif ($pagina === 'novo_pedido') {
            $usuarioModel = new Usuario();
            $dadosPagina['categoriasVitrine'] = (new Categoria())->listarVitrine(true);
            $dadosPagina['garcons'] = $usuarioModel->listarGarcons();
            $dadosPagina['gerentes'] = $usuarioModel->listarGerentes();
            $dadosPagina['formasPgto'] = (new FormaPgto())->listarOrdenadoPorId();
            $dadosPagina['idUsuarioLogado'] = $idUsuarioLogado;
        } elseif ($pagina === 'caixas') {
            $usuarioModel = new Usuario();
            $dadosPagina['operadoresCaixa'] = $ehAdminOuGerente
                ? $usuarioModel->listarOperadoresCaixa()
                : [['id' => $idUsuarioLogado, 'nome' => (string) ($usuario['nome'] ?? '')]];
            $dadosPagina['ultimoValorFechamento'] = (new Caixa())->obterUltimoValorFechamento();
            $dadosPagina['idUsuarioLogado'] = $idUsuarioLogado;
        } elseif ($pagina === 'comissoes') {
            $usuarioModel = new Usuario();
            $dadosPagina['funcionariosComissao'] = $ehAdminOuGerente
                ? $usuarioModel->listarOrdenadoPorNome()
                : [['id' => $idUsuarioLogado, 'nome' => (string) ($usuario['nome'] ?? '')]];
            $dadosPagina['idUsuarioLogado'] = $idUsuarioLogado;
        } elseif ($pagina === 'minhas_comissoes') {
            $dadosPagina['idUsuarioLogado'] = $idUsuarioLogado;
        } elseif ($pagina === 'tarefas') {
            $podeLancar = $visibilidade['eh_admin'] || (($classesPerm['lancar_tarefas'] ?? 'ocultar') === '');
            $dadosPagina['podeLancarTarefas'] = $podeLancar;
            $dadosPagina['usuariosTarefa'] = $podeLancar
                ? (new Usuario())->listarOrdenadoPorNome()
                : [['id' => $idUsuarioLogado, 'nome' => (string) ($usuario['nome'] ?? '')]];
            $dadosPagina['idUsuarioLogado'] = $idUsuarioLogado;
        }

        $this->render('sistema/painel/index', $dadosPagina);
    }

    public function editarPerfil(): void
    {
        $usuarioLogado = $this->exigirAutenticacao(true);

        if ($usuarioLogado === null) {
            return;
        }

        $id = (int) $usuarioLogado['id'];
        $nome = trim($this->request->postString('nome'));
        $email = trim($this->request->postString('email'));
        $cpf = trim($this->request->postString('cpf'));
        $senha = $this->request->postString('senha');
        $confSenha = $this->request->postString('conf_senha');
        $telefone = trim($this->request->postString('telefone'));

        if (($senha !== '' || $confSenha !== '') && $senha !== $confSenha) {
            $this->text('As senhas não se coincidem!!');
            return;
        }

        $usuarioModel = new Usuario();

        if ($usuarioModel->emailEmUsoPorOutro($email, $id)) {
            $this->text('Email já Cadastrado, escolha outro!!');
            return;
        }

        if ($usuarioModel->cpfEmUsoPorOutro($cpf, $id)) {
            $this->text('CPF já Cadastrado, escolha outro!!');
            return;
        }

        $fotoAtual = (string) ($usuarioLogado['foto'] ?: 'sem-foto.jpg');
        $upload = $this->processarUploadImagem(
            $this->request->file('foto'),
            $this->pastaImagensPainel('perfil'),
            ['png', 'jpg', 'jpeg', 'gif'],
            $fotoAtual,
            'sem-foto.jpg'
        );

        if ($upload['erro'] !== null) {
            $this->text($upload['erro']);
            return;
        }

        $usuarioModel->atualizarPerfil($id, [
            'nome' => $nome,
            'email' => $email,
            'cpf' => $cpf,
            'nova_senha' => $senha,
            'foto' => $upload['arquivo'],
            'telefone' => $telefone,
        ]);

        Session::set('nome', $nome);

        $this->text('Editado com Sucesso');
    }

    public function editarConfig(): void
    {
        if ($this->exigirPermissao('configuracoes', true) === null) {
            return;
        }

        $configModel = new ConfiguracaoSistema();
        $configAtual = $configModel->obter();
        $pastaImg = $this->pastaImagensRaiz();

        $uploadLogo = $this->processarUploadImagem(
            $this->request->file('foto-logo'),
            $pastaImg,
            ['png'],
            (string) $configAtual['logo_sistema'],
            'logo.png'
        );
        if ($uploadLogo['erro'] !== null) {
            $this->text($uploadLogo['erro']);
            return;
        }

        $uploadIcone = $this->processarUploadImagem(
            $this->request->file('foto-icone'),
            $pastaImg,
            ['png'],
            (string) $configAtual['favicon_sistema'],
            'favicon.png'
        );
        if ($uploadIcone['erro'] !== null) {
            $this->text($uploadIcone['erro']);
            return;
        }

        $uploadLogoRel = $this->processarUploadImagem(
            $this->request->file('foto-logo-rel'),
            $pastaImg,
            ['jpg', 'jpeg'],
            (string) $configAtual['logo_rel'],
            'logo_rel.jpg'
        );
        if ($uploadLogoRel['erro'] !== null) {
            $this->text($uploadLogoRel['erro']);
            return;
        }

        $configModel->atualizar([
            'nome_sistema' => trim($this->request->postString('nome_sistema')),
            'email_sistema' => trim($this->request->postString('email_sistema')),
            'telefone_sistema' => trim($this->request->postString('telefone_sistema')),
            'telefone_fixo' => trim($this->request->postString('telefone_fixo')),
            'endereco_sistema' => trim($this->request->postString('endereco_sistema')),
            'instagram_sistema' => trim($this->request->postString('instagram_sistema')),
            'tipo_rel' => trim($this->request->postString('tipo_rel')),
            'tipo_miniatura' => trim($this->request->postString('tipo_miniatura')),
            'status_whatsapp' => trim($this->request->postString('status_whatsapp')),
            'previsao_entrega' => (int) $this->request->postString('previsao_entrega', '60'),
            'horario_abertura' => trim($this->request->postString('horario_abertura')),
            'horario_fechamento' => trim($this->request->postString('horario_fechamento')),
            'texto_fechamento_horario' => trim($this->request->postString('texto_fechamento_horario')),
            'status_estabelecimento' => trim($this->request->postString('status_estabelecimento')),
            'texto_fechamento' => trim($this->request->postString('texto_fechamento')),
            'logo_sistema' => $uploadLogo['arquivo'],
            'favicon_sistema' => $uploadIcone['arquivo'],
            'logo_rel' => $uploadLogoRel['arquivo'],
            'tempo_atualizar' => (int) $this->request->postString('tempo_atualizar', '30'),
            'tipo_chave' => trim($this->request->postString('tipo_chave')),
            'chave_pix' => trim($this->request->postString('chave_pix')),
            'cnpj' => trim($this->request->postString('cnpj_sistema')),
            'dias_apagar' => (int) $this->request->postString('dias_apagar', '30'),
            'impressao_automatica' => trim($this->request->postString('impressao_automatica', 'Não')),
            'fonte_comprovante' => (int) $this->request->postString('fonte_comprovante', '11'),
            'banner_rotativo' => trim($this->request->postString('banner_rotativo', 'Sim')),
            'token' => trim($this->request->postString('token')),
            'instancia' => trim($this->request->postString('instancia')),
            'pedido_minimo' => trim($this->request->postString('pedido_minimo', '0')),
            'mostrar_aberto' => trim($this->request->postString('mostrar_aberto', 'Sim')),
            'entrega_distancia' => trim($this->request->postString('entrega_distancia', 'Não')),
            'chave_api_maps' => trim($this->request->postString('chave_api_maps')),
            'latitude_rest' => trim($this->request->postString('latitude_rest')),
            'longitude_rest' => trim($this->request->postString('longitude_rest')),
            'distancia_entrega_km' => (int) $this->request->postString('distancia_entrega_km', '0'),
            'valor_km' => (int) $this->request->postString('valor_km', '0'),
            'mais_sabores' => trim($this->request->postString('mais_sabores', 'Média')),
            'seletor_api' => trim($this->request->postString('seletor_api', 'menuia')),
            'abrir_comprovante' => trim($this->request->postString('abrir_comprovante', 'Não')),
            'comissao_garcon' => (int) $this->request->postString('comissao_garcon', '10'),
            'couvert' => trim($this->request->postString('couvert', '0')),
            'abertura_caixa' => trim($this->request->postString('abertura_caixa', 'Não')),
            'multa_atraso' => trim($this->request->postString('multa_atraso', '0')),
            'juros_atraso' => trim($this->request->postString('juros_atraso', '0')),
            'marca_dagua' => trim($this->request->postString('marca_dagua', 'Sim')),
            'assinatura_recibo' => trim($this->request->postString('assinatura_recibo', 'Não')),
            'mostrar_acessos' => trim($this->request->postString('mostrar_acessos', 'Sim')),
            'mensagem_auto' => trim($this->request->postString('mensagem_auto', 'Não')),
            'entrar_automatico' => trim($this->request->postString('entrar_automatico', 'Não')),
            'mostrar_preloader' => trim($this->request->postString('mostrar_preloader', 'Não')),
            'ocultar_mobile' => trim($this->request->postString('ocultar_mobile', 'Não')),
            'api_merc' => trim($this->request->postString('api_merc', '')),
        ]);

        $this->text('Editado com Sucesso');
    }
}
