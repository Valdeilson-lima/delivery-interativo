<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Cupom;

final class CupomController extends BasePainelController
{
    public function listar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $cupons = (new Cupom())->listarTodos();
        foreach ($cupons as &$c) {
            $c['valor_formatado'] = $this->formatarMoeda((float) ($c['valor'] ?? 0));
            $c['valor_minimo_formatado'] = $this->formatarMoeda((float) ($c['valor_minimo'] ?? 0));
            $dataRaw = trim((string) ($c['data'] ?? ''));
            $c['data_formatada'] = ($dataRaw !== '' && $dataRaw !== '0000-00-00')
                ? $this->formatarDataBr($dataRaw)
                : '';
            $c['quantidade'] = (int) ($c['quantidade'] ?? 0);
            $c['tipo'] = trim((string) ($c['tipo'] ?? 'R$')) === '%' ? '%' : 'R$';
        }
        unset($c);

        $this->view->render('sistema/painel/paginas/cupons/listar', [
            'cupons' => $cupons,
        ]);
    }

    public function salvar(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $codigo = trim($this->request->postString('codigo'));
        $valor = (float) str_replace(',', '.', trim($this->request->postString('valor', '0')));
        $data = trim($this->request->postString('data'));
        $quantidadeRaw = trim($this->request->postString('quantidade', '1'));
        $quantidade = $quantidadeRaw === '' ? 1 : max(0, (int) $quantidadeRaw);
        $valorMinimo = (float) str_replace(',', '.', trim($this->request->postString('valor_minimo', '0')));
        $tipo = trim($this->request->postString('tipo', 'R$'));

        if ($codigo === '') {
            $this->text('Digite o Código do Cupom!');
            return;
        }

        $model = new Cupom();
        if ($model->codigoEmUso($codigo, $id)) {
            $this->text('Código já Cadastrado, escolha outro!!');
            return;
        }

        $model->salvar($id, $codigo, $valor, $data !== '' ? $data : null, $quantidade, $valorMinimo, $tipo);
        $this->text('Salvo com Sucesso');
    }

    public function excluir(): void
    {
        if ($this->exigirAutenticacao() === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id > 0) {
            (new Cupom())->excluir($id);
        }

        $this->text('Excluído com Sucesso');
    }
}
