<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AberturaMesa;
use App\Models\BannerRotativo;
use App\Models\Categoria;
use App\Models\Funcionamento;
use App\Models\Mesa;
use App\Models\Produto;

final class HomeController extends Controller
{
    public function index(): void
    {
        if (trim($this->request->queryString('sair_mesa', '')) === '1') {
            Session::remove('id_mesa');
            Session::remove('nome_mesa');
            Session::remove('id_ab_mesa');
        }
        if (trim($this->request->queryString('sair_balcao', '')) === '1') {
            Session::remove('pedido_balcao');
        }

        $pedidoBalcaoPost = trim($this->request->postString('pedido_balcao', ''));
        $pedidoBalcaoQuery = trim($this->request->queryString('pedido_balcao', ''));
        $pedidoBalcaoInformado = $pedidoBalcaoPost !== '' ? $pedidoBalcaoPost : $pedidoBalcaoQuery;

        if ($pedidoBalcaoInformado === 'Sim') {
            Session::remove('id_mesa');
            Session::remove('nome_mesa');
            Session::remove('id_ab_mesa');
            Session::remove('sessao_usuario');
            Session::set('pedido_balcao', 'Sim');
        } elseif ($this->request->post('pedido_balcao') !== null && $pedidoBalcaoPost === '') {
            Session::remove('pedido_balcao');
        }

        $idMesaPost = (int) $this->request->postString('id_mesa', '0');
        $idMesaQuery = (int) $this->request->queryString('id_mesa', '0');
        $idMesa = $idMesaPost > 0 ? $idMesaPost : $idMesaQuery;

        if ($idMesa > 0) {
            Session::remove('pedido_balcao');
            Session::set('id_mesa', $idMesa);
        } else {
            $idMesa = (int) Session::get('id_mesa', 0);
        }

        $pedidoBalcaoAtivo = ((string) Session::get('pedido_balcao', '')) === 'Sim';

        $nomeMesa = '';
        $idAbMesa = 0;
        if ($idMesa > 0) {
            $mesaRow = (new Mesa())->buscarPorId($idMesa);
            $abertura = (new AberturaMesa())->buscarAbertaPorMesa($idMesa);
            if ($mesaRow !== null && $abertura !== null) {
                $nomeMesa = 'Mesa: ' . (string) ($mesaRow['nome'] ?? '');
                $idAbMesa = (int) ($abertura['id'] ?? 0);
                Session::set('nome_mesa', $nomeMesa);
                Session::set('id_ab_mesa', $idAbMesa);
            } else {
                $idMesa = 0;
                Session::remove('id_mesa');
                Session::remove('nome_mesa');
                Session::remove('id_ab_mesa');
            }
        } else {
            Session::set('nome_mesa', '');
            Session::set('id_ab_mesa', 0);
        }

        $incluirNaoDelivery = $idMesa > 0 || $pedidoBalcaoAtivo;
        $situacaoFuncionamento = (new Funcionamento())->situacao();
        if ($incluirNaoDelivery) {
            $situacaoFuncionamento['aberto'] = true;
            $situacaoFuncionamento['imagem'] = 'aberto.png';
        }

        $categoriaModel = new Categoria();
        $produtoModel = new Produto();

        $this->render('home/index', [
            'categorias' => $categoriaModel->listarVitrine($incluirNaoDelivery),
            'combos' => $produtoModel->listarVitrinePorFlag('combo', $incluirNaoDelivery),
            'promocoes' => $produtoModel->listarVitrinePorFlag('promocao', $incluirNaoDelivery),
            'banners' => (new BannerRotativo())->listarVitrine(),
            'situacaoFuncionamento' => $situacaoFuncionamento,
            'idMesaSessao' => $idMesa,
            'nomeMesaSessao' => $nomeMesa,
            'idAbMesaSessao' => $idAbMesa,
            'pedidoBalcaoSessao' => $pedidoBalcaoAtivo,
        ]);
    }
}
