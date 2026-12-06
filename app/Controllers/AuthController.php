<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Carrinho;
use App\Models\ConfiguracaoSistema;
use App\Models\ItemTemporario;
use App\Models\PasswordReset;
use App\Models\Usuario;

final class AuthController extends Controller
{
    public function loginForm(): void
    {
        $configModel = new ConfiguracaoSistema();
        $config = $configModel->obter();

        $usuarioModel = new Usuario();
        $usuarioModel->garantirAdministradorPadrao(
            (string) $config['email_sistema'],
            (string) $config['telefone_sistema']
        );

        $diasApagar = max(1, (int) ($config['dias_apagar'] ?? 30));
        (new ItemTemporario())->limparAntigos($diasApagar);
        (new Carrinho())->limparAntigos($diasApagar);

        $this->render('sistema/login');
    }

    public function autenticar(): void
    {
        $email = trim($this->request->postString('email'));
        $senha = $this->request->postString('senha');

        $usuarioModel = new Usuario();
        $usuario = $usuarioModel->autenticar($email, $senha);

        if ($usuario === null) {
            $this->alertRedirect('Usuário ou Senha Incorretos!', 'sistema');
            return;
        }

        if ((string) $usuario['ativo'] !== 'Sim') {
            Session::destroy();
            $this->alertRedirect('Usuário Inativo!', 'sistema');
            return;
        }

        Session::regenerate();
        Session::set('id', (int) $usuario['id']);
        Session::set('nome', (string) $usuario['nome']);
        Session::set('nivel', (string) $usuario['nivel']);
        Session::set('ativo', (string) $usuario['ativo']);

        $this->redirect('sistema/painel');
    }

    public function recuperarSenha(): void
    {
        $email = trim($this->request->postString('email-rec'));

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->text('Informe um email válido!');
            return;
        }

        $usuarioModel = new Usuario();
        $usuario = $usuarioModel->buscarPorEmail($email);

        if ($usuario !== null) {
            $resetModel = new PasswordReset();
            $token = $resetModel->criarToken((int) $usuario['id'], 30);

            $configModel = new ConfiguracaoSistema();
            $config = $configModel->obter();

            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
            $link = $scheme . '://' . $host . $this->request->url('sistema/redefinir-senha') . '?token=' . urlencode($token);

            $assunto = $config['nome_sistema'] . ' - Redefinição de Senha';
            $mensagem = "Olá, {$usuario['nome']}!\n\n"
                . "Recebemos uma solicitação para redefinir sua senha.\n"
                . "Acesse o link abaixo (válido por 30 minutos e de uso único):\n\n"
                . "{$link}\n\n"
                . "Se você não solicitou esta alteração, ignore este e-mail.";
            $cabecalhos = 'From: ' . $config['email_sistema'];

            @mail($email, $assunto, $mensagem, $cabecalhos);
        }

        // Resposta padronizada para evitar enumeração de e-mails cadastrados
        $this->text('Recuperado com Sucesso');
    }

    public function redefinirSenhaForm(): void
    {
        $token = $this->request->queryString('token');
        $resetModel = new PasswordReset();
        $registro = $resetModel->buscarTokenValido($token);

        $this->render('sistema/redefinir-senha', [
            'token' => $token,
            'tokenValido' => $registro !== null,
        ]);
    }

    public function redefinirSenha(): void
    {
        $token = trim($this->request->postString('token'));
        $novaSenha = $this->request->postString('senha');
        $confSenha = $this->request->postString('conf_senha');

        $resetModel = new PasswordReset();
        $registro = $resetModel->buscarTokenValido($token);

        if ($registro === null) {
            $this->alertRedirect('Link de redefinição inválido ou expirado!', 'sistema');
            return;
        }

        if ($novaSenha === '' || $novaSenha !== $confSenha) {
            $this->alertRedirect('As senhas não se coincidem!!', 'sistema/redefinir-senha?token=' . urlencode($token));
            return;
        }

        $usuarioModel = new Usuario();
        $usuarioModel->atualizarSenha((int) $registro['usuario_id'], $novaSenha);
        $resetModel->marcarComoUsado((int) $registro['id']);

        $this->alertRedirect('Senha redefinida com sucesso! Faça login com sua nova senha.', 'sistema');
    }

    public function logout(): void
    {
        Session::destroy();
        $this->redirect('sistema');
    }
}
