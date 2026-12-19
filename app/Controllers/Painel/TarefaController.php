<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Tarefa;
use App\Models\UsuarioPermissao;

final class TarefaController extends BasePainelController
{
    public function listar(): void
    {
        $usuario = $this->exigirPermissao('tarefas');
        if ($usuario === null) {
            return;
        }

        $hoje = date('Y-m-d');
        $data = $this->normalizarDataIso($this->request->postString('p1', $hoje), $hoje);
        $usuarioId = (int) $this->request->postString('p2', '0');
        if (!$this->podeLancarParaTerceiros($usuario) || $usuarioId <= 0) {
            $usuarioId = (int) ($usuario['id'] ?? 0);
        }

        $model = new Tarefa();
        $tarefas = $model->listarPorDataEUsuario($data, $usuarioId);
        $resumo = $model->resumoUsuario($usuarioId, $data);

        foreach ($tarefas as &$t) {
            $t['hora_curta'] = substr((string) ($t['hora'] ?? ''), 0, 5);
            $t['hora_alerta_curta'] = !empty($t['hora_mensagem']) ? substr((string) $t['hora_mensagem'], 0, 5) : '';
            $t['data_br'] = $this->formatarDataBr((string) ($t['data'] ?? ''));
            $prio = (string) ($t['prioridade'] ?? 'Baixa');
            $t['cor_prioridade'] = $prio === 'Alta' ? '#dc2626' : ($prio === 'Média' ? '#2563eb' : '#16a34a');
        }
        unset($t);

        $this->view->render('sistema/painel/paginas/tarefas/listar', [
            'tarefas' => $tarefas,
            'resumo' => $resumo,
            'dataSelecionadaBr' => $this->formatarDataBr($data),
        ]);
    }

    public function listarDatas(): void
    {
        $usuario = $this->exigirPermissao('tarefas');
        if ($usuario === null) {
            return;
        }

        $usuarioId = (int) $this->request->postString('usuario', '0');
        if (!$this->podeLancarParaTerceiros($usuario) || $usuarioId <= 0) {
            $usuarioId = (int) ($usuario['id'] ?? 0);
        }

        $datas = (new Tarefa())->listarDatasAgendadas($usuarioId);
        $this->json(['datas' => $datas]);
    }

    public function salvar(): void
    {
        $usuario = $this->exigirPermissao('tarefas');
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $usuarioLogadoId = (int) ($usuario['id'] ?? 0);
        $podeLancar = $this->podeLancarParaTerceiros($usuario);
        $usuarioTarefa = (int) $this->request->postString('usuario_tarefa', '0');
        if (!$podeLancar || $usuarioTarefa <= 0) {
            $usuarioTarefa = $usuarioLogadoId;
        }
        $data = $this->normalizarDataIso($this->request->postString('data', date('Y-m-d')), date('Y-m-d'));
        $hora = trim($this->request->postString('hora', ''));
        $horaAlerta = trim($this->request->postString('hora_alerta', ''));
        $prioridade = trim($this->request->postString('prioridade', 'Baixa'));
        $descricao = trim($this->request->postString('descricao', ''));

        if ($hora === '' || $descricao === '') {
            $this->text('Preencha a hora e a descrição da tarefa!');
            return;
        }

        $regexHora = '/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/';
        if (!preg_match($regexHora, $hora)) {
            $this->text('Informe uma hora válida (HH:MM)!');
            return;
        }

        if ($horaAlerta !== '') {
            if (!preg_match($regexHora, $horaAlerta)) {
                $this->text('Informe uma hora de alerta válida (HH:MM)!');
                return;
            }
            if (substr($horaAlerta, 0, 5) >= substr($hora, 0, 5)) {
                $this->text('A hora de alerta deve ser menor que a hora da tarefa!');
                return;
            }
        }

        $model = new Tarefa();
        if ($id > 0) {
            $existente = $model->buscarPorId($id);
            if ($existente === null) {
                $this->text('Tarefa não encontrada!', 404);
                return;
            }
            if (!$podeLancar && (int) ($existente['usuario'] ?? 0) !== $usuarioLogadoId) {
                $this->text('Você não tem permissão para editar esta tarefa!', 403);
                return;
            }
        }

        if ($model->horarioOcupado($usuarioTarefa, $data, $hora, $id)) {
            $this->text('Já existe uma tarefa agendada nesse horário para este usuário!');
            return;
        }

        $model->salvar(
            $id,
            $usuarioTarefa,
            $usuarioLogadoId,
            $data,
            $hora,
            $horaAlerta !== '' ? $horaAlerta : null,
            $descricao,
            $prioridade
        );

        $this->text('Salvo com Sucesso');
    }

    public function concluir(): void
    {
        $usuario = $this->exigirPermissao('tarefas');
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            $model = new Tarefa();
            $existente = $model->buscarPorId($id);
            if ($existente === null) {
                $this->text('Tarefa não encontrada!', 404);
                return;
            }
            if (!$this->podeLancarParaTerceiros($usuario) && (int) ($existente['usuario'] ?? 0) !== (int) ($usuario['id'] ?? 0)) {
                $this->text('Você não tem permissão para concluir esta tarefa!', 403);
                return;
            }
            $model->concluir($id);
        }

        $this->text('Alterado com Sucesso');
    }

    public function excluir(): void
    {
        $usuario = $this->exigirPermissao('tarefas');
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            $model = new Tarefa();
            $existente = $model->buscarPorId($id);
            if ($existente === null) {
                $this->text('Tarefa não encontrada!', 404);
                return;
            }
            if (!$this->podeLancarParaTerceiros($usuario) && (int) ($existente['usuario'] ?? 0) !== (int) ($usuario['id'] ?? 0)) {
                $this->text('Você não tem permissão para excluir esta tarefa!', 403);
                return;
            }
            $model->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }

    /**
     * @param array<string, mixed> $usuario
     */
    private function podeLancarParaTerceiros(array $usuario): bool
    {
        if (((string) ($usuario['nivel'] ?? '')) === 'Administrador') {
            return true;
        }

        $chaves = (new UsuarioPermissao())->listarChavesPorUsuario((int) ($usuario['id'] ?? 0));

        return in_array('lancar_tarefas', $chaves, true);
    }
}
