<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\ContaPagar;
use App\Models\Usuario;

final class ComissaoController extends BasePainelController
{
    public function listar(): void
    {
        $usuario = $this->exigirPermissao('comissoes');
        if ($usuario === null) {
            return;
        }

        $hoje = date('Y-m-d');
        $dataInicial = $this->normalizarDataIso($this->request->postString('dataInicial', $hoje), $hoje);
        $dataFinal = $this->normalizarDataIso($this->request->postString('dataFinal', $hoje), $hoje);
        $status = trim($this->request->postString('status', ''));
        $funcionarioId = (int) $this->request->postString('funcionario', '0');

        $nivel = (string) ($usuario['nivel'] ?? '');
        if (!in_array($nivel, ['Administrador', 'Gerente'], true)) {
            $funcionarioId = (int) ($usuario['id'] ?? 0);
        }

        $comissoes = (new ContaPagar())->listarComissoes($dataInicial, $dataFinal, $status, $funcionarioId);
        $dados = $this->prepararDadosComissoes($comissoes, $funcionarioId);

        $this->view->render('sistema/painel/paginas/comissoes/listar', $dados);
    }

    public function listarMinhas(): void
    {
        $usuario = $this->exigirPermissao(['minhas_comissoes', 'comissoes']);
        if ($usuario === null) {
            return;
        }

        $hoje = date('Y-m-d');
        $dataInicial = $this->normalizarDataIso($this->request->postString('dataInicial', $hoje), $hoje);
        $dataFinal = $this->normalizarDataIso($this->request->postString('dataFinal', $hoje), $hoje);
        $status = trim($this->request->postString('status', ''));
        $funcionarioId = (int) ($usuario['id'] ?? 0);

        $comissoes = (new ContaPagar())->listarComissoes($dataInicial, $dataFinal, $status, $funcionarioId);
        $dados = $this->prepararDadosComissoes($comissoes, $funcionarioId);

        $this->view->render('sistema/painel/paginas/minhas_comissoes/listar', $dados);
    }

    public function baixar(): void
    {
        $usuario = $this->exigirPermissao('comissoes');
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            $model = new ContaPagar();
            $conta = $model->buscarPorId($id);
            if ($conta === null || (string) ($conta['referencia'] ?? '') !== 'Comissão') {
                $this->text('Comissão não encontrada!', 404);
                return;
            }
            $model->baixar($id, (int) ($usuario['id'] ?? 0));
        }

        $this->text('Baixado com Sucesso');
    }

    public function baixarTodas(): void
    {
        $usuario = $this->exigirPermissao('comissoes');
        if ($usuario === null) {
            return;
        }

        $hoje = date('Y-m-d');
        $funcionarioId = (int) $this->request->postString('id_funcionario', '0');
        $dataInicial = $this->normalizarDataIso($this->request->postString('data_inicial', $hoje), $hoje);
        $dataFinal = $this->normalizarDataIso($this->request->postString('data_final', $hoje), $hoje);

        if ($funcionarioId <= 0) {
            $this->text('Selecione um funcionário para baixar as comissões!');
            return;
        }

        (new ContaPagar())->baixarTodasComissoes($funcionarioId, $dataInicial, $dataFinal, (int) ($usuario['id'] ?? 0));
        $this->text('Baixado com Sucesso');
    }

    public function excluir(): void
    {
        if ($this->exigirPermissao('comissoes') === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            $model = new ContaPagar();
            $conta = $model->buscarPorId($id);
            if ($conta === null || (string) ($conta['referencia'] ?? '') !== 'Comissão') {
                $this->text('Comissão não encontrada!', 404);
                return;
            }
            $model->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }

    /**
     * @param list<array<string, mixed>> $comissoes
     * @return array<string, mixed>
     */
    private function prepararDadosComissoes(array $comissoes, int $funcionarioId): array
    {
        $totalPago = 0.0;
        $totalAPagar = 0.0;
        $qtdPendentes = 0;

        foreach ($comissoes as &$c) {
            $valor = (float) ($c['valor'] ?? 0);
            $pago = (string) ($c['pago'] ?? 'Não');
            $dataPgto = trim((string) ($c['data_pgto'] ?? ''));

            if ($pago === 'Sim') {
                $totalPago += $valor;
                $c['classe_alerta'] = 'text-verde';
                $c['visivel_baixa'] = 'ocultar';
                $c['data_pgto_br'] = $dataPgto !== '' ? $this->formatarDataBr($dataPgto) : '-';
            } else {
                $totalAPagar += $valor;
                $qtdPendentes++;
                $c['classe_alerta'] = 'text-danger';
                $c['visivel_baixa'] = '';
                $c['data_pgto_br'] = 'Pendente';
            }

            $c['valor_f'] = $this->formatarMoeda($valor);
            $c['data_lanc_br'] = $this->formatarDataBr((string) ($c['data_lanc'] ?? ''));
            $c['data_venc_br'] = $this->formatarDataBr((string) ($c['data_venc'] ?? ''));
        }
        unset($c);

        $nomeFuncFiltro = '';
        if ($funcionarioId > 0) {
            $funcRow = (new Usuario())->buscarPorId($funcionarioId);
            $nomeFuncFiltro = (string) ($funcRow['nome'] ?? '');
        }

        return [
            'comissoes' => $comissoes,
            'totalPagoFormatado' => $this->formatarMoeda($totalPago),
            'totalAPagarFormatado' => $this->formatarMoeda($totalAPagar),
            'qtdPendentes' => $qtdPendentes,
            'nomeFuncFiltro' => $nomeFuncFiltro,
        ];
    }
}
