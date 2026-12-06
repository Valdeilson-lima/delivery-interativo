<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\BannerRotativo;
use App\Models\Categoria;
use App\Models\Funcionamento;

final class HomeController extends Controller
{
    public function index(): void
    {
        $categoriaModel = new Categoria();

        $this->render('home/index', [
            'categorias' => $categoriaModel->listarVitrine(),
            'banners' => (new BannerRotativo())->listarVitrine(),
            'situacaoFuncionamento' => (new Funcionamento())->situacao(),
        ]);
    }
}
