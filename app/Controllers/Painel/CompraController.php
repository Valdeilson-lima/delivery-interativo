<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\ContaPagar;
use RuntimeException;

final class CompraController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $hoje = date('Y-m-d');
        $inicioMes = date('Y-m-01');
        $fimMes = date('Y-m-t');

        $dataInicial = $this->normalizarDataIso($this->request->postString('dataInicial'), $inicioMes);
        $dataFinal = $this->normalizarDataIso($this->request->postString('dataFinal'), $fimMes);
        $status = trim($this->request->postString('status'));

        $compras = (new ContaPagar())->listarPorPeriodo($dataInicial, $dataFinal, $status, true);

        $totalPago = 0.0;
        $totalAPagar = 0.0;

        foreach ($compras as &$c) {
            $valor = (float) ($c['valor'] ?? 0);
            $dataLanc = (string) ($c['data_lanc'] ?? '');
            $dataVenc = (string) ($c['data_venc'] ?? '');
            $dataPgto = trim((string) ($c['data_pgto'] ?? ''));
            $pago = (string) ($c['pago'] ?? 'Não');
            $foto = (string) ($c['foto'] ?: 'sem-foto.jpg');

            $pendente = ($dataPgto === '' || $dataPgto === '0000-00-00' || $pago !== 'Sim');
            if ($pendente) {
                $totalAPagar += $valor;
                $c['classe_alerta'] = 'text-danger';
                $c['data_pgto_formatada'] = 'Pendente';
                $c['visivel_baixa'] = '';
            } else {
                $totalPago += $valor;
                $c['classe_alerta'] = 'text-verde';
                $c['data_pgto_formatada'] = $this->formatarDataBr($dataPgto);
                $c['visivel_baixa'] = 'ocultar';
            }

            $c['valor_formatado'] = $this->formatarMoeda($valor);
            $c['data_lanc_formatada'] = $this->formatarDataBr($dataLanc);
            $c['data_venc_formatada'] = $this->formatarDataBr($dataVenc);
            $c['data_pgto_input'] = ($dataPgto !== '' && $dataPgto !== '0000-00-00') ? substr($dataPgto, 0, 10) : '';
            $c['thumb_arquivo'] = $this->thumbnailArquivoConta($foto);
            $c['classe_debito'] = ($dataVenc !== '' && $dataVenc < $hoje && $pago !== 'Sim') ? 'vermelho-escuro' : '';

            $telForn = (string) ($c['telefone_fornecedor'] ?? '');
            $c['telefone_fornecedor_exibicao'] = $telForn !== '' ? $telForn : 'Nenhum';
        }
        unset($c);

        $this->view->render('sistema/painel/paginas/compras/listar', [
            'compras' => $compras,
            'totalPagoFormatado' => $this->formatarMoeda($totalPago),
            'totalAPagarFormatado' => $this->formatarMoeda($totalAPagar),
            'dataHoje' => $hoje,
        ]);
    }

    public function salvar(): void
    {
        $usuario = $this->exigirAutenticacao();
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $produto = (int) $this->request->postString('produto', '0');
        $quantidade = (int) $this->request->postString('quantidade', '0');
        $valor = $this->parseDecimal($this->request->postString('valor', '0'));
        $pessoa = (int) $this->request->postString('pessoa', '0');
        $dataVenc = $this->normalizarDataIso($this->request->postString('data_venc'), date('Y-m-d'));
        $dataPgtoRaw = trim($this->request->postString('data_pgto'));
        $dataPgto = $dataPgtoRaw !== '' ? $this->normalizarDataIso($dataPgtoRaw, '') : null;

        if ($produto <= 0) {
            $this->text('Cadastre um Produto e Depois selecione!');
            return;
        }

        if ($quantidade <= 0) {
            $this->text('Informe uma quantidade válida!');
            return;
        }

        $model = new ContaPagar();
        $existente = $id > 0 ? $model->buscarPorId($id) : null;
        $fotoAtual = (string) ($existente['foto'] ?? 'sem-foto.jpg');

        $upload = $this->processarUploadImagem(
            $this->request->file('foto'),
            $this->pastaImagensPainel('contas'),
            ['png', 'jpg', 'jpeg', 'gif', 'pdf', 'rar', 'zip'],
            $fotoAtual,
            'sem-foto.jpg'
        );

        if ($upload['erro'] !== null) {
            $this->text($upload['erro']);
            return;
        }

        try {
            $model->salvarCompra($id, [
                'produto' => $produto,
                'quantidade' => $quantidade,
                'valor' => $valor,
                'pessoa' => $pessoa,
                'data_venc' => $dataVenc,
                'data_pgto' => $dataPgto !== '' ? $dataPgto : null,
                'foto' => $upload['arquivo'],
                'usuario_id' => (int) $usuario['id'],
            ]);
        } catch (RuntimeException $e) {
            $this->text($e->getMessage());
            return;
        }

        $this->text('Salvo com Sucesso');
    }

    public function excluir(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            $excluida = (new ContaPagar())->excluir($id);
            if ($excluida !== null) {
                $this->removerArquivoSeExistir(
                    $this->pastaImagensPainel('contas'),
                    (string) ($excluida['foto'] ?? ''),
                    'sem-foto.jpg'
                );
            }
        }

        $this->text('Excluído com Sucesso');
    }

    public function baixar(): void
    {
        $usuario = $this->exigirAutenticacao();
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new ContaPagar())->baixar($id, (int) $usuario['id']);
        }

        $this->text('Baixado com Sucesso');
    }
}
