<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Acesso;
use App\Models\GrupoAcesso;
use App\Models\Usuario;
use App\Models\UsuarioPermissao;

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
}
