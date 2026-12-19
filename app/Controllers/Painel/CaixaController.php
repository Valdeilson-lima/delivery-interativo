<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Models\Caixa;

final class CaixaController extends BasePainelController
{
    public function listar(): void
    {
        $usuario = $this->exigirPermissao('caixas');
        if ($usuario === null) {
            return;
        }

        $hoje = date('Y-m-d');
        $dataInicial = $this->normalizarDataIso($this->request->postString('p1', $hoje), $hoje);
        $dataFinal = $this->normalizarDataIso($this->request->postString('p2', $hoje), $hoje);
        $operadorFiltro = (int) $this->request->postString('p3', '0');

        $nivel = (string) ($usuario['nivel'] ?? '');
        if (!in_array($nivel, ['Administrador', 'Gerente'], true)) {
            $operadorFiltro = (int) ($usuario['id'] ?? 0);
        }

        $caixas = (new Caixa())->listarPorPeriodo($dataInicial, $dataFinal, $operadorFiltro);

        foreach ($caixas as &$c) {
            $fechado = !empty($c['data_fechamento']);
            $quebra = (float) ($c['quebra'] ?? 0);
            $c['fechado'] = $fechado;
            $c['data_abertura_br'] = $this->formatarDataBr((string) ($c['data_abertura'] ?? ''));
            $c['data_fechamento_br'] = $fechado ? $this->formatarDataBr((string) $c['data_fechamento']) : 'Aberto';
            $c['valor_abertura_f'] = $this->formatarMoeda((float) ($c['valor_abertura'] ?? 0));
            $c['valor_fechamento_f'] = $fechado ? $this->formatarMoeda((float) ($c['valor_fechamento'] ?? 0)) : '-';
            $c['total_sangrias_f'] = $this->formatarMoeda((float) ($c['total_sangrias'] ?? 0));
            $c['total_caixa_f'] = $this->formatarMoeda((float) ($c['total_caixa'] ?? 0));
            $c['quebra_f'] = $fechado ? $this->formatarMoeda($quebra) : '-';
            $c['classe_quebra'] = $fechado ? (abs($quebra) < 0.005 ? 'text-verde' : 'text-danger') : '';
            $c['classe_status'] = $fechado ? 'text-verde' : 'text-danger';
        }
        unset($c);

        $this->view->render('sistema/painel/paginas/caixas/listar', [
            'caixas' => $caixas,
        ]);
    }

    public function salvar(): void
    {
        $usuario = $this->exigirPermissao('caixas');
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $operador = (int) $this->request->postString('operador', '0');
        $valorAbertura = max(0.0, $this->parseDecimal($this->request->postString('valor_abertura', '0')));
        $dataAbertura = $this->normalizarDataIso($this->request->postString('data_abertura', date('Y-m-d')), date('Y-m-d'));
        $obs = trim($this->request->postString('obs', ''));

        $usuarioId = (int) ($usuario['id'] ?? 0);
        $ehAdminOuGerente = in_array((string) ($usuario['nivel'] ?? ''), ['Administrador', 'Gerente'], true);
        if (!$ehAdminOuGerente || $operador <= 0) {
            $operador = $usuarioId;
        }

        $model = new Caixa();
        if ($id > 0) {
            $existente = $model->buscarPorId($id);
            if ($existente === null) {
                $this->text('Caixa não encontrado!');
                return;
            }
            if (!empty($existente['data_fechamento'])) {
                $this->text('Não é possível editar um caixa já fechado!');
                return;
            }
            if (!$ehAdminOuGerente && (int) ($existente['operador'] ?? 0) !== $usuarioId) {
                $this->text('Você só pode editar o seu próprio caixa!', 403);
                return;
            }
        } elseif ($model->buscarAbertoPorOperador($operador) !== null) {
            $this->text('Este operador já possui um caixa aberto!');
            return;
        }

        $model->salvar($id, $operador, $valorAbertura, $dataAbertura, $obs, $usuarioId);
        $this->text('Salvo com Sucesso');
    }

    public function fechar(): void
    {
        $usuario = $this->exigirPermissao('caixas');
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        $totalCaixaFechar = max(0.0, $this->parseDecimal($this->request->postString('total_caixa_fechar', '0')));

        if ($id <= 0) {
            $this->text('Caixa inválido!');
            return;
        }

        $model = new Caixa();
        $caixa = $model->buscarPorId($id);
        if ($caixa === null) {
            $this->text('Caixa não encontrado!');
            return;
        }

        $usuarioId = (int) ($usuario['id'] ?? 0);
        $ehAdminOuGerente = in_array((string) ($usuario['nivel'] ?? ''), ['Administrador', 'Gerente'], true);
        if (!$ehAdminOuGerente && (int) ($caixa['operador'] ?? 0) !== $usuarioId) {
            $this->text('Você só pode fechar o seu próprio caixa!', 403);
            return;
        }

        if (!$model->fechar($id, $totalCaixaFechar, $usuarioId)) {
            $this->text('Este caixa já está fechado!');
            return;
        }

        $this->text('Salvo com Sucesso');
    }

    public function sangria(): void
    {
        $usuario = $this->exigirPermissao('caixas');
        if ($usuario === null) {
            return;
        }

        $caixaId = (int) $this->request->postString('id', '0');
        $valor = max(0.0, $this->parseDecimal($this->request->postString('valor_sangria', '0')));
        $feitoPor = (int) $this->request->postString('nome_operador_sangria', '0');

        if ($caixaId <= 0 || $valor <= 0) {
            $this->text('Informe um valor válido para a sangria!');
            return;
        }

        $model = new Caixa();
        $caixa = $model->buscarPorId($caixaId);
        if ($caixa === null) {
            $this->text('Caixa não encontrado!');
            return;
        }

        $usuarioId = (int) ($usuario['id'] ?? 0);
        $ehAdminOuGerente = in_array((string) ($usuario['nivel'] ?? ''), ['Administrador', 'Gerente'], true);
        if (!$ehAdminOuGerente && (int) ($caixa['operador'] ?? 0) !== $usuarioId) {
            $this->text('Você só pode registrar sangria no seu próprio caixa!', 403);
            return;
        }

        if (!$model->registrarSangria($caixaId, $valor, $usuarioId, $feitoPor)) {
            $this->text('Não é possível registrar sangria em um caixa já fechado!');
            return;
        }

        $this->text('Salvo com Sucesso');
    }

    public function excluir(): void
    {
        $usuario = $this->exigirPermissao('caixas');
        if ($usuario === null) {
            return;
        }

        $id = (int) $this->request->postString('id', '0');
        if ($id <= 0) {
            $this->text('Registro inválido!');
            return;
        }

        $model = new Caixa();
        $caixa = $model->buscarPorId($id);
        if ($caixa === null) {
            $this->text('Caixa não encontrado!');
            return;
        }

        $usuarioId = (int) ($usuario['id'] ?? 0);
        $nivel = (string) ($usuario['nivel'] ?? '');
        if (!empty($caixa['data_fechamento']) && $nivel !== 'Administrador') {
            $this->text('Somente um Administrador pode excluir um caixa já fechado!', 403);
            return;
        }
        if (!in_array($nivel, ['Administrador', 'Gerente'], true) && (int) ($caixa['operador'] ?? 0) !== $usuarioId) {
            $this->text('Você só pode excluir o seu próprio caixa!', 403);
            return;
        }

        $model->excluir($id);
        $this->text('Excluído com Sucesso');
    }
}
