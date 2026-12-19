<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\ContaPagar;

final class PagarController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirPermissao('pagar') === null) {
            return;
        }

        $hoje = date('Y-m-d');
        $inicioMes = date('Y-m-01');
        $fimMes = date('Y-m-t');

        $dataInicial = $this->normalizarDataIso($this->request->postString('dataInicial'), $inicioMes);
        $dataFinal = $this->normalizarDataIso($this->request->postString('dataFinal'), $fimMes);
        $status = trim($this->request->postString('status'));

        $contas = (new ContaPagar())->listarPorPeriodo($dataInicial, $dataFinal, $status, false);

        $totalPago = 0.0;
        $totalAPagar = 0.0;

        foreach ($contas as &$c) {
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

            $nomeForn = (string) ($c['nome_fornecedor'] ?? 'Nenhum!');
            $nomeFunc = (string) ($c['nome_funcionario'] ?? 'Nenhum!');
            $telForn = (string) ($c['telefone_fornecedor'] ?? '');
            $telFunc = (string) ($c['telefone_funcionario'] ?? '');
            $tipoChaveForn = (string) ($c['tipo_chave_fornecedor'] ?? '');
            $chavePixForn = (string) ($c['chave_pix_fornecedor'] ?? '');
            $tipoChaveFunc = (string) ($c['tipo_chave_funcionario'] ?? '');
            $chavePixFunc = (string) ($c['chave_pix_funcionario'] ?? '');

            $whats = '';
            if ($nomeForn !== 'Nenhum!' && $telForn !== '') {
                $whats = $this->formatarWhatsapp($telForn);
            }
            if ($nomeFunc !== 'Nenhum!' && $telFunc !== '') {
                $whats = $this->formatarWhatsapp($telFunc);
            }

            $c['whats'] = $whats;
            $c['classe_whats'] = ($nomeFunc !== 'Nenhum!' || $nomeForn !== 'Nenhum!') && $whats !== '' ? '' : 'ocultar';

            if ($nomeForn === 'Nenhum!' && $nomeFunc !== 'Nenhum!') {
                $c['chave_pix_texto'] = 'Pix Funcionário : Tipo ' . $tipoChaveFunc . ' - Chave ' . $chavePixFunc;
            } elseif ($nomeFunc === 'Nenhum!' && $nomeForn !== 'Nenhum!') {
                $c['chave_pix_texto'] = 'Pix Fornecedor : Tipo ' . $tipoChaveForn . ' - Chave ' . $chavePixForn;
            } else {
                $c['chave_pix_texto'] = 'Nenhuma!';
            }
        }
        unset($c);

        $this->view->render('sistema/painel/paginas/pagar/listar', [
            'contas' => $contas,
            'totalPagoFormatado' => $this->formatarMoeda($totalPago),
            'totalAPagarFormatado' => $this->formatarMoeda($totalAPagar),
            'dataHoje' => $hoje,
        ]);
    }

    public function salvar(): void
    {
        $usuario = $this->exigirPermissao('pagar');
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $descricao = trim($this->request->postString('descricao'));
        $valor = $this->parseDecimal($this->request->postString('valor', '0'));
        $pessoa = (int) $this->request->postString('pessoa', '0');
        $funcionario = (int) $this->request->postString('funcionario', '0');
        $dataVenc = $this->normalizarDataIso($this->request->postString('data_venc'), date('Y-m-d'));
        $dataPgtoRaw = trim($this->request->postString('data_pgto'));
        $dataPgto = $dataPgtoRaw !== '' ? $this->normalizarDataIso($dataPgtoRaw, '') : null;
        $frequencia = max(0, (int) $this->request->postString('frequencia', '0'));
        $formaPgto = trim($this->request->postString('forma_pgto', ''));
        $obs = trim($this->request->postString('obs', ''));

        if ($descricao === '') {
            $this->text('Insira uma descrição!');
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

        $model->salvarConta($id, [
            'descricao' => $descricao,
            'valor' => $valor,
            'pessoa' => $pessoa,
            'funcionario' => $funcionario,
            'data_venc' => $dataVenc,
            'data_pgto' => $dataPgto !== '' ? $dataPgto : null,
            'frequencia' => $frequencia,
            'forma_pgto' => $formaPgto,
            'obs' => $obs,
            'foto' => $upload['arquivo'],
            'usuario_id' => (int) $usuario['id'],
        ]);

        $this->text('Salvo com Sucesso');
    }

    public function excluir(): void
    {
        if ($this->exigirPermissao('pagar') === null) {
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
        $usuario = $this->exigirPermissao('pagar');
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
