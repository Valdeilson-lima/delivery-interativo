<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ConfiguracaoSistema
{
    public const TIPOS_CHAVE_PIX = ['CNPJ', 'CPF', 'Código', 'Telefone', 'Email'];

    /**
     * Retorna as configurações do sistema armazenadas no PostgreSQL,
     * criando o registro padrão caso a tabela esteja vazia.
     *
     * @return array<string, mixed>
     */
    public function obter(): array
    {
        $pdo = Database::connection();

        $stmt = $pdo->query('SELECT * FROM config ORDER BY id ASC LIMIT 1');
        $row = $stmt->fetch();

        if (!is_array($row)) {
            $insert = $pdo->prepare(
                'INSERT INTO config (
                    nome_sistema,
                    email_sistema,
                    telefone_sistema,
                    telefone_fixo,
                    endereco_sistema,
                    instagram_sistema,
                    tipo_rel,
                    tipo_miniatura,
                    status_whatsapp,
                    previsao_entrega,
                    horario_abertura,
                    horario_fechamento,
                    texto_fechamento_horario,
                    status_estabelecimento,
                    texto_fechamento,
                    logo_sistema,
                    favicon_sistema,
                    logo_rel,
                    tempo_atualizar,
                    tipo_chave,
                    chave_pix,
                    cnpj,
                    dias_apagar,
                    impressao_automatica,
                    fonte_comprovante,
                    banner_rotativo,
                    token,
                    instancia,
                    ativo,
                    pedido_minimo,
                    mostrar_aberto,
                    entrega_distancia,
                    chave_api_maps,
                    latitude_rest,
                    longitude_rest,
                    distancia_entrega_km,
                    valor_km,
                    mais_sabores,
                    seletor_api,
                    abrir_comprovante,
                    comissao_garcon,
                    couvert
                ) VALUES (
                    :nome_sistema,
                    :email_sistema,
                    :telefone_sistema,
                    :telefone_fixo,
                    :endereco_sistema,
                    :instagram_sistema,
                    :tipo_rel,
                    :tipo_miniatura,
                    :status_whatsapp,
                    :previsao_entrega,
                    :horario_abertura,
                    :horario_fechamento,
                    :texto_fechamento_horario,
                    :status_estabelecimento,
                    :texto_fechamento,
                    :logo_sistema,
                    :favicon_sistema,
                    :logo_rel,
                    :tempo_atualizar,
                    :tipo_chave,
                    :chave_pix,
                    :cnpj,
                    :dias_apagar,
                    :impressao_automatica,
                    :fonte_comprovante,
                    :banner_rotativo,
                    :token,
                    :instancia,
                    :ativo,
                    :pedido_minimo,
                    :mostrar_aberto,
                    :entrega_distancia,
                    :chave_api_maps,
                    :latitude_rest,
                    :longitude_rest,
                    :distancia_entrega_km,
                    :valor_km,
                    :mais_sabores,
                    :seletor_api,
                    :abrir_comprovante,
                    :comissao_garcon,
                    :couvert
                )'
            );

            $insert->execute([
                ':nome_sistema' => 'Delivery Interativo',
                ':email_sistema' => 'contato@hugocursos.com.br',
                ':telefone_sistema' => '(31) 97527-5084',
                ':telefone_fixo' => '',
                ':endereco_sistema' => '',
                ':instagram_sistema' => '',
                ':tipo_rel' => 'PDF',
                ':tipo_miniatura' => 'Cores',
                ':status_whatsapp' => 'Sim',
                ':previsao_entrega' => 60,
                ':horario_abertura' => '18:00:00',
                ':horario_fechamento' => '00:00:00',
                ':texto_fechamento_horario' => '',
                ':status_estabelecimento' => 'Aberto',
                ':texto_fechamento' => '',
                ':logo_sistema' => 'logo.png',
                ':favicon_sistema' => 'favicon.png',
                ':logo_rel' => 'logo_rel.jpg',
                ':tempo_atualizar' => 30,
                ':tipo_chave' => 'CNPJ',
                ':chave_pix' => '',
                ':cnpj' => '',
                ':dias_apagar' => 30,
                ':impressao_automatica' => 'Não',
                ':fonte_comprovante' => 11,
                ':banner_rotativo' => 'Sim',
                ':token' => '',
                ':instancia' => '',
                ':ativo' => 'Sim',
                ':pedido_minimo' => 0.00,
                ':mostrar_aberto' => 'Sim',
                ':entrega_distancia' => 'Não',
                ':chave_api_maps' => '',
                ':latitude_rest' => '',
                ':longitude_rest' => '',
                ':distancia_entrega_km' => 0,
                ':valor_km' => 0,
                ':mais_sabores' => 'Média',
                ':seletor_api' => 'menuia',
                ':abrir_comprovante' => 'Não',
                ':comissao_garcon' => 10,
                ':couvert' => 0.00,
            ]);

            $stmt = $pdo->query('SELECT * FROM config ORDER BY id ASC LIMIT 1');
            $row = $stmt->fetch() ?: [];
        }

        return $this->normalizar($row);
    }

    /**
     * Atualiza as configurações do sistema no PostgreSQL.
     *
     * @param array<string, mixed> $dados
     */
    public function atualizar(array $dados): void
    {
        $atual = $this->obter();
        $pdo = Database::connection();

        $abertura = trim((string) ($dados['horario_abertura'] ?? ''));
        $fechamento = trim((string) ($dados['horario_fechamento'] ?? ''));

        $stmt = $pdo->prepare(
            'UPDATE config SET
                nome_sistema = :nome_sistema,
                email_sistema = :email_sistema,
                telefone_sistema = :telefone_sistema,
                telefone_fixo = :telefone_fixo,
                endereco_sistema = :endereco_sistema,
                instagram_sistema = :instagram_sistema,
                tipo_rel = :tipo_rel,
                tipo_miniatura = :tipo_miniatura,
                status_whatsapp = :status_whatsapp,
                previsao_entrega = :previsao_entrega,
                horario_abertura = :horario_abertura,
                horario_fechamento = :horario_fechamento,
                texto_fechamento_horario = :texto_fechamento_horario,
                status_estabelecimento = :status_estabelecimento,
                texto_fechamento = :texto_fechamento,
                logo_sistema = :logo_sistema,
                favicon_sistema = :favicon_sistema,
                logo_rel = :logo_rel,
                tempo_atualizar = :tempo_atualizar,
                tipo_chave = :tipo_chave,
                chave_pix = :chave_pix,
                cnpj = :cnpj,
                dias_apagar = :dias_apagar,
                impressao_automatica = :impressao_automatica,
                fonte_comprovante = :fonte_comprovante,
                banner_rotativo = :banner_rotativo,
                token = :token,
                instancia = :instancia,
                pedido_minimo = :pedido_minimo,
                mostrar_aberto = :mostrar_aberto,
                entrega_distancia = :entrega_distancia,
                chave_api_maps = :chave_api_maps,
                latitude_rest = :latitude_rest,
                longitude_rest = :longitude_rest,
                distancia_entrega_km = :distancia_entrega_km,
                valor_km = :valor_km,
                mais_sabores = :mais_sabores,
                seletor_api = :seletor_api,
                abrir_comprovante = :abrir_comprovante,
                comissao_garcon = :comissao_garcon,
                couvert = :couvert,
                abertura_caixa = :abertura_caixa,
                multa_atraso = :multa_atraso,
                juros_atraso = :juros_atraso,
                marca_dagua = :marca_dagua,
                assinatura_recibo = :assinatura_recibo,
                mostrar_acessos = :mostrar_acessos,
                mensagem_auto = :mensagem_auto,
                entrar_automatico = :entrar_automatico,
                mostrar_preloader = :mostrar_preloader,
                ocultar_mobile = :ocultar_mobile,
                api_merc = :api_merc
            WHERE id = :id'
        );

        $tempoAtualizar = max(5, (int) ($dados['tempo_atualizar'] ?? $atual['tempo_atualizar']));
        $diasApagar = max(1, (int) ($dados['dias_apagar'] ?? $atual['dias_apagar']));
        $fonteComprovante = max(8, (int) ($dados['fonte_comprovante'] ?? $atual['fonte_comprovante']));
        $impressaoRaw = (string) ($dados['impressao_automatica'] ?? $atual['impressao_automatica']);
        $impressaoAuto = in_array($impressaoRaw, ['Sim', 'Site', 'Não'], true) ? $impressaoRaw : 'Não';
        $bannerRotativo = (($dados['banner_rotativo'] ?? $atual['banner_rotativo']) === 'Não') ? 'Não' : 'Sim';
        $cnpjValor = trim((string) ($dados['cnpj'] ?? $dados['cnpj_sistema'] ?? $atual['cnpj_sistema']));
        $pedidoMinimoRaw = str_replace(',', '.', trim((string) ($dados['pedido_minimo'] ?? $atual['pedido_minimo'])));
        $pedidoMinimo = max(0.0, (float) $pedidoMinimoRaw);
        $mostrarAberto = (($dados['mostrar_aberto'] ?? $atual['mostrar_aberto']) === 'Não') ? 'Não' : 'Sim';
        $entregaDistancia = (($dados['entrega_distancia'] ?? $atual['entrega_distancia']) === 'Sim') ? 'Sim' : 'Não';
        $distanciaEntregaKm = max(0, (int) ($dados['distancia_entrega_km'] ?? $atual['distancia_entrega_km']));
        $valorKm = max(0, (int) ($dados['valor_km'] ?? $atual['valor_km']));
        $maisSaboresRaw = trim((string) ($dados['mais_sabores'] ?? $atual['mais_sabores']));
        $maisSabores = $maisSaboresRaw === 'Maior Valor' ? 'Maior Valor' : 'Média';
        $seletorApiRaw = trim((string) ($dados['seletor_api'] ?? $atual['seletor_api']));
        $seletorApi = in_array($seletorApiRaw, ['menuia', 'wm', 'newtek'], true) ? $seletorApiRaw : 'menuia';
        $abrirComprovante = (($dados['abrir_comprovante'] ?? $atual['abrir_comprovante']) === 'Sim') ? 'Sim' : 'Não';
        $comissaoGarcon = max(0, (int) ($dados['comissao_garcon'] ?? $atual['comissao_garcon']));
        $couvertRaw = str_replace(',', '.', trim((string) ($dados['couvert'] ?? $atual['couvert'])));
        $couvert = max(0.0, round((float) $couvertRaw, 2));
        $aberturaCaixa = (($dados['abertura_caixa'] ?? $atual['abertura_caixa']) === 'Sim') ? 'Sim' : 'Não';
        $multaAtrasoRaw = str_replace(',', '.', trim((string) ($dados['multa_atraso'] ?? $atual['multa_atraso'])));
        $multaAtraso = max(0.0, round((float) $multaAtrasoRaw, 2));
        $jurosAtrasoRaw = str_replace(',', '.', trim((string) ($dados['juros_atraso'] ?? $atual['juros_atraso'])));
        $jurosAtraso = max(0.0, round((float) $jurosAtrasoRaw, 2));
        $marcaDagua = (($dados['marca_dagua'] ?? $atual['marca_dagua']) === 'Não') ? 'Não' : 'Sim';
        $assinaturaRecibo = (($dados['assinatura_recibo'] ?? $atual['assinatura_recibo']) === 'Sim') ? 'Sim' : 'Não';
        $mostrarAcessos = (($dados['mostrar_acessos'] ?? $atual['mostrar_acessos']) === 'Não') ? 'Não' : 'Sim';
        $mensagemAuto = (($dados['mensagem_auto'] ?? $atual['mensagem_auto']) === 'Sim') ? 'Sim' : 'Não';
        $entrarAuto = (($dados['entrar_automatico'] ?? $atual['entrar_automatico']) === 'Sim') ? 'Sim' : 'Não';
        $mostrarPreloader = (($dados['mostrar_preloader'] ?? $atual['mostrar_preloader']) === 'Sim') ? 'Sim' : 'Não';
        $ocultarMobile = (($dados['ocultar_mobile'] ?? $atual['ocultar_mobile']) === 'Sim') ? 'Sim' : 'Não';
        $apiMerc = trim((string) ($dados['api_merc'] ?? $atual['api_merc']));

        $stmt->execute([
            ':nome_sistema' => (string) ($dados['nome_sistema'] ?? $atual['nome_sistema']),
            ':email_sistema' => (string) ($dados['email_sistema'] ?? $atual['email_sistema']),
            ':telefone_sistema' => (string) ($dados['telefone_sistema'] ?? $atual['telefone_sistema']),
            ':telefone_fixo' => (string) ($dados['telefone_fixo'] ?? ''),
            ':endereco_sistema' => (string) ($dados['endereco_sistema'] ?? ''),
            ':instagram_sistema' => (string) ($dados['instagram_sistema'] ?? ''),
            ':tipo_rel' => (string) ($dados['tipo_rel'] ?? $atual['tipo_rel']),
            ':tipo_miniatura' => (string) ($dados['tipo_miniatura'] ?? $atual['tipo_miniatura']),
            ':status_whatsapp' => (string) ($dados['status_whatsapp'] ?? $atual['status_whatsapp']),
            ':previsao_entrega' => (int) ($dados['previsao_entrega'] ?? $atual['previsao_entrega']),
            ':horario_abertura' => $abertura !== '' ? $abertura : (string) $atual['horario_abertura'],
            ':horario_fechamento' => $fechamento !== '' ? $fechamento : (string) $atual['horario_fechamento'],
            ':texto_fechamento_horario' => (string) ($dados['texto_fechamento_horario'] ?? ''),
            ':status_estabelecimento' => (string) ($dados['status_estabelecimento'] ?? $atual['status_estabelecimento']),
            ':texto_fechamento' => (string) ($dados['texto_fechamento'] ?? ''),
            ':logo_sistema' => (string) ($dados['logo_sistema'] ?? $atual['logo_sistema']),
            ':favicon_sistema' => (string) ($dados['favicon_sistema'] ?? $atual['favicon_sistema']),
            ':logo_rel' => (string) ($dados['logo_rel'] ?? $atual['logo_rel']),
            ':tempo_atualizar' => $tempoAtualizar,
            ':tipo_chave' => in_array((string) ($dados['tipo_chave'] ?? ''), self::TIPOS_CHAVE_PIX, true)
                ? (string) $dados['tipo_chave']
                : (string) $atual['tipo_chave'],
            ':chave_pix' => trim((string) ($dados['chave_pix'] ?? $atual['chave_pix'])),
            ':cnpj' => $cnpjValor,
            ':dias_apagar' => $diasApagar,
            ':impressao_automatica' => $impressaoAuto,
            ':fonte_comprovante' => $fonteComprovante,
            ':banner_rotativo' => $bannerRotativo,
            ':token' => trim((string) ($dados['token'] ?? $atual['token'])),
            ':instancia' => trim((string) ($dados['instancia'] ?? $atual['instancia'])),
            ':pedido_minimo' => round($pedidoMinimo, 2),
            ':mostrar_aberto' => $mostrarAberto,
            ':entrega_distancia' => $entregaDistancia,
            ':chave_api_maps' => trim((string) ($dados['chave_api_maps'] ?? $atual['chave_api_maps'])),
            ':latitude_rest' => trim((string) ($dados['latitude_rest'] ?? $atual['latitude_rest'])),
            ':longitude_rest' => trim((string) ($dados['longitude_rest'] ?? $atual['longitude_rest'])),
            ':distancia_entrega_km' => $distanciaEntregaKm,
            ':valor_km' => $valorKm,
            ':mais_sabores' => $maisSabores,
            ':seletor_api' => $seletorApi,
            ':abrir_comprovante' => $abrirComprovante,
            ':comissao_garcon' => $comissaoGarcon,
            ':couvert' => $couvert,
            ':abertura_caixa' => $aberturaCaixa,
            ':multa_atraso' => $multaAtraso,
            ':juros_atraso' => $jurosAtraso,
            ':marca_dagua' => $marcaDagua,
            ':assinatura_recibo' => $assinaturaRecibo,
            ':mostrar_acessos' => $mostrarAcessos,
            ':mensagem_auto' => $mensagemAuto,
            ':entrar_automatico' => $entrarAuto,
            ':mostrar_preloader' => $mostrarPreloader,
            ':ocultar_mobile' => $ocultarMobile,
            ':api_merc' => $apiMerc,
            ':id' => (int) $atual['id'],
        ]);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalizar(array $row): array
    {
        $telefone = (string) ($row['telefone_sistema'] ?? '(31) 97527-5084');
        $whatsappDigits = preg_replace('/[ ()-]+/', '', $telefone) ?? '';

        return [
            'id' => (int) ($row['id'] ?? 1),
            'nome_sistema' => (string) ($row['nome_sistema'] ?? 'Delivery Interativo'),
            'email_sistema' => (string) ($row['email_sistema'] ?? 'contato@hugocursos.com.br'),
            'telefone_sistema' => $telefone,
            'whatsapp_sistema' => '55' . $whatsappDigits,
            'telefone_fixo' => (string) ($row['telefone_fixo'] ?? ''),
            'endereco_sistema' => (string) ($row['endereco_sistema'] ?? ''),
            'instagram_sistema' => (string) ($row['instagram_sistema'] ?? ''),
            'tipo_rel' => (string) ($row['tipo_rel'] ?? 'PDF'),
            'tipo_miniatura' => (string) ($row['tipo_miniatura'] ?? 'Cores'),
            'status_whatsapp' => (string) ($row['status_whatsapp'] ?? 'Sim'),
            'previsao_entrega' => (int) ($row['previsao_entrega'] ?? 60),
            'horario_abertura' => (string) ($row['horario_abertura'] ?? '18:00:00'),
            'horario_fechamento' => (string) ($row['horario_fechamento'] ?? '00:00:00'),
            'texto_fechamento_horario' => (string) ($row['texto_fechamento_horario'] ?? ''),
            'status_estabelecimento' => (string) ($row['status_estabelecimento'] ?? 'Aberto'),
            'texto_fechamento' => (string) ($row['texto_fechamento'] ?? ''),
            'logo_sistema' => (string) ($row['logo_sistema'] ?? 'logo.png'),
            'favicon_sistema' => (string) ($row['favicon_sistema'] ?? 'favicon.png'),
            'logo_rel' => (string) ($row['logo_rel'] ?? 'logo_rel.jpg'),
            'tempo_atualizar' => max(5, (int) ($row['tempo_atualizar'] ?? 30)),
            'tipo_chave' => (string) ($row['tipo_chave'] ?? 'CNPJ'),
            'chave_pix' => (string) ($row['chave_pix'] ?? ''),
            'cnpj_sistema' => (string) ($row['cnpj'] ?? ''),
            'dias_apagar' => max(1, (int) ($row['dias_apagar'] ?? 30)),
            'impressao_automatica' => (string) ($row['impressao_automatica'] ?? 'Não'),
            'fonte_comprovante' => max(8, (int) ($row['fonte_comprovante'] ?? 11)),
            'banner_rotativo' => (string) ($row['banner_rotativo'] ?? 'Sim'),
            'token' => (string) ($row['token'] ?? ''),
            'instancia' => (string) ($row['instancia'] ?? ''),
            'ativo' => array_key_exists('ativo', $row) ? (string) ($row['ativo'] ?? '') : 'Sim',
            'pedido_minimo' => round((float) ($row['pedido_minimo'] ?? 0), 2),
            'mostrar_aberto' => (string) ($row['mostrar_aberto'] ?? 'Sim'),
            'entrega_distancia' => (string) ($row['entrega_distancia'] ?? 'Não'),
            'chave_api_maps' => (string) ($row['chave_api_maps'] ?? ''),
            'latitude_rest' => (string) ($row['latitude_rest'] ?? ''),
            'longitude_rest' => (string) ($row['longitude_rest'] ?? ''),
            'distancia_entrega_km' => max(0, (int) ($row['distancia_entrega_km'] ?? 0)),
            'valor_km' => max(0, (int) ($row['valor_km'] ?? 0)),
            'mais_sabores' => (string) ($row['mais_sabores'] ?? 'Média'),
            'seletor_api' => (string) ($row['seletor_api'] ?? 'menuia'),
            'abrir_comprovante' => (string) ($row['abrir_comprovante'] ?? 'Não'),
            'comissao_garcon' => max(0, (int) ($row['comissao_garcon'] ?? 10)),
            'couvert' => round((float) ($row['couvert'] ?? 0), 2),
            'abertura_caixa' => (string) ($row['abertura_caixa'] ?? 'Não'),
            'multa_atraso' => round((float) ($row['multa_atraso'] ?? 0), 2),
            'juros_atraso' => round((float) ($row['juros_atraso'] ?? 0), 2),
            'marca_dagua' => (string) ($row['marca_dagua'] ?? 'Sim'),
            'assinatura_recibo' => (string) ($row['assinatura_recibo'] ?? 'Não'),
            'mostrar_acessos' => (string) ($row['mostrar_acessos'] ?? 'Sim'),
            'mensagem_auto' => (string) ($row['mensagem_auto'] ?? 'Não'),
            'entrar_automatico' => (string) ($row['entrar_automatico'] ?? 'Não'),
            'mostrar_preloader' => (string) ($row['mostrar_preloader'] ?? 'Não'),
            'ocultar_mobile' => (string) ($row['ocultar_mobile'] ?? 'Não'),
            'api_merc' => (string) ($row['api_merc'] ?? ''),
        ];
    }
}
