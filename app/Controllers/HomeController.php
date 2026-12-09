<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\BannerRotativo;
use App\Models\Categoria;
use App\Models\Funcionamento;
use App\Models\Produto;

final class HomeController extends Controller
{
    public function index(): void
    {
        $categoriaModel = new Categoria();
        $produtoModel = new Produto();

        $this->render('home/index', [
            'categorias' => $categoriaModel->listarVitrine(),
            'combos' => $produtoModel->listarVitrinePorFlag('combo'),
            'promocoes' => $produtoModel->listarVitrinePorFlag('promocao'),
            'banners' => (new BannerRotativo())->listarVitrine(),
            'situacaoFuncionamento' => (new Funcionamento())->situacao(),
        ]);
    }
}
