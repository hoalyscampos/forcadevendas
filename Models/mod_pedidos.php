<?php
/**
 * /models/mod_pedidos.php
 * Model de Pedidos - CORRIGIDO para usar sessão do representante
 */

require_once 'Config/con_database.php';

class PedidosModel {
    
 public function buscarPedidos($dataInicio = null, $dataFim = null, $clienteId = null, $vendedorId = null, $pagina = 1, $limite = 15, $statusFiltro = null) { // ✅ ADICIONAR PARÂMETRO
    try {
        $db = getDatabase();
        
        // VALIDAÇÃO: Verificar se as variáveis de sessão estão definidas
        if (empty($_SESSION['FC_empresa'])) {
            throw new Exception('Sessão inválida: empresa não definida');
        }
        
        if (empty($_SESSION['SS_cod_repres'])) {
            throw new Exception('Sessão inválida: representante não definido');
        }
        
        $codRepresentante = $_SESSION['SS_cod_repres'];
        $codEmpresa = $_SESSION['FC_empresa'];
        
        // Log para debug
        error_log("Busca pedidos - Representante: {$codRepresentante}, Empresa: {$codEmpresa}");
        
        $sql = "select
            case
                when a.cod_pessoa = cfg.cod_pessoa_consumidor
                then substring(a.nome_consumidor from 1 for 40)
                else substring(b.nome from 1 for 40)
            end nomecliente,
            a.obs,
            1 cod_tipo_operacao,
            'AA' serie,
            a.data_criou,
            a.nr_pedido,
            a.cod_empresa,
            a.cod_cota_situac,
            e.cod_cond_pgto,
            a.cod_pessoa_repre,
            a.cod_pessoa_transp,
            a.nro_ped_venda,
            a.nome_consumidor,
            b.numero_princ,
            b.fantasia,
            b.fone_princ,
            ci.descricao cidade,
            l.descricao endereco,
            ba.descricao bairro,
            (select nome from pessoas where cod_pessoa = a.cod_pessoa_repre) nomevend,
            b.nome,
            a.cod_pessoa,
            a.dt_emissao,
            a.total_pedido,
            a.hora_emissao,
            a.local_id,
            a.usuario_criou,
            a.reservou,
            a.quem_aprovou,
            a.data_aprovacao,
            CASE 
    WHEN a.compra_venda = 'A' THEN 'Aguardando LIBERAÇÃO'
    ELSE c.descricao 
END as situacao,
a.compra_venda as status_compra_venda,
            d.nome nomerep,
            e.descricao condicao,
            e.qtd_parcs qtdparc,
            coalesce(a.cod_espera, 0) seq,
            e.dias_prim_parc diasprim,
            b.associado mobile,
            b.negativado bloqueado,
            e.dias_intervalo_parc intervalo,
            e.acrescimo acresccond,
            e.desconto desccond
        from
            pedidos_cab a
        left outer join
            cotacao_situacao c on (a.cod_cota_situac = c.cod_cota_situac)
        left outer join
            representante_fornecedor d on (a.cod_rep_forn = d.cod_rep_forn)
        left outer join
            condicao_pgto e on (a.cod_cond_pgto = e.cod_cond_pgto), cfg_geral cfg, pessoas b
        left outer join
            cidades ci on ci.cod_cidades = b.cod_cid_princ
        left outer join
            logradouros l on l.cod_logradouro = b.cod_logradouro_princ
        left outer join
            bairros ba on ba.cod_bairro = b.cod_bairro_princ
        where
            a.cod_empresa = ? and            
            a.dt_emissao >= ? and
            a.dt_emissao <= ? and
            a.cod_pessoa_repre = ? and
            a.cod_empresa = cfg.cod_empresa and
            a.cod_pessoa = b.cod_pessoa";
        
        $params = [
            $codEmpresa,
            $dataInicio ?: date('Y-m-d'),
            $dataFim ?: date('Y-m-d'),
            $codRepresentante
        ];

        
        // Adicionar filtro por cliente se fornecido
        if ($clienteId) {
            $sql .= " and a.cod_pessoa = ?";
            $params[] = $clienteId;
        }
		
		// ✅ ADICIONAR FILTRO DE STATUS
		if ($statusFiltro) {
			$sql .= " and a.compra_venda = ?";
			$params[] = $statusFiltro;
			error_log("=== FILTRO STATUS DEBUG ===");
			error_log("Status filtro recebido: " . $statusFiltro);
			
			// ✅ ADICIONAR ESTAS LINHAS TAMBÉM NO IF:
			error_log("StatusFiltro recebido no model: " . var_export($statusFiltro, true));
			error_log("Tipo do statusFiltro: " . gettype($statusFiltro));
			
			error_log("SQL antes do status: " . $sql);
			error_log("Params antes do status: " . print_r($params, true));
		} else {
			error_log("=== DEBUG PARÂMETRO NO MODEL ===");
			error_log("StatusFiltro recebido no model: " . var_export($statusFiltro, true));
			error_log("Tipo do statusFiltro: " . gettype($statusFiltro));
			error_log("=== FIM DEBUG MODEL ===");
			
			error_log("=== SEM FILTRO STATUS ===");
			error_log("StatusFiltro está vazio ou null");
		}
        
        $sql .= " order by a.dt_emissao desc, a.nr_pedido desc";
        
        // Aplicar paginação
        if ($limite > 0) {
            $offset = ($pagina - 1) * $limite;
            $sql .= " rows " . ($offset + 1) . " to " . ($offset + $limite);
        }
        
        $pedidos = $db->select($sql, $params);
        
// Formatar dados para o frontend
foreach ($pedidos as &$pedido) {
    $pedido['TOTAL_FORMATADO'] = 'R$ ' . number_format($pedido['TOTAL_PEDIDO'], 2, ',', '.');
    $pedido['DATA_FORMATADA'] = date('d/m/Y', strtotime($pedido['DT_EMISSAO']));
    $pedido['HORA_FORMATADA'] = $pedido['HORA_EMISSAO'] ? date('H:i', strtotime($pedido['HORA_EMISSAO'])) : '';
    $pedido['SITUACAO_COR'] = $this->obterCorSituacao($pedido['COD_COTA_SITUAC'], $pedido['STATUS_COMPRA_VENDA']);
    
    // DEBUG TEMPORÁRIO
    error_log("PEDIDO {$pedido['NR_PEDIDO']}: COD_COTA_SITUAC={$pedido['COD_COTA_SITUAC']}, STATUS_COMPRA_VENDA={$pedido['STATUS_COMPRA_VENDA']}, SITUACAO_COR={$pedido['SITUACAO_COR']}");
}
        
        return $pedidos;
        
    } catch (Exception $e) {
        error_log("Erro ao buscar pedidos: " . $e->getMessage());
        throw $e; // Re-lançar a exceção para que seja tratada adequadamente
    }
}

    
public function obterDetalhesPedido($nrPedido, $codEmpresa = null) {
    try {
        $db = getDatabase();
        
        // VALIDAÇÃO: Verificar se as variáveis de sessão estão definidas
        if (empty($_SESSION['FC_empresa'])) {
            error_log("ERRO: FC_empresa não definida na sessão");
            throw new Exception('Sessão inválida: empresa não definida');
        }
        
        if (empty($_SESSION['SS_cod_repres'])) {
            error_log("ERRO: SS_cod_repres não definida na sessão");
            error_log("Sessão atual: " . print_r($_SESSION, true));
            throw new Exception('Sessão inválida: representante não definido');
        }
        
        $codEmpresa = $codEmpresa ?: $_SESSION['FC_empresa'];
        $codRepresentante = $_SESSION['SS_cod_repres'];
        
        // Log para debug
        error_log("=== DETALHES PEDIDO ===");
        error_log("NR_PEDIDO: {$nrPedido}");
        error_log("COD_EMPRESA: {$codEmpresa}");
        error_log("COD_REPRESENTANTE: {$codRepresentante}");
        
        // Buscar dados do cabeçalho do pedido COM FILTRO POR REPRESENTANTE
        $sqlCab = "select
            a.nr_pedido,
            a.dt_emissao,
            a.hora_emissao,
            a.total_pedido,
            a.cod_pessoa,
            a.obs,
            a.cod_cota_situac,
            a.cod_cond_pgto,
            a.usuario_criou,
            case
                when a.cod_pessoa = cfg.cod_pessoa_consumidor
                then a.nome_consumidor
                else b.nome
            end nome_cliente,
            b.fantasia,
            b.fone_princ,
            b.numero_princ,
            ci.descricao cidade,
            l.descricao endereco,
            ba.descricao bairro,
            c.descricao situacao,
            e.descricao condicao_pgto,
            e.qtd_parcs,
            (select nome from pessoas where cod_pessoa = a.cod_pessoa_repre) vendedor
        from
            pedidos_cab a
        left outer join pessoas b on a.cod_pessoa = b.cod_pessoa
        left outer join cotacao_situacao c on a.cod_cota_situac = c.cod_cota_situac
        left outer join condicao_pgto e on a.cod_cond_pgto = e.cod_cond_pgto
        left outer join cidades ci on ci.cod_cidades = b.cod_cid_princ
        left outer join logradouros l on l.cod_logradouro = b.cod_logradouro_princ
        left outer join bairros ba on ba.cod_bairro = b.cod_bairro_princ,
        cfg_geral cfg
        where
            a.nr_pedido = ? and
            a.cod_empresa = ? and
            a.cod_pessoa_repre = ? and
            a.cod_empresa = cfg.cod_empresa";
        
        $cabecalho = $db->selectOne($sqlCab, [$nrPedido, $codEmpresa, $codRepresentante]);
        
        if (!$cabecalho) {
            error_log("Pedido não encontrado: NR_PEDIDO={$nrPedido}, COD_EMPRESA={$codEmpresa}, COD_REPRES={$codRepresentante}");
            
            // Verificar se pedido existe sem filtro de representante (para debug)
            $sqlDebug = "select nr_pedido, cod_pessoa_repre from pedidos_cab where nr_pedido = ? and cod_empresa = ?";
            $pedidoDebug = $db->selectOne($sqlDebug, [$nrPedido, $codEmpresa]);
            
            if ($pedidoDebug) {
                error_log("PEDIDO EXISTE mas pertence ao representante: " . $pedidoDebug['COD_PESSOA_REPRE']);
                throw new Exception('Pedido não pertence ao usuário atual');
            } else {
                error_log("PEDIDO NÃO EXISTE no sistema");
                throw new Exception('Pedido não encontrado no sistema');
            }
        }
        
        // Buscar itens do pedido - CAMPOS CORRETOS sem CODIGO_BARRAS
        $sqlItens = "select
            pi.cod_item,
            pi.seq,
            pi.qtd,
            pi.preco as preco_unit,
            coalesce(pi.vlr_total, (pi.qtd * pi.preco)) as preco_total,
            pi.desconto,
            pi.vlr_desconto,
            pi.descricao_geral,
            i.descricao,
            i.cod_unidade,
            coalesce(u.descricao, i.cod_unidade) as unidade
        from
            pedidos_itens pi
        inner join itens i on pi.cod_item = i.cod_item
        left join unidades u on i.cod_unidade = u.cod_unidade
        where
            pi.nr_pedido = ? and
            pi.cod_empresa = ?
        order by pi.seq";
        
        $itens = $db->select($sqlItens, [$nrPedido, $codEmpresa]);
        
        // Buscar parcelas do pedido para mostrar condição de pagamento detalhada
        $sqlParcs = "select
            parc,
            valor,
            vencimento,
            cod_forma_pgto
        from
            pedidos_parcs
        where
            nr_pedido = ? and
            cod_empresa = ?
        order by parc";
        
        $parcelas = $db->select($sqlParcs, [$nrPedido, $codEmpresa]);
        
        // Formatar dados do cabeçalho
        $cabecalho['DATA_FORMATADA'] = date('d/m/Y', strtotime($cabecalho['DT_EMISSAO']));
        $cabecalho['HORA_FORMATADA'] = $cabecalho['HORA_EMISSAO'] ? date('H:i:s', strtotime($cabecalho['HORA_EMISSAO'])) : '';
        $cabecalho['TOTAL_FORMATADO'] = 'R$ ' . number_format($cabecalho['TOTAL_PEDIDO'], 2, ',', '.');
        
        // Formatar dados dos itens
        foreach ($itens as &$item) {
            $item['QTD_FORMATADA'] = number_format($item['QTD'], 2, ',', '.');
            $item['PRECO_UNIT_FORMATADO'] = 'R$ ' . number_format($item['PRECO_UNIT'], 2, ',', '.');
            $item['PRECO_TOTAL_FORMATADO'] = 'R$ ' . number_format($item['PRECO_TOTAL'], 2, ',', '.');
            
            // Usar descrição específica se existir, senão usar descrição do item
            $item['DESCRICAO_FINAL'] = !empty($item['DESCRICAO_GERAL']) ? $item['DESCRICAO_GERAL'] : $item['DESCRICAO'];
            
            // Garantir que sempre tenha uma unidade
            if (empty($item['UNIDADE'])) {
                $item['UNIDADE'] = $item['COD_UNIDADE'] ?: 'UN';
            }
        }
        
        // Formatar dados das parcelas
        foreach ($parcelas as &$parcela) {
            $parcela['VALOR_FORMATADO'] = 'R$ ' . number_format($parcela['VALOR'], 2, ',', '.');
            $parcela['VENCIMENTO_FORMATADO'] = date('d/m/Y', strtotime($parcela['VENCIMENTO']));
        }
        
        error_log("Pedido encontrado com sucesso - " . count($itens) . " itens, " . count($parcelas) . " parcelas");
        
        return [
            'cabecalho' => $cabecalho,
            'itens' => $itens,
            'parcelas' => $parcelas
        ];
        
    } catch (Exception $e) {
        error_log("Erro ao obter detalhes do pedido: " . $e->getMessage());
        return null;
    }
}
    
 public function contarPedidos($dataInicio = null, $dataFim = null, $clienteId = null, $vendedorId = null, $statusFiltro = null) {
    try {
        $db = getDatabase();
        
        // VALIDAÇÃO: Verificar se as variáveis de sessão estão definidas
        if (empty($_SESSION['FC_empresa'])) {
            throw new Exception('Sessão inválida: empresa não definida');
        }
        
        if (empty($_SESSION['SS_cod_repres'])) {
            throw new Exception('Sessão inválida: representante não definido');
        }
        
        $codRepresentante = $_SESSION['SS_cod_repres'];
        $codEmpresa = $_SESSION['FC_empresa'];
        
$sql = "select count(*) as total
        from pedidos_cab a, cfg_geral cfg, pessoas b
        where a.cod_empresa = ? and
              a.dt_emissao >= ? and
              a.dt_emissao <= ? and
              a.cod_pessoa_repre = ? and
              a.cod_empresa = cfg.cod_empresa and
              a.cod_pessoa = b.cod_pessoa";
        
        $params = [
            $codEmpresa,
            $dataInicio ?: date('Y-m-d'),
            $dataFim ?: date('Y-m-d'),
            $codRepresentante
        ];
        
        if ($clienteId) {
            $sql .= " and a.cod_pessoa = ?";
            $params[] = $clienteId;
        }
        
		// ✅ ADICIONAR FILTRO DE STATUS NO CONTADOR TAMBÉM
// ✅ ADICIONAR FILTRO DE STATUS NO CONTADOR TAMBÉM
if ($statusFiltro) {
    $sql .= " AND compra_venda = ?";
    $params[] = $statusFiltro;
    error_log("=== CONTADOR STATUS DEBUG ===");
    error_log("Status filtro no contador: " . $statusFiltro);
    error_log("SQL contador: " . $sql);
}
		
        $resultado = $db->selectOne($sql, $params);
        
        return $resultado['TOTAL'] ?? 0;
        
    } catch (Exception $e) {
        error_log("Erro ao contar pedidos: " . $e->getMessage());
        throw $e; // Re-lançar a exceção para que seja tratada adequadamente
    }
}
    
private function obterCorSituacao($codSituacao, $statusCompraVenda = 'P') {
    // Status especial para Aguardando Liberação - FUNDO VERMELHO CLARO
    if ($statusCompraVenda === 'A') {
        return '#ffeaed'; // Vermelho bem claro baseado no seu #c90a1d
    }
    
    switch ($codSituacao) {
        case 1: return '#eaf7eb'; // Verde claro baseado no #0d6e10 - Aprovado/Faturado
        case 2: return '#fffcdf'; // Amarelo claro baseado no #dec910 - Pendente
        case 3: return '#f5f1ed'; // Marrom claro baseado no #5e1d05 - Cancelado
        case 4: return '#edf5ee'; // Verde claro baseado no #246126 - Faturado
        default: return '#ffffff'; // Branco - Desconhecido
    }
}
    
    // Método necessário para o dashboard
public function obterEstatisticas($dataInicio = null, $dataFim = null) {
    try {
        // VALIDAÇÃO: Verificar se as variáveis de sessão estão definidas
        if (empty($_SESSION['FC_empresa'])) {
            throw new Exception('Sessão inválida: empresa não definida');
        }
        
        if (empty($_SESSION['SS_cod_repres'])) {
            throw new Exception('Sessão inválida: representante não definido');
        }
        
        $db = getDatabase();
        $codEmpresa = $_SESSION['FC_empresa'];
        $codRepresentante = $_SESSION['SS_cod_repres'];
        
        // Contar pedidos do mês atual
        $dataInicioMes = date('Y-m-01');
        $dataFimMes = date('Y-m-t');
        
        $sql = "select 
                    count(*) as total_pedidos,
                    coalesce(sum(a.total_pedido), 0) as valor_total
                from pedidos_cab a
                where a.cod_empresa = ? and
                      a.compra_venda = 'P' and
                      a.dt_emissao >= ? and
                      a.dt_emissao <= ? and
                      a.cod_pessoa_repre = ?";
        
        $resultado = $db->selectOne($sql, [$codEmpresa, $dataInicioMes, $dataFimMes, $codRepresentante]);
        
        $totalPedidos = $resultado['TOTAL_PEDIDOS'] ?? 0;
        $valorTotal = $resultado['VALOR_TOTAL'] ?? 0;
        
        return [
            'total_pedidos' => $totalPedidos,
            'valor_total' => $valorTotal,
            'ticket_medio' => $totalPedidos > 0 ? ($valorTotal / $totalPedidos) : 0,
            'meta_alcancada' => 75 // Valor fixo por enquanto
        ];
        
    } catch (Exception $e) {
        error_log("Erro ao obter estatísticas de pedidos: " . $e->getMessage());
        // Retornar dados padrão em caso de erro
        return [
            'total_pedidos' => 0,
            'valor_total' => 0,
            'ticket_medio' => 0,
            'meta_alcancada' => 0
        ];
    }
}
    
    // Métodos existentes do pedido atual permanecem...
    public function novo() {
        $_SESSION['pedido_atual'] = [
            'cliente' => null,
            'observacoes' => '',
            'itens' => []
        ];
        return ['success' => true];
    }
    
    public function obterPedidoAtual() {
        return $_SESSION['pedido_atual'] ?? [
            'cliente' => null,
            'observacoes' => '',
            'itens' => []
        ];
    }
    
public function salvarPedido($dadosPedido) {
    require_once 'config/con_database.php';
    
    $conn = null;
    $transacaoIniciada = false;
    
    try {
        $db = getDatabase();
        $conn = $db->connect();
        
        // Verificar se já existe uma transação ativa
        $jaTemTransacao = $conn->inTransaction();
        
        // Só iniciar transação se não houver uma ativa
        if (!$jaTemTransacao) {
            $conn->beginTransaction();
            $transacaoIniciada = true;
        }
        
        // Validar dados obrigatórios
        if (empty($dadosPedido['cliente']) || empty($dadosPedido['itens']) || count($dadosPedido['itens']) === 0) {
            throw new Exception('Dados insuficientes para salvar o pedido');
        }
        
        // Validar sessão
        if (empty($_SESSION['FC_empresa']) || empty($_SESSION['SS_cod_repres']) || empty($_SESSION['FC_usuario'])) {
            throw new Exception('Sessão inválida. Faça login novamente.');
        }
        
        // Buscar condição de pagamento se definida
        $codCondPgto = $dadosPedido['condicao_pagamento'] ?? null;
        $condicaoPagamento = null;

        
if ($codCondPgto) {
    $sqlCond = "SELECT 
                    cod_cond_pgto, 
                    qtd_parcs, 
                    dias_prim_parc, 
                    dias_intervalo_parc,
                    avista,
                    cod_forma_pgto_avista,
                    cod_forma_pgto_aprazo,
                    cod_forma_cobranca,
                    descricao
                FROM condicao_pgto 
                WHERE cod_cond_pgto = ? AND cod_empresa = ?";
    
    // DEBUG ANTES DA EXECUÇÃO
    error_log("=== DEBUG QUERY CONDIÇÃO ===");
    error_log("Código Condição: " . $codCondPgto);
    error_log("Tipo do Código: " . gettype($codCondPgto));
    error_log("Empresa Sessão: " . $_SESSION['FC_empresa']);
    error_log("Tipo da Empresa: " . gettype($_SESSION['FC_empresa']));
    error_log("Query SQL: " . $sqlCond);
    error_log("Parâmetros: [" . $codCondPgto . ", " . $_SESSION['FC_empresa'] . "]");
    
    $condicaoPagamento = $db->selectOne($sqlCond, [$codCondPgto, $_SESSION['FC_empresa']]);
    
    // DEBUG APÓS A EXECUÇÃO
    error_log("Resultado da Query: " . ($condicaoPagamento ? 'ENCONTRADO' : 'VAZIO/NULL'));
    if ($condicaoPagamento) {
        error_log("Dados encontrados: " . print_r($condicaoPagamento, true));
    } else {
        error_log("❌ QUERY RETORNOU VAZIO - Testando variações...");
        
        // Teste 1: Só por código, sem empresa
        $teste1 = $db->selectOne("SELECT * FROM condicao_pgto WHERE cod_cond_pgto = ?", [$codCondPgto]);
        error_log("Teste 1 (sem empresa): " . ($teste1 ? 'ENCONTRADO' : 'VAZIO'));
        if ($teste1) {
            error_log("Teste 1 dados: " . print_r($teste1, true));
        }
        
        // Teste 2: Com casting explícito
        $teste2 = $db->selectOne($sqlCond, [intval($codCondPgto), intval($_SESSION['FC_empresa'])]);
        error_log("Teste 2 (com intval): " . ($teste2 ? 'ENCONTRADO' : 'VAZIO'));
        if ($teste2) {
            error_log("Teste 2 dados: " . print_r($teste2, true));
        }
        
        // Teste 3: Com string explícita
        $teste3 = $db->selectOne($sqlCond, [strval($codCondPgto), strval($_SESSION['FC_empresa'])]);
        error_log("Teste 3 (com strval): " . ($teste3 ? 'ENCONTRADO' : 'VAZIO'));
        if ($teste3) {
            error_log("Teste 3 dados: " . print_r($teste3, true));
        }
        
        // Teste 4: Query direta (menos segura, só para debug)
        $sqlDireto = "SELECT * FROM condicao_pgto WHERE cod_cond_pgto = " . intval($codCondPgto) . " AND cod_empresa = " . intval($_SESSION['FC_empresa']);
        error_log("Teste 4 SQL direto: " . $sqlDireto);
        $teste4 = $db->select($sqlDireto, []);
        error_log("Teste 4 resultado: " . count($teste4) . " registros");
        if (count($teste4) > 0) {
            error_log("Teste 4 dados: " . print_r($teste4[0], true));
            // Se o teste 4 funcionar, usar os dados dele
            $condicaoPagamento = $teste4[0];
            error_log("✅ USANDO DADOS DO TESTE 4");
        }
    }
    error_log("=== FIM DEBUG QUERY ===");
    
    if (!$condicaoPagamento) {
        throw new Exception('Condição de pagamento não encontrada');
    }
    
    // DETERMINAR FORMA DE PAGAMENTO CORRETA
    $isAvista = ($condicaoPagamento['AVISTA'] === 'S') || ($condicaoPagamento['QTD_PARCS'] <= 1);
    
    if ($isAvista) {
        $condicaoPagamento['cod_forma_pgto'] = $condicaoPagamento['COD_FORMA_PGTO_AVISTA'];
    } else {
        $condicaoPagamento['cod_forma_pgto'] = $condicaoPagamento['COD_FORMA_PGTO_APRAZO'];
    }
    
    // LOG PARA DEBUG
    error_log("=== CONDIÇÃO DE PAGAMENTO ===");
    error_log("Código: " . ($condicaoPagamento['COD_COND_PGTO'] ?? ''));
    error_log("Descrição: " . ($condicaoPagamento['DESCRICAO'] ?? ''));
    error_log("É à vista: " . ($isAvista ? 'SIM' : 'NÃO'));
    error_log("Qtd Parcelas: " . ($condicaoPagamento['QTD_PARCS'] ?? ''));
    error_log("Forma PGTO Avista: " . ($condicaoPagamento['COD_FORMA_PGTO_AVISTA'] ?? ''));
    error_log("Forma PGTO A Prazo: " . ($condicaoPagamento['COD_FORMA_PGTO_APRAZO'] ?? ''));
    error_log("Forma PGTO Escolhida: " . ($condicaoPagamento['cod_forma_pgto'] ?? ''));
    error_log("=== FIM CONDIÇÃO ===");
}
        
        // Gerar números sequenciais
        $nrPedido = $this->obterProximoNumero('GNT_PEDIDOS');
        $nroPedVenda = $this->obterProximoNumero('GNT_PED_VENDA');
        
// ✅ CÁLCULO CORRETO DOS TOTAIS
        $totalProdutos = 0;
        $totalDescontoProdutos = 0;
        
        error_log("=== CALCULANDO TOTAIS ===");
        foreach ($dadosPedido['itens'] as $index => $item) {
            $quantidade = floatval($item['quantidade'] ?? 0);
            $precoUnitario = floatval($item['preco_unitario'] ?? 0);
            $desconto = floatval($item['desconto'] ?? 0);
            
            // ✅ USAR O VALOR_TOTAL JÁ CALCULADO NO FRONTEND
            $valorItemTotal = floatval($item['valor_total'] ?? ($quantidade * $precoUnitario - $desconto));
            
            $totalProdutos += $valorItemTotal;
            $totalDescontoProdutos += $desconto;
            
            error_log("Item $index: Qtd=$quantidade, Preço=$precoUnitario, Desconto=$desconto, Total=$valorItemTotal");
        }
        
        $totalPedido = $totalProdutos;
        
        error_log("Total Produtos: $totalProdutos");
        error_log("Total Desconto: $totalDescontoProdutos"); 
        error_log("Total Pedido: $totalPedido");
        error_log("=== FIM CÁLCULO TOTAIS ===");
        
        $totalPedido = $totalProdutos;
        
// ✅ USAR STATUS DINÂMICO BASEADO NA VALIDAÇÃO
$statusCompraVenda = $dadosPedido['status_compra_venda'] ?? 'P';

error_log("=== STATUS DETERMINADO ===");
error_log("Status recebido dos dados: " . ($dadosPedido['status_compra_venda'] ?? 'NÃO DEFINIDO'));
error_log("Status final para COMPRA_VENDA: " . $statusCompraVenda);
error_log("========================");

$sqlCab = "INSERT INTO PEDIDOS_CAB (
    NR_PEDIDO, COD_PESSOA, COD_EMPRESA, COMPRA_VENDA, DT_EMISSAO, DT_PREVISAO,
    COD_COTA_SITUAC, COD_COND_PGTO, OBS, NRO_PED_VENDA, NRO_ORCAMENTO,
    NRO_ORDEM_SERV, TOTAL_PEDIDO, TOTAL_PRODUTOS, COD_PESSOA_REPRE,
    NOME_CONSUMIDOR, TIPO_OS, TOTAL_DESC_PRODUTOS, USUARIO_CRIOU, LOCAL_ID
) VALUES (?, ?, ?, ?, CURRENT_DATE, CURRENT_DATE + 15, 1, ?, ?, ?, ?, 1, ?, ?, ?, ?, 0, ?, ?, 'MOBILE')";
        
$paramsCab = [
    $nrPedido,
    $dadosPedido['cliente']['COD_PESSOA'],
    $_SESSION['FC_empresa'],
    $statusCompraVenda, // ✅ ADICIONAR STATUS DINÂMICO
    $codCondPgto,
    $dadosPedido['observacoes'] ?? '',
    $nroPedVenda,
    $nroPedVenda,
    $totalPedido,
    $totalProdutos,
    $_SESSION['SS_cod_repres'],
    $dadosPedido['cliente']['NOME'],
    $totalDescontoProdutos,
    $_SESSION['FC_usuario']['COD_USUARIO'] ?? $_SESSION['FC_usuario']
];
        
        $stmt = $conn->prepare($sqlCab);
        $stmt->execute($paramsCab);
        
        // === INSERIR PEDIDOS_ITENS ===
        $seq = 1;
        foreach ($dadosPedido['itens'] as $item) {
            // Buscar custo final do item
            $sqlCusto = "SELECT custo_final FROM itens_estoque WHERE cod_item = ? AND cod_empresa = ?";
            $custoItem = $db->selectOne($sqlCusto, [$item['produto_id'], $_SESSION['FC_empresa']]);
            $custoFinal = $custoItem ? floatval($custoItem['CUSTO_FINAL']) : 0;
            
            // Buscar peso médio (limite_min_producao) do item
            $sqlPeso = "SELECT limite_min_producao FROM itens WHERE cod_item = ?";
            $pesoItem = $db->selectOne($sqlPeso, [$item['produto_id']]);
            $pesoMedio = $pesoItem ? floatval($pesoItem['LIMITE_MIN_PRODUCAO']) : 1;
            
            // Calcular quantidade ajustada (quantidade * peso médio)
            $qtdAjustada = floatval($item['quantidade']) * ($pesoMedio > 0 ? $pesoMedio : 1);
            
		$sqlItens = "INSERT INTO PEDIDOS_ITENS (
					NR_PEDIDO, COD_EMPRESA, COD_ITEM, QTD, PRECO, DESCONTO, VLR_DESCONTO,
					DESCRICAO_GERAL, SEQ, CUSTO_FINAL, PESO_MEDIO, PROMOCAO, VLR_TOTAL
				) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'N', ?)";
				
				$paramsItens = [
					$nrPedido,
					$_SESSION['FC_empresa'],
					$item['produto_id'],
					$qtdAjustada,
					floatval($item['preco_unitario']),
					floatval($item['desconto'] ?? 0),
					floatval($item['desconto'] ?? 0),
					$item['descricao'],
					$seq,
					$custoFinal,
					floatval($item['quantidade']),
					floatval($item['valor_total'] ?? 0) // ✅ NOVA LINHA
				];
            
            $stmtItens = $conn->prepare($sqlItens);
            $stmtItens->execute($paramsItens);
            
            $seq++;
        }


// === INSERIR PEDIDOS_PARCS ===
if ($condicaoPagamento && intval($condicaoPagamento['QTD_PARCS'] ?? 0) > 0) {
    error_log("=== INSERINDO PARCELAS ===");
    
    $qtdParcs = intval($condicaoPagamento['QTD_PARCS']);
    $diasPrimParc = intval($condicaoPagamento['DIAS_PRIM_PARC'] ?? 30);
    $diasIntervalo = intval($condicaoPagamento['DIAS_INTERVALO_PARC'] ?? 30);
    $codFormaPgto = $condicaoPagamento['cod_forma_pgto'];
    $codFormaCobranca = $condicaoPagamento['COD_FORMA_COBRANCA'] ?? null;
    
    // VALIDAR FORMA DE PAGAMENTO
    if (empty($codFormaPgto)) {
        error_log("AVISO: Forma de pagamento não definida para condição " . $codCondPgto);
        $codFormaPgto = '01'; // Forma padrão (dinheiro)
    }
    
    $valorParcela = $totalPedido / $qtdParcs;
    
    for ($i = 1; $i <= $qtdParcs; $i++) {
        // Calcular vencimento
        if ($i == 1) {
            $diasVenc = $diasPrimParc;
        } else {
            $diasVenc = $diasPrimParc + (($i - 1) * $diasIntervalo);
        }
        
        $dataVencimento = date('Y-m-d', strtotime("+{$diasVenc} days"));
        
        // SQL PARA PEDIDOS_PARCS
        $sqlParc = "INSERT INTO PEDIDOS_PARCS (
            NR_PEDIDO,
            COD_EMPRESA, 
            PARC,
            VENCIMENTO,
            VALOR,
            COD_FORMA_PGTO,
            COD_FORMA_COBRANCA
        ) VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $paramsParc = [
            $nrPedido,
            $_SESSION['FC_empresa'],
            $i,
            $dataVencimento,
            $valorParcela,
            $codFormaPgto,
            $codFormaCobranca
        ];
        
        error_log("Inserindo parcela $i/$qtdParcs - Venc: $dataVencimento - Valor: $valorParcela - Forma: $codFormaPgto");
        
        $stmt = $conn->prepare($sqlParc);
        $stmt->execute($paramsParc);
    }
    
    error_log("=== PARCELAS INSERIDAS COM SUCESSO ===");
} else {
    error_log("AVISO: Nenhuma parcela será gerada (condição à vista ou não definida)");
}
        
        // Confirmar transação apenas se foi iniciada aqui
        if ($transacaoIniciada) {
            $conn->commit();
        }
        
        // Limpar pedido atual da sessão
        unset($_SESSION['pedido_atual']);
        
        return [
            'success' => true,
            'nr_pedido' => $nrPedido,
            'nro_ped_venda' => $nroPedVenda,
            'total_pedido' => $totalPedido,
            'message' => 'Pedido salvo com sucesso!'
        ];
        
    } catch (Exception $e) {
        // Desfazer transação apenas se foi iniciada aqui
        if ($transacaoIniciada && $conn && $conn->inTransaction()) {
            try {
                $conn->rollback();
            } catch (Exception $rollbackError) {
                error_log("Erro no rollback: " . $rollbackError->getMessage());
            }
        }
        
        error_log("Erro ao salvar pedido: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Erro ao salvar pedido: ' . $e->getMessage()
        ];
    }
}



    
    // Métodos existentes para compatibilidade
    public function obterPedidoPorId($id) {
        // Dados fictícios para demonstração
        return [
            'ID' => $id,
            'NUMERO' => str_pad($id, 6, '0', STR_PAD_LEFT),
            'DATA_PEDIDO' => date('Y-m-d'),
            'CLIENTE_ID' => 1,
            'CLIENTE_NOME' => 'HOALYS MOURA CAMPOS',
            'VENDEDOR_ID' => $_SESSION['SS_cod_repres'] ?? 1623,
            'VENDEDOR_NOME' => $_SESSION['user_name'] ?? 'Vendedor',
            'STATUS' => 'PENDENTE',
            'VALOR_TOTAL' => 0.00,
            'OBSERVACOES' => '',
            'ITENS' => []
        ];
    }
    
    public function criarPedido($clienteId, $vendedorId, $observacoes = '') {
        // Simula criação de pedido retornando ID fictício
        $novoId = rand(1000, 9999);
        
        return [
            'success' => true,
            'pedido_id' => $novoId,
            'message' => 'Pedido criado com sucesso!'
        ];
    }
    
    public function adicionarItem($pedidoId, $produtoId, $quantidade, $precoUnitario, $desconto = 0) {
        // Simula adição de item
        return [
            'success' => true,
            'item_id' => rand(1, 1000),
            'message' => 'Item adicionado com sucesso!'
        ];
    }
    
    public function atualizarTotal($pedidoId, $valorTotal) {
        // Simula atualização do total
        return [
            'success' => true,
            'message' => 'Total atualizado com sucesso!'
        ];
    }
    
    public function finalizarPedido($pedidoId) {
        // Simula finalização do pedido
        return [
            'success' => true,
            'message' => 'Pedido finalizado com sucesso!'
        ];
    }
    
    public function obterPedidosRecentes($limite = 10) {
        // Por enquanto retorna vazio
        return [];
    }
    
    public function obterItensPedido($pedidoId) {
        // Retorna itens vazios
        return [];
    }
    
    public function calcularTotalPedido($itens) {
        $total = 0;
        
        foreach ($itens as $item) {
            $subtotal = $item['quantidade'] * $item['preco_unitario'];
            $total += $subtotal - ($item['desconto'] ?? 0);
        }
        
        return $total;
    }
	
	
private function obterProximoNumero($generatorName) {
    require_once 'config/con_database.php';
    
    try {
        // Usar uma nova conexão independente para generators
        $db = DatabaseConnection::getInstance();
        $conn = $db->connect();
        
        // Executar generator em uma consulta simples
        $sql = "SELECT GEN_ID($generatorName, 1) AS PROXIMO FROM RDB\$DATABASE";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$resultado) {
            throw new Exception("Não foi possível obter valor do generator $generatorName");
        }
        
        return intval($resultado['PROXIMO']);
        
    } catch (Exception $e) {
        error_log("Erro ao obter próximo número do generator $generatorName: " . $e->getMessage());
        throw new Exception("Erro ao gerar número sequencial: " . $e->getMessage());
    }
}
	


public function criarLiberacoesPedido($nrPedido, $restricoes, $cliente, $valorPedido) {
    try {
        require_once 'models/mod_liberacoes.php';
        $liberacoesModel = new LiberacoesModel();
        
        foreach ($restricoes as $codigoValidacao => $restricao) {
            if ($restricao['requer_liberacao']) {
                
                // ✅ USAR CAMPOS CORRETOS BASEADOS NO LOG DE VALIDAÇÃO
                $dadosLiberacao = [
                    'cod_permissao' => $codigoValidacao, // ✅ 'V0603'
                    'descricao_liberacao' => $restricao['mensagem'] ?? 'Restrição de venda', // ✅ Mensagem da validação
                    'cod_pessoa' => $cliente['COD_PESSOA'],
                    'valor_pedido' => $valorPedido,
                    'nr_pedido' => $nrPedido,
                    'cod_empresa' => $_SESSION['FC_empresa'],
                    'cod_usuario_solicitante' => $_SESSION['FC_usuario']['COD_USUARIO'], // ✅ String, não Array
                    'status' => 'A', // Aguardando Liberação
                    'observacoes' => "Pedido $nrPedido - Cliente: " . $cliente['NOME'],
                    'tipo_liberacao' => $restricao['tipo_liberacao'] ?? '2' // ✅ Tipo financeiro
                ];
                
                error_log("📝 DADOS LIBERAÇÃO: " . print_r($dadosLiberacao, true));
                
                $codSeq = $liberacoesModel->criarLiberacao($dadosLiberacao);
                error_log("✅ Liberação criada: SEQ $codSeq - Validação: $codigoValidacao");
            }
        }
        
        return true;
        
    } catch (Exception $e) {
        error_log("❌ Erro ao criar liberações: " . $e->getMessage());
        return false;
    }
}


} // ✅ Fechamento da classe
?>