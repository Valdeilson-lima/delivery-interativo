<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\CarrinhoController;
use App\Controllers\HomeController;
use App\Controllers\Painel\AcessoController;
use App\Controllers\Painel\AdicionalController;
use App\Controllers\Painel\AnotacaoController;
use App\Controllers\Painel\BairroController;
use App\Controllers\Painel\BannerRotativoController;
use App\Controllers\Painel\CaixaController;
use App\Controllers\Painel\CargoController;
use App\Controllers\Painel\CategoriaController;
use App\Controllers\Painel\ClienteController;
use App\Controllers\Painel\ComissaoController;
use App\Controllers\Painel\CompraController;
use App\Controllers\Painel\CupomController;
use App\Controllers\Painel\DiaController;
use App\Controllers\Painel\EstoqueController;
use App\Controllers\Painel\FormaPgtoController;
use App\Controllers\Painel\FornecedorController;
use App\Controllers\Painel\FrequenciaController;
use App\Controllers\Painel\GrupoController;
use App\Controllers\Painel\ListaPedidosMesaController;
use App\Controllers\Painel\MesaController;
use App\Controllers\Painel\NovoPedidoController;
use App\Controllers\Painel\PagarController;
use App\Controllers\Painel\PedidoController;
use App\Controllers\Painel\ProdutoController as PainelProdutoController;
use App\Controllers\Painel\ReceberController;
use App\Controllers\Painel\RelatorioController;
use App\Controllers\Painel\TarefaController;
use App\Controllers\Painel\UsuarioController;
use App\Controllers\Painel\VendaController;
use App\Controllers\PainelController;
use App\Controllers\ProdutoController;
use App\Core\Router;

return static function (Router $router): void {
    // Rotas principais da loja (MVC + URLs amigáveis do Módulo 5)
    $router->match(['GET', 'POST'], '/', [HomeController::class, 'index']);
    $router->match(['GET', 'POST'], '/index', [HomeController::class, 'index']);
    $router->get('/categoria-sabores-{url}', [ProdutoController::class, 'pizza']);
    $router->get('/categoria-{url}', [ProdutoController::class, 'itens']);
    $router->get('/2sabores-{url}', [ProdutoController::class, 'itensDoisSabores']);
    $router->get('/produto-{url}', [ProdutoController::class, 'variacoes']);
    $router->get('/adicionais-{url}', [ProdutoController::class, 'adicionais']);
    $router->get('/observacoes-{url}', [ProdutoController::class, 'observacoes']);
    $router->get('/itens', [ProdutoController::class, 'itens']);
    $router->get('/variacoes', [ProdutoController::class, 'variacoes']);
    $router->get('/adicionais', [ProdutoController::class, 'adicionais']);
    $router->get('/observacoes', [ProdutoController::class, 'observacoes']);
    $router->match(['GET', 'POST'], '/carrinho', [CarrinhoController::class, 'index']);
    $router->get('/finalizar', [CarrinhoController::class, 'finalizar']);
    $router->get('/pedido/{id}', [CarrinhoController::class, 'acompanharPedido']);
    $router->get('/pedido', [CarrinhoController::class, 'acompanharPedido']);

    // Endpoints AJAX da loja (MVC + aliases de compatibilidade /js/ajax/*.php)
    $router->post('/loja/adicionais/listar', [ProdutoController::class, 'listarAdicionaisAjax']);
    $router->post('/js/ajax/listar-adicionais.php', [ProdutoController::class, 'listarAdicionaisAjax']);
    $router->post('/loja/adicionais/alternar', [ProdutoController::class, 'alternarAdicionalAjax']);
    $router->post('/js/ajax/adicionais.php', [ProdutoController::class, 'alternarAdicionalAjax']);

    $router->post('/loja/ingredientes/listar', [ProdutoController::class, 'listarIngredientesAjax']);
    $router->post('/js/ajax/listar-ing.php', [ProdutoController::class, 'listarIngredientesAjax']);
    $router->post('/loja/ingredientes/alternar', [ProdutoController::class, 'alternarIngredienteAjax']);
    $router->post('/js/ajax/adicionar-ing.php', [ProdutoController::class, 'alternarIngredienteAjax']);

    $router->post('/loja/guarnicoes/listar', [ProdutoController::class, 'listarGuarnicoesAjax']);
    $router->post('/js/ajax/listar-guarnicoes.php', [ProdutoController::class, 'listarGuarnicoesAjax']);
    $router->post('/loja/guarnicoes/alternar', [ProdutoController::class, 'alternarGuarnicaoAjax']);
    $router->post('/js/ajax/adicionar-guar.php', [ProdutoController::class, 'alternarGuarnicaoAjax']);

    $router->post('/loja/cupom/aplicar', [CarrinhoController::class, 'aplicarCupomAjax']);
    $router->post('/js/ajax/cupom.php', [CarrinhoController::class, 'aplicarCupomAjax']);

    $router->post('/loja/pix/gerar', [CarrinhoController::class, 'gerarPixAjax']);
    $router->post('/js/ajax/pix.php', [CarrinhoController::class, 'gerarPixAjax']);

    $router->post('/loja/clientes/buscar-nome', [CarrinhoController::class, 'buscarNomeClienteAjax']);
    $router->post('/js/ajax/listar-nome.php', [CarrinhoController::class, 'buscarNomeClienteAjax']);

    $router->post('/loja/carrinho/adicionar', [CarrinhoController::class, 'adicionarAjax']);
    $router->post('/js/ajax/add-carrinho.php', [CarrinhoController::class, 'adicionarAjax']);
    $router->post('/loja/carrinho/adicionar-pizza', [CarrinhoController::class, 'adicionarPizzaAjax']);
    $router->post('/js/ajax/add-carrinho-pizza.php', [CarrinhoController::class, 'adicionarPizzaAjax']);
    $router->post('/loja/variacoes-cat/buscar', [ProdutoController::class, 'buscarVariacoesCategoriaAjax']);
    $router->post('/js/ajax/buscar_variacoes.php', [ProdutoController::class, 'buscarVariacoesCategoriaAjax']);

    $router->post('/loja/grades/adicionar-item', [ProdutoController::class, 'adicionarItemGradeAjax']);
    $router->post('/js/ajax/adicionar_item.php', [ProdutoController::class, 'adicionarItemGradeAjax']);
    $router->post('/loja/grades/listar-itens', [ProdutoController::class, 'listarItensGradeAjax']);
    $router->post('/js/ajax/listar_itens_grade.php', [ProdutoController::class, 'listarItensGradeAjax']);
    $router->post('/loja/carrinho/listar', [CarrinhoController::class, 'listarAjax']);
    $router->post('/js/ajax/listar-itens-carrinho.php', [CarrinhoController::class, 'listarAjax']);
    $router->post('/loja/carrinho/quantidade', [CarrinhoController::class, 'mudarQuantidadeAjax']);
    $router->post('/js/ajax/mudar-quant-carrinho.php', [CarrinhoController::class, 'mudarQuantidadeAjax']);
    $router->post('/loja/carrinho/excluir', [CarrinhoController::class, 'excluirAjax']);
    $router->post('/js/ajax/excluir-carrinho.php', [CarrinhoController::class, 'excluirAjax']);
    $router->post('/loja/carrinho/listar-icone', [CarrinhoController::class, 'listarIconeAjax']);
    $router->post('/js/ajax/listar-itens-carrinho-icone.php', [CarrinhoController::class, 'listarIconeAjax']);
    $router->post('/loja/carrinho/observacao', [CarrinhoController::class, 'editarObsAjax']);
    $router->post('/js/ajax/editar-obs-carrinho.php', [CarrinhoController::class, 'editarObsAjax']);
    $router->post('/loja/carrinho/adicionais', [CarrinhoController::class, 'listarAdicionaisCarrinhoAjax']);
    $router->post('/js/ajax/listar-adc-carrinho.php', [CarrinhoController::class, 'listarAdicionaisCarrinhoAjax']);
    $router->post('/loja/carrinho/grades', [CarrinhoController::class, 'listarGradesCarrinhoAjax']);
    $router->post('/js/ajax/listar-grades-carrinho.php', [CarrinhoController::class, 'listarGradesCarrinhoAjax']);
    $router->post('/loja/carrinho/adicionais/excluir', [CarrinhoController::class, 'excluirAdicionalAjax']);
    $router->post('/js/ajax/excluir-adicionais.php', [CarrinhoController::class, 'excluirAdicionalAjax']);

    $router->post('/loja/frete/calcular', [CarrinhoController::class, 'calcularFreteAjax']);
    $router->post('/js/ajax/calcular-frete.php', [CarrinhoController::class, 'calcularFreteAjax']);
    $router->post('/loja/pedido/inserir', [CarrinhoController::class, 'inserirPedidoAjax']);
    $router->post('/js/ajax/inserir-pedido.php', [CarrinhoController::class, 'inserirPedidoAjax']);
    $router->post('/loja/pedido/status', [CarrinhoController::class, 'listarStatusPedidoAjax']);
    $router->post('/js/ajax/listar_status.php', [CarrinhoController::class, 'listarStatusPedidoAjax']);

    // Compatibilidade com URLs legadas da loja (.php)
    $router->match(['GET', 'POST'], '/index.php', [HomeController::class, 'index']);
    $router->get('/itens.php', [ProdutoController::class, 'itens']);
    $router->get('/pizza.php', [ProdutoController::class, 'pizza']);
    $router->get('/itens2.php', [ProdutoController::class, 'itensDoisSabores']);
    $router->get('/variacoes.php', [ProdutoController::class, 'variacoes']);
    $router->get('/adicionais.php', [ProdutoController::class, 'adicionais']);
    $router->get('/observacoes.php', [ProdutoController::class, 'observacoes']);
    $router->match(['GET', 'POST'], '/carrinho.php', [CarrinhoController::class, 'index']);
    $router->get('/finalizar.php', [CarrinhoController::class, 'finalizar']);
    $router->get('/pedido.php', [CarrinhoController::class, 'acompanharPedido']);

    // Autenticação e recuperação segura de senha
    $router->get('/sistema', [AuthController::class, 'loginForm']);
    $router->get('/sistema/index.php', [AuthController::class, 'loginForm']);
    $router->post('/sistema/autenticar', [AuthController::class, 'autenticar']);
    $router->post('/sistema/autenticar.php', [AuthController::class, 'autenticar']);
    $router->post('/sistema/recuperar-senha', [AuthController::class, 'recuperarSenha']);
    $router->post('/sistema/recuperar-senha.php', [AuthController::class, 'recuperarSenha']);
    $router->get('/sistema/redefinir-senha', [AuthController::class, 'redefinirSenhaForm']);
    $router->post('/sistema/redefinir-senha', [AuthController::class, 'redefinirSenha']);
    $router->get('/sistema/logout', [AuthController::class, 'logout']);
    $router->get('/sistema/painel/logout', [AuthController::class, 'logout']);
    $router->get('/sistema/painel/logout.php', [AuthController::class, 'logout']);

    // Painel Administrativo (layout principal, perfil e configurações)
    $router->get('/sistema/painel', [PainelController::class, 'index']);
    $router->get('/sistema/painel/index.php', [PainelController::class, 'index']);
    $router->post('/sistema/painel/editar-perfil', [PainelController::class, 'editarPerfil']);
    $router->post('/sistema/painel/editar-perfil.php', [PainelController::class, 'editarPerfil']);
    $router->post('/sistema/painel/editar-config', [PainelController::class, 'editarConfig']);
    $router->post('/sistema/painel/editar-config.php', [PainelController::class, 'editarConfig']);

    // CRUD Usuários
    $router->post('/sistema/painel/usuarios/listar', [UsuarioController::class, 'listarUsuarios']);
    $router->post('/sistema/painel/usuarios/salvar', [UsuarioController::class, 'salvar']);
    $router->post('/sistema/painel/usuarios/excluir', [UsuarioController::class, 'excluir']);
    $router->post('/sistema/painel/usuarios/mudar-status', [UsuarioController::class, 'mudarStatus']);
    $router->post('/sistema/painel/usuarios/listar-permissoes', [UsuarioController::class, 'listarPermissoes']);
    $router->post('/sistema/painel/usuarios/add-permissao', [UsuarioController::class, 'alternarPermissao']);
    $router->post('/sistema/painel/usuarios/add-permissoes', [UsuarioController::class, 'concederTodasPermissoes']);
    $router->post('/sistema/painel/usuarios/limpar-permissoes', [UsuarioController::class, 'limparPermissoes']);

    // CRUD Funcionários
    $router->post('/sistema/painel/funcionarios/listar', [UsuarioController::class, 'listarFuncionarios']);
    $router->post('/sistema/painel/funcionarios/salvar', [UsuarioController::class, 'salvar']);
    $router->post('/sistema/painel/funcionarios/excluir', [UsuarioController::class, 'excluir']);
    $router->post('/sistema/painel/funcionarios/mudar-status', [UsuarioController::class, 'mudarStatus']);
    $router->post('/sistema/painel/funcionarios/listar-entregas', [UsuarioController::class, 'listarEntregas']);
    $router->post('/sistema/painel/funcionarios/pagar', [UsuarioController::class, 'pagarEntregador']);
    $router->post('/sistema/painel/funcionarios/listar-comissoes', [UsuarioController::class, 'listarComissoes']);
    $router->post('/sistema/painel/funcionarios/listar_comissoes.php', [UsuarioController::class, 'listarComissoes']);
    $router->post('/sistema/painel/funcionarios/pagar-comissoes', [UsuarioController::class, 'pagarComissoes']);
    $router->post('/sistema/painel/funcionarios/pagar_comissoes.php', [UsuarioController::class, 'pagarComissoes']);

    // CRUD Clientes
    $router->post('/sistema/painel/clientes/listar', [ClienteController::class, 'listar']);
    $router->post('/sistema/painel/clientes/salvar', [ClienteController::class, 'salvar']);
    $router->post('/sistema/painel/clientes/excluir', [ClienteController::class, 'excluir']);

    // CRUD Fornecedores
    $router->post('/sistema/painel/fornecedores/listar', [FornecedorController::class, 'listar']);
    $router->post('/sistema/painel/fornecedores/salvar', [FornecedorController::class, 'salvar']);
    $router->post('/sistema/painel/fornecedores/excluir', [FornecedorController::class, 'excluir']);

    // CRUD Bairros / Localidades
    $router->post('/sistema/painel/bairros/listar', [BairroController::class, 'listar']);
    $router->post('/sistema/painel/bairros/salvar', [BairroController::class, 'salvar']);
    $router->post('/sistema/painel/bairros/excluir', [BairroController::class, 'excluir']);

    // CRUD Cargos
    $router->post('/sistema/painel/cargos/listar', [CargoController::class, 'listar']);
    $router->post('/sistema/painel/cargos/salvar', [CargoController::class, 'salvar']);
    $router->post('/sistema/painel/cargos/excluir', [CargoController::class, 'excluir']);

    // CRUD Dias Fechados (Módulo 6)
    $router->post('/sistema/painel/dias/listar', [DiaController::class, 'listar']);
    $router->post('/sistema/painel/dias/salvar', [DiaController::class, 'salvar']);
    $router->post('/sistema/painel/dias/excluir', [DiaController::class, 'excluir']);

    // CRUD Grupos de Acesso e Acessos (Módulo 7)
    $router->post('/sistema/painel/grupos/listar', [GrupoController::class, 'listar']);
    $router->post('/sistema/painel/grupos/salvar', [GrupoController::class, 'salvar']);
    $router->post('/sistema/painel/grupos/excluir', [GrupoController::class, 'excluir']);

    $router->post('/sistema/painel/acessos/listar', [AcessoController::class, 'listar']);
    $router->post('/sistema/painel/acessos/salvar', [AcessoController::class, 'salvar']);
    $router->post('/sistema/painel/acessos/excluir', [AcessoController::class, 'excluir']);

    // CRUD Banner Rotativo e Mesas (Módulo 8)
    $router->post('/sistema/painel/banner_rotativo/listar', [BannerRotativoController::class, 'listar']);
    $router->post('/sistema/painel/banner_rotativo/salvar', [BannerRotativoController::class, 'salvar']);
    $router->post('/sistema/painel/banner_rotativo/excluir', [BannerRotativoController::class, 'excluir']);

    $router->post('/sistema/painel/mesas/listar', [MesaController::class, 'listar']);
    $router->post('/sistema/painel/mesas/salvar', [MesaController::class, 'salvar']);
    $router->post('/sistema/painel/mesas/excluir', [MesaController::class, 'excluir']);
    $router->post('/sistema/painel/mesas/mudar-status', [MesaController::class, 'mudarStatus']);

    // CRUD Formas de Pagamento (Módulo 16)
    $router->post('/sistema/painel/formas_pgto/listar', [FormaPgtoController::class, 'listar']);
    $router->post('/sistema/painel/formas_pgto/salvar', [FormaPgtoController::class, 'salvar']);
    $router->post('/sistema/painel/formas_pgto/excluir', [FormaPgtoController::class, 'excluir']);

    // Gestão de Mesas / Comandas (Módulo 16 e Módulo 17 - novo_pedido)
    $router->post('/sistema/painel/novo_pedido/listar', [NovoPedidoController::class, 'listar']);
    $router->post('/sistema/painel/novo_pedido/salvar', [NovoPedidoController::class, 'salvar']);
    $router->post('/sistema/painel/novo_pedido/listar-carrinho', [NovoPedidoController::class, 'listarCarrinho']);
    $router->post('/sistema/painel/novo_pedido/listar_carrinho.php', [NovoPedidoController::class, 'listarCarrinho']);
    $router->post('/sistema/painel/novo_pedido/excluir-carrinho', [NovoPedidoController::class, 'excluirCarrinho']);
    $router->post('/sistema/painel/novo_pedido/excluir_carrinho.php', [NovoPedidoController::class, 'excluirCarrinho']);
    $router->post('/sistema/painel/novo_pedido/fechamento', [NovoPedidoController::class, 'fechamento']);
    $router->post('/sistema/painel/novo_pedido/fechamento.php', [NovoPedidoController::class, 'fechamento']);
    $router->post('/sistema/painel/novo_pedido/listar-valores', [NovoPedidoController::class, 'listarValores']);
    $router->post('/sistema/painel/novo_pedido/listar_valores.php', [NovoPedidoController::class, 'listarValores']);
    $router->post('/sistema/painel/novo_pedido/salvar-valor', [NovoPedidoController::class, 'salvarValor']);
    $router->post('/sistema/painel/novo_pedido/salvar_valor.php', [NovoPedidoController::class, 'salvarValor']);
    $router->post('/sistema/painel/novo_pedido/excluir-valor', [NovoPedidoController::class, 'excluirValor']);
    $router->post('/sistema/painel/novo_pedido/excluir_valor.php', [NovoPedidoController::class, 'excluirValor']);

    // Lista / Histórico de Pedidos de Mesas (Módulo 17)
    $router->post('/sistema/painel/lista_pedidos_mesas/listar', [ListaPedidosMesaController::class, 'listar']);

    // CRUD Cupons (Módulo 10)
    $router->post('/sistema/painel/cupons/listar', [CupomController::class, 'listar']);
    $router->post('/sistema/painel/cupons/salvar', [CupomController::class, 'salvar']);
    $router->post('/sistema/painel/cupons/excluir', [CupomController::class, 'excluir']);

    // CRUD Adicionais Globais (Módulo 15)
    $router->post('/sistema/painel/adicionais/listar', [AdicionalController::class, 'listar']);
    $router->post('/sistema/painel/adicionais/salvar', [AdicionalController::class, 'salvar']);
    $router->post('/sistema/painel/adicionais/excluir', [AdicionalController::class, 'excluir']);
    $router->post('/sistema/painel/adicionais/mudar-status', [AdicionalController::class, 'mudarStatus']);

    // CRUD Categorias
    $router->post('/sistema/painel/categorias/listar', [CategoriaController::class, 'listar']);
    $router->post('/sistema/painel/categorias/salvar', [CategoriaController::class, 'salvar']);
    $router->post('/sistema/painel/categorias/excluir', [CategoriaController::class, 'excluir']);
    $router->post('/sistema/painel/categorias/mudar-status', [CategoriaController::class, 'mudarStatus']);
    $router->post('/sistema/painel/categorias/listar-variacoes', [CategoriaController::class, 'listarVariacoes']);
    $router->post('/sistema/painel/categorias/inserir-variacoes', [CategoriaController::class, 'inserirVariacoes']);
    $router->post('/sistema/painel/categorias/excluir-variacoes', [CategoriaController::class, 'excluirVariacoes']);
    $router->post('/sistema/painel/categorias/listar-adicionais', [CategoriaController::class, 'listarAdicionais']);
    $router->post('/sistema/painel/categorias/inserir-adicionais', [CategoriaController::class, 'inserirAdicionais']);
    $router->post('/sistema/painel/categorias/excluir-adicionais', [CategoriaController::class, 'excluirAdicionais']);
    $router->post('/sistema/painel/categorias/mudar-status-adc', [CategoriaController::class, 'mudarStatusAdicionais']);
    $router->post('/sistema/painel/categorias/listar-bordas', [CategoriaController::class, 'listarBordas']);
    $router->post('/sistema/painel/categorias/inserir-bordas', [CategoriaController::class, 'inserirBordas']);
    $router->post('/sistema/painel/categorias/excluir-bordas', [CategoriaController::class, 'excluirBordas']);
    $router->post('/sistema/painel/categorias/mudar-status-bordas', [CategoriaController::class, 'mudarStatusBordas']);

    // CRUD Produtos, Estoque (Entrada/Saída), Variações, Ingredientes e Adicionais
    $router->post('/sistema/painel/produtos/listar', [PainelProdutoController::class, 'listar']);
    $router->post('/sistema/painel/produtos/salvar', [PainelProdutoController::class, 'salvar']);
    $router->post('/sistema/painel/produtos/excluir', [PainelProdutoController::class, 'excluir']);
    $router->post('/sistema/painel/produtos/mudar-status', [PainelProdutoController::class, 'mudarStatus']);
    $router->post('/sistema/painel/produtos/entrada', [PainelProdutoController::class, 'entrada']);
    $router->post('/sistema/painel/produtos/saida', [PainelProdutoController::class, 'saida']);

    $router->post('/sistema/painel/produtos/listar-variacoes', [PainelProdutoController::class, 'listarVariacoes']);
    $router->post('/sistema/painel/produtos/listar-var-cat', [PainelProdutoController::class, 'listarVariacoesCategoria']);
    $router->post('/sistema/painel/produtos/listar_var_cat.php', [PainelProdutoController::class, 'listarVariacoesCategoria']);
    $router->post('/sistema/painel/produtos/inserir-variacoes', [PainelProdutoController::class, 'inserirVariacoes']);
    $router->post('/sistema/painel/produtos/excluir-variacoes', [PainelProdutoController::class, 'excluirVariacoes']);
    $router->post('/sistema/painel/produtos/mudar-status-var', [PainelProdutoController::class, 'mudarStatusVariacoes']);

    $router->post('/sistema/painel/produtos/listar-ingredientes', [PainelProdutoController::class, 'listarIngredientes']);
    $router->post('/sistema/painel/produtos/inserir-ingredientes', [PainelProdutoController::class, 'inserirIngredientes']);
    $router->post('/sistema/painel/produtos/excluir-ingredientes', [PainelProdutoController::class, 'excluirIngredientes']);
    $router->post('/sistema/painel/produtos/mudar-status-ing', [PainelProdutoController::class, 'mudarStatusIngredientes']);

    $router->post('/sistema/painel/produtos/listar-adicionais', [PainelProdutoController::class, 'listarAdicionais']);
    $router->post('/sistema/painel/produtos/inserir-adicionais', [PainelProdutoController::class, 'inserirAdicionais']);
    $router->post('/sistema/painel/produtos/excluir-adicionais', [PainelProdutoController::class, 'excluirAdicionais']);
    $router->post('/sistema/painel/produtos/mudar-status-adc', [PainelProdutoController::class, 'mudarStatusAdicionais']);

    $router->post('/sistema/painel/produtos/listar-guarnicoes', [PainelProdutoController::class, 'listarGuarnicoes']);
    $router->post('/sistema/painel/produtos/inserir-guarnicoes', [PainelProdutoController::class, 'inserirGuarnicoes']);
    $router->post('/sistema/painel/produtos/excluir-guarnicoes', [PainelProdutoController::class, 'excluirGuarnicoes']);
    $router->post('/sistema/painel/produtos/mudar-status-guar', [PainelProdutoController::class, 'mudarStatusGuarnicoes']);

    $router->post('/sistema/painel/produtos/listar-grades', [PainelProdutoController::class, 'listarGrades']);
    $router->post('/sistema/painel/produtos/inserir-grades', [PainelProdutoController::class, 'inserirGrades']);
    $router->post('/sistema/painel/produtos/excluir-grade', [PainelProdutoController::class, 'excluirGrade']);
    $router->post('/sistema/painel/produtos/mudar-status-grade', [PainelProdutoController::class, 'mudarStatusGrade']);

    $router->post('/sistema/painel/produtos/listar-itens', [PainelProdutoController::class, 'listarItensGrade']);
    $router->post('/sistema/painel/produtos/inserir-itens', [PainelProdutoController::class, 'inserirItensGrade']);
    $router->post('/sistema/painel/produtos/excluir-item', [PainelProdutoController::class, 'excluirItemGrade']);
    $router->post('/sistema/painel/produtos/mudar-status-itens', [PainelProdutoController::class, 'mudarStatusItemGrade']);
    $router->post('/sistema/painel/produtos/listar-valor-adicional', [PainelProdutoController::class, 'listarValorAdicional']);
    $router->post('/sistema/painel/produtos/listar_valor_adicional.php', [PainelProdutoController::class, 'listarValorAdicional']);

    // Estoque, Entradas e Saídas
    $router->post('/sistema/painel/estoque/listar', [EstoqueController::class, 'listarEstoque']);
    $router->post('/sistema/painel/entradas/listar', [EstoqueController::class, 'listarEntradas']);
    $router->post('/sistema/painel/saidas/listar', [EstoqueController::class, 'listarSaidas']);

    // Financeiro: Contas a Pagar, Contas a Receber, Compras, Vendas e Pedidos (Módulo 4)
    $router->post('/sistema/painel/pagar/listar', [PagarController::class, 'listar']);
    $router->post('/sistema/painel/pagar/salvar', [PagarController::class, 'salvar']);
    $router->post('/sistema/painel/pagar/excluir', [PagarController::class, 'excluir']);
    $router->post('/sistema/painel/pagar/baixar', [PagarController::class, 'baixar']);

    $router->post('/sistema/painel/receber/listar', [ReceberController::class, 'listar']);
    $router->post('/sistema/painel/receber/salvar', [ReceberController::class, 'salvar']);
    $router->post('/sistema/painel/receber/excluir', [ReceberController::class, 'excluir']);
    $router->post('/sistema/painel/receber/baixar', [ReceberController::class, 'baixar']);

    $router->post('/sistema/painel/compras/listar', [CompraController::class, 'listar']);
    $router->post('/sistema/painel/compras/salvar', [CompraController::class, 'salvar']);
    $router->post('/sistema/painel/compras/excluir', [CompraController::class, 'excluir']);
    $router->post('/sistema/painel/compras/baixar', [CompraController::class, 'baixar']);

    $router->post('/sistema/painel/vendas/listar', [VendaController::class, 'listar']);
    $router->post('/sistema/painel/vendas/baixar', [VendaController::class, 'baixar']);
    $router->post('/sistema/painel/vendas/excluir', [VendaController::class, 'excluir']);

    $router->post('/sistema/painel/pedidos/listar', [PedidoController::class, 'listar']);
    $router->post('/sistema/painel/pedidos/listar-esteira', [PedidoController::class, 'listarEsteira']);
    $router->post('/sistema/painel/pedidos/listar_esteira.php', [PedidoController::class, 'listarEsteira']);
    $router->post('/sistema/painel/pedidos/listar-mesa', [PedidoController::class, 'listarMesa']);
    $router->post('/sistema/painel/pedidos/listar_mesa.php', [PedidoController::class, 'listarMesa']);
    $router->post('/sistema/painel/pedidos/mudar-status-mesa', [PedidoController::class, 'mudarStatusMesa']);
    $router->post('/sistema/painel/pedidos/mudar-status_mesa.php', [PedidoController::class, 'mudarStatusMesa']);
    $router->post('/sistema/painel/pedidos/listar-pedido', [PedidoController::class, 'listarPedido']);
    $router->post('/sistema/painel/pedidos/baixar', [PedidoController::class, 'baixar']);
    $router->post('/sistema/painel/pedidos/desconto', [PedidoController::class, 'desconto']);
    $router->post('/sistema/painel/pedidos/desconto.php', [PedidoController::class, 'desconto']);
    $router->post('/sistema/painel/pedidos/excluir', [PedidoController::class, 'excluir']);
    $router->post('/sistema/painel/pedidos/mudar-status', [PedidoController::class, 'mudarStatus']);
    $router->post('/sistema/painel/pedidos/entregador', [PedidoController::class, 'definirEntregador']);

    // Módulo 18: Caixas, Sangrias, Comissões, Minhas Comissões, Frequências, Tarefas e Anotações
    $router->post('/sistema/painel/caixas/listar', [CaixaController::class, 'listar']);
    $router->post('/sistema/painel/caixas/salvar', [CaixaController::class, 'salvar']);
    $router->post('/sistema/painel/caixas/inserir.php', [CaixaController::class, 'salvar']);
    $router->post('/sistema/painel/caixas/fechar', [CaixaController::class, 'fechar']);
    $router->post('/sistema/painel/caixas/fechar.php', [CaixaController::class, 'fechar']);
    $router->post('/sistema/painel/caixas/sangria', [CaixaController::class, 'sangria']);
    $router->post('/sistema/painel/caixas/sangria.php', [CaixaController::class, 'sangria']);
    $router->post('/sistema/painel/caixas/excluir', [CaixaController::class, 'excluir']);

    $router->post('/sistema/painel/comissoes/listar', [ComissaoController::class, 'listar']);
    $router->post('/sistema/painel/comissoes/baixar', [ComissaoController::class, 'baixar']);
    $router->post('/sistema/painel/comissoes/baixar-todas', [ComissaoController::class, 'baixarTodas']);
    $router->post('/sistema/painel/comissoes/baixar-todas.php', [ComissaoController::class, 'baixarTodas']);
    $router->post('/sistema/painel/comissoes/excluir', [ComissaoController::class, 'excluir']);
    $router->post('/sistema/painel/minhas_comissoes/listar', [ComissaoController::class, 'listarMinhas']);

    $router->post('/sistema/painel/frequencias/listar', [FrequenciaController::class, 'listar']);
    $router->post('/sistema/painel/frequencias/salvar', [FrequenciaController::class, 'salvar']);
    $router->post('/sistema/painel/frequencias/excluir', [FrequenciaController::class, 'excluir']);

    $router->post('/sistema/painel/tarefas/listar', [TarefaController::class, 'listar']);
    $router->post('/sistema/painel/tarefas/listar-datas', [TarefaController::class, 'listarDatas']);
    $router->post('/sistema/painel/tarefas/salvar', [TarefaController::class, 'salvar']);
    $router->post('/sistema/painel/tarefas/concluir', [TarefaController::class, 'concluir']);
    $router->post('/sistema/painel/tarefas/excluir', [TarefaController::class, 'excluir']);

    $router->post('/sistema/painel/anotacoes/listar', [AnotacaoController::class, 'listar']);
    $router->post('/sistema/painel/anotacoes/salvar', [AnotacaoController::class, 'salvar']);
    $router->post('/sistema/painel/anotacoes/excluir', [AnotacaoController::class, 'excluir']);

    // Relatórios (PDF / HTML / Excel)
    $router->match(['GET', 'POST'], '/sistema/painel/rel/produtos', [RelatorioController::class, 'produtos']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/produtos_class.php', [RelatorioController::class, 'produtos']);

    $router->match(['GET', 'POST'], '/sistema/painel/rel/contas', [RelatorioController::class, 'contas']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/rel_contas_class.php', [RelatorioController::class, 'contas']);

    $router->match(['GET', 'POST'], '/sistema/painel/rel/lucro', [RelatorioController::class, 'lucro']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/rel_lucro_class.php', [RelatorioController::class, 'lucro']);

    $router->match(['GET', 'POST'], '/sistema/painel/rel/vendas', [RelatorioController::class, 'vendas']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/rel_vendas_class.php', [RelatorioController::class, 'vendas']);

    $router->match(['GET', 'POST'], '/sistema/painel/rel/comprovante', [RelatorioController::class, 'comprovante']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/comprovante.php', [RelatorioController::class, 'comprovante']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/comprovante2', [RelatorioController::class, 'comprovanteCliente']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/comprovante2.php', [RelatorioController::class, 'comprovanteCliente']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/comprovante2_class.php', [RelatorioController::class, 'comprovanteCliente']);

    $router->match(['GET', 'POST'], '/sistema/painel/rel/comprovante-mesa', [RelatorioController::class, 'comprovanteMesa']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/comprovante_mesa.php', [RelatorioController::class, 'comprovanteMesa']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/comprovante-item-mesa', [RelatorioController::class, 'comprovanteItemMesa']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/comprovante_item_mesa.php', [RelatorioController::class, 'comprovanteItemMesa']);

    $router->match(['GET', 'POST'], '/sistema/painel/rel/recibo-conta', [RelatorioController::class, 'reciboConta']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/recibo_conta_class.php', [RelatorioController::class, 'reciboConta']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/recibo_conta.php', [RelatorioController::class, 'reciboConta']);

    // Novos Relatórios do Módulo 18
    $router->match(['GET', 'POST'], '/sistema/painel/rel/caixas', [RelatorioController::class, 'caixas']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/caixas_class.php', [RelatorioController::class, 'caixas']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/detalhamento-caixa', [RelatorioController::class, 'detalhamentoCaixa']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/detalhamento_caixa_class.php', [RelatorioController::class, 'detalhamentoCaixa']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/comissoes', [RelatorioController::class, 'comissoes']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/comissoes_class.php', [RelatorioController::class, 'comissoes']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/balanco-anual', [RelatorioController::class, 'balancoAnual']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/balanco_anual_class.php', [RelatorioController::class, 'balancoAnual']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/anotacoes', [RelatorioController::class, 'anotacoes']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/anotacoes_class.php', [RelatorioController::class, 'anotacoes']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/financeiro', [RelatorioController::class, 'financeiro']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/financeiro_class.php', [RelatorioController::class, 'financeiro']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/sintetico-despesas', [RelatorioController::class, 'sinteticoDespesas']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/sintetico_class.php', [RelatorioController::class, 'sinteticoDespesas']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/sintetico-recebimentos', [RelatorioController::class, 'sinteticoRecebimentos']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/sintetico_recebimentos_class.php', [RelatorioController::class, 'sinteticoRecebimentos']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/sintetico-inadimplentes', [RelatorioController::class, 'sinteticoInadimplentes']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/sintetico_inadimplentes_class.php', [RelatorioController::class, 'sinteticoInadimplentes']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/excel-clientes', [RelatorioController::class, 'excelClientes']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/excel_clientes.php', [RelatorioController::class, 'excelClientes']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/imp-recibo', [RelatorioController::class, 'impRecibo']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/imp_recibo.php', [RelatorioController::class, 'impRecibo']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/imp-recibo-pagar', [RelatorioController::class, 'impReciboPagar']);
    $router->match(['GET', 'POST'], '/sistema/painel/rel/imp_recibo_pagar.php', [RelatorioController::class, 'impReciboPagar']);
};
