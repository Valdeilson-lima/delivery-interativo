<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Acesso;
use App\Models\ConfiguracaoSistema;
use App\Models\ContaPagar;
use App\Models\GrupoAcesso;
use App\Models\Usuario;
use App\Models\UsuarioPermissao;
use App\Models\Venda;

final class UsuarioController extends BasePainelController
{
    public function listarUsuarios(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $usuarios = (new Usuario())->listarTodos();

        foreach ($usuarios as &$u) {
            $u['data_formatada'] = $this->formatarDataBr((string) ($u['data'] ?? ''));
            $u['senha_mascarada'] = '*********';
        }
        unset($u);

        $this->view->render('sistema/painel/paginas/usuarios/listar', [
            'usuarios' => $usuarios,
            'modoFuncionarios' => false,
        ]);
    }

    public function listarFuncionarios(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $usuarios = (new Usuario())->listarFuncionarios();

        foreach ($usuarios as &$u) {
            $u['data_formatada'] = $this->formatarDataBr((string) ($u['data'] ?? ''));
            $u['senha_mascarada'] = '*********';
        }
        unset($u);

        $this->view->render('sistema/painel/paginas/usuarios/listar', [
            'usuarios' => $usuarios,
            'modoFuncionarios' => true,
        ]);
    }

    public function salvar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $nome = trim($this->request->postString('nome'));
        $email = trim($this->request->postString('email'));
        $telefone = trim($this->request->postString('telefone'));
        $cpf = trim($this->request->postString('cpf'));
        $cargo = trim($this->request->postString('cargo'));
        $tipoChave = trim($this->request->postString('tipo_chave'));
        $chavePix = trim($this->request->postString('chave_pix'));

        $model = new Usuario();

        if ($model->emailEmUsoPorOutro($email, $id)) {
            $this->text('Email já Cadastrado, escolha outro!!');
            return;
        }

        if ($model->cpfEmUsoPorOutro($cpf, $id)) {
            $this->text('CPF já Cadastrado, escolha outro!!');
            return;
        }

        $existente = $id > 0 ? $model->buscarPorId($id) : null;
        $fotoAtual = (string) ($existente['foto'] ?? 'sem-foto.jpg');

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

        $model->salvarAdmin($id, [
            'nome' => $nome,
            'email' => $email,
            'cpf' => $cpf,
            'nivel' => $cargo,
            'telefone' => $telefone,
            'foto' => $upload['arquivo'],
            'tipo_chave' => $this->request->post('tipo_chave') !== null
                ? $tipoChave
                : (string) ($existente['tipo_chave'] ?? ''),
            'chave_pix' => $this->request->post('chave_pix') !== null
                ? $chavePix
                : (string) ($existente['chave_pix'] ?? ''),
        ]);

        $this->text('Salvo com Sucesso');
    }

    public function excluir(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            $model = new Usuario();
            $existente = $model->buscarPorId($id);
            if ($existente !== null) {
                $this->removerArquivoSeExistir(
                    $this->pastaImagensPainel('perfil'),
                    (string) ($existente['foto'] ?? ''),
                    'sem-foto.jpg'
                );
            }
            $model->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }

    public function mudarStatus(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $acao = trim($this->request->postString('acao', 'Sim'));

        if ($id > 0) {
            (new Usuario())->alterarStatus($id, $acao);
        }

        $this->text('Alterado com Sucesso');
    }

    public function listarPermissoes(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $idUsuario = (int) $this->request->postString('id', '0');
        $acessoModel = new Acesso();
        $grupoModel = new GrupoAcesso();
        $permissaoModel = new UsuarioPermissao();

        $permissoesUsuario = $permissaoModel->listarIdsPorUsuario($idUsuario);
        $acessosSemGrupo = $acessoModel->listarPorGrupo(0);
        $grupos = $grupoModel->listarOrdenadoPorId();

        $gruposComAcessos = [];
        foreach ($grupos as $grupo) {
            $grupoId = (int) $grupo['id'];
            $gruposComAcessos[] = [
                'id' => $grupoId,
                'nome' => (string) $grupo['nome'],
                'acessos' => $acessoModel->listarPorGrupo($grupoId),
            ];
        }

        $this->view->render('sistema/painel/paginas/usuarios/listar-permissoes', [
            'idUsuario' => $idUsuario,
            'permissoesUsuario' => $permissoesUsuario,
            'acessosSemGrupo' => $acessosSemGrupo,
            'gruposComAcessos' => $gruposComAcessos,
        ]);
    }

    public function alternarPermissao(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $idUsuario = (int) $this->request->postString('idusuario', '0');
        $idPermissao = (int) $this->request->postString('idpermissao', '0');

        if ($idUsuario > 0 && $idPermissao > 0) {
            (new UsuarioPermissao())->alternar($idUsuario, $idPermissao);
        }

        $this->text('Alterado com Sucesso');
    }

    public function concederTodasPermissoes(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $idUsuario = (int) $this->request->postString('id', '0');
        if ($idUsuario > 0) {
            (new UsuarioPermissao())->concederTodas($idUsuario);
        }

        $this->text('Alterado com Sucesso');
    }

    public function limparPermissoes(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $idUsuario = (int) $this->request->postString('id', '0');
        if ($idUsuario > 0) {
            (new UsuarioPermissao())->limparTodas($idUsuario);
        }

        $this->text('Alterado com Sucesso');
    }

    public function listarEntregas(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $idFunc = (int) $this->request->postString('id', '0');
        $entregas = $idFunc > 0 ? (new Venda())->listarEntregasPendentes($idFunc) : [];
        $config = (new ConfiguracaoSistema())->obter();
        $previsao = max(0, (int) ($config['previsao_entrega'] ?? 50));

        $totalTaxas = 0.0;
        foreach ($entregas as &$e) {
            $taxa = (float) ($e['taxa_entrega'] ?? 0);
            $totalTaxas += $taxa;
            $e['valor_formatado'] = $this->formatarMoeda((float) ($e['valor'] ?? 0));
            $e['taxa_formatada'] = $this->formatarMoeda($taxa);
            $e['data_formatada'] = $this->formatarDataBr((string) ($e['data'] ?? ''));
            $horaTs = strtotime((string) ($e['hora'] ?? '00:00:00'));
            $e['hora_pedido'] = $horaTs !== false ? date('H:i', strtotime("+{$previsao} minutes", $horaTs)) : '';
        }
        unset($e);

        $this->view->render('sistema/painel/paginas/funcionarios/listar-entregas', [
            'entregas' => $entregas,
            'totalEntregas' => round($totalTaxas, 2),
            'totalEntregasFormatado' => $this->formatarMoeda($totalTaxas),
            'dataAtual' => date('Y-m-d'),
        ]);
    }

    public function pagarEntregador(): void
    {
        $usuario = $this->exigirAutenticacao();
        if ($usuario === null) {
            return;
        }

        $valor = (float) str_replace(',', '.', trim($this->request->postString('total', '0')));
        $data = trim($this->request->postString('data', date('Y-m-d')));
        $funcionario = (int) $this->request->postString('id_func', '0');

        if ($valor <= 0 || $funcionario <= 0) {
            $this->text('Insira um total maior que zero!');
            return;
        }

        $dataAtual = date('Y-m-d');
        $pago = strtotime($data) <= strtotime($dataAtual) ? 'Sim' : 'Não';
        $dataPgto = $pago === 'Sim' ? $data : null;
        $usuarioBaixa = $pago === 'Sim' ? (int) $usuario['id'] : 0;

        $pdo = \App\Core\Database::connection();
        $stmt = $pdo->prepare(
            "INSERT INTO pagar (
                descricao, tipo, valor, data_lanc, data_venc, data_pgto,
                usuario_lanc, usuario_baixa, foto, pessoa, pago, funcionario
             ) VALUES (
                'Pagamento Entregador', 'Entregador', :valor, CURRENT_DATE, :data_venc, :data_pgto,
                :usuario_lanc, :usuario_baixa, 'sem-foto.jpg', 0, :pago, :funcionario
             )"
        );
        $stmt->execute([
            ':valor' => round($valor, 2),
            ':data_venc' => $data,
            ':data_pgto' => $dataPgto,
            ':usuario_lanc' => (int) $usuario['id'],
            ':usuario_baixa' => $usuarioBaixa,
            ':pago' => $pago,
            ':funcionario' => $funcionario,
        ]);

        (new Venda())->marcarEntregasPagas($funcionario);
        $this->text('Salvo com Sucesso');
    }

    public function listarComissoes(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $idFunc = (int) $this->request->postString('id', '0');
        $comissoes = $idFunc > 0 ? (new ContaPagar())->listarComissoesPendentesPorFuncionario($idFunc) : [];

        $totalComissoes = 0.0;
        foreach ($comissoes as &$c) {
            $val = (float) ($c['valor'] ?? 0);
            $totalComissoes += $val;
            $c['valor_formatado'] = $this->formatarMoeda($val);
            $c['data_formatada'] = $this->formatarDataBr((string) ($c['data_lanc'] ?? ''));
        }
        unset($c);

        $this->view->render('sistema/painel/paginas/funcionarios/listar-comissoes', [
            'comissoes' => $comissoes,
            'totalComissoes' => round($totalComissoes, 2),
            'totalComissoesFormatado' => $this->formatarMoeda($totalComissoes),
            'dataAtual' => date('Y-m-d'),
        ]);
    }

    public function pagarComissoes(): void
    {
        $usuario = $this->exigirAutenticacao();
        if ($usuario === null) {
            return;
        }

        $valor = $this->parseDecimal($this->request->postString('total', '0'));
        $data = trim($this->request->postString('data', date('Y-m-d')));
        if ($data === '') {
            $data = date('Y-m-d');
        }
        $funcionario = (int) $this->request->postString('id_func', '0');

        if ($valor <= 0 || $funcionario <= 0) {
            $this->text('Insira um total maior que zero!');
            return;
        }

        (new ContaPagar())->pagarComissoesFuncionario(
            $funcionario,
            $valor,
            $data,
            (int) $usuario['id']
        );

        $this->text('Salvo com Sucesso');
    }
}
