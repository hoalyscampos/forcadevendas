<?php
/**
 * /controllers/con_pedidos.php
 * Controller de Pedidos - Atualizado com listagem e detalhes
 */

require_once 'Models/mod_pedidos.php';
require_once 'Models/mod_pessoas.php';
require_once 'Models/mod_produtos.php';

class PedidosController {
    private $model;
    private $pessoasModel;
    private $produtosModel;
    
    public function __construct() {
        $this->model = new PedidosModel();
        $this->pessoasModel = new PessoasModel();
        $this->produtosModel = new ProdutosModel();
    }
    
    // Método atualizado para listagem de pedidos
    public function index($dataInicio = null, $dataFim = null, $clienteId = null, $pagina = 1, $statusFiltro = null) { // ✅ ADICIONAR PARÂMETRO
        $limite = 15; // 15 pedidos por página
        
        // Usar valores padrão se não fornecidos
        $dataInicio = $dataInicio ?: date('Y-m-d');
        $dataFim = $dataFim ?: date('Y-m-d');
        
        $pedidos = $this->model->buscarPedidos($dataInicio, $dataFim, $clienteId, null, $pagina, $limite, $statusFiltro); // ✅ ADICIONAR PARÂMETRO
		$totalRegistros = $this->model->contarPedidos($dataInicio, $dataFim, $clienteId, $statusFiltro); // ✅ ADICIONAR PARÂMETRO
        $totalPaginas = ceil($totalRegistros / $limite);
        
        return [
            'pedidos' => $pedidos,
            'data_inicio' => $dataInicio,
            'data_fim' => $dataFim,
            'cliente_id' => $clienteId,
            'pagina_atual' => $pagina,
            'total_paginas' => $totalPaginas,
            'total_registros' => $totalRegistros,
            'tem_anterior' => $pagina > 1,
            'tem_proxima' => $pagina < $totalPaginas,
            'limite_por_pagina' => $limite
        ];
    }
	
public function obterCondicoesPagamento() {
    require_once 'Models/mod_condicoes.php';
    require_once 'Models/mod_empresas.php';
    
    $condicoesModel = new CondicoesModel();
    $empresasModel = new EmpresasModel();
    
    $condicoes = $condicoesModel->obterCondicoesPagamento();
    $bloqueia = $empresasModel->obterParametroBloqueiaForma();
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'condicoes' => $condicoes,
        'bloqueia_forma' => $bloqueia
    ]);
    exit;
}

public function novoJson() {
    // 🔄 LIMPEZA COMPLETA DA SESSÃO
    // Limpar pedido atual
    unset($_SESSION['pedido_atual']);
    
    // Limpar carrinho também
    unset($_SESSION['carrinho']);
    
    // Forçar criação de nova estrutura limpa
    $_SESSION['pedido_atual'] = [
        'cliente' => null,
        'observacoes' => '',
        'itens' => []
    ];
    
    // Limpar carrinho também
    $_SESSION['carrinho'] = [];
    
    // Forçar gravação da sessão
    session_write_close();
    session_start();
    
    // Log para debug
    error_log("=== NOVO PEDIDO CRIADO ===");
    error_log("Sessão limpa: " . print_r($_SESSION['pedido_atual'], true));
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Novo pedido iniciado - sessão limpa',
        'debug' => [
            'pedido_limpo' => true,
            'carrinho_limpo' => true,
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ]);
    exit;
}

public function obterPedidoAtualJson() {
    $pedidoAtual = $this->obterPedidoAtual();
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'pedido' => $pedidoAtual
    ]);
    exit;
}	
    
    // Novo método para busca via AJAX
public function buscarPedidos() {
	error_log("=== DEBUG INÍCIO DA FUNÇÃO buscarPedidos ===");
    // Limpar buffer de saída
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    try {
		$dataInicio = $_GET['data_inicio'] ?? date('Y-m-d');
		$dataFim = $_GET['data_fim'] ?? date('Y-m-d');
		$clienteId = !empty($_GET['cliente_id']) ? $_GET['cliente_id'] : null;
$statusFiltro = $_GET['status'] ?? null;
error_log("=== CONTROLLER DEBUG SIMPLES ===");
error_log("Status capturado: " . var_export($statusFiltro, true));

// ✅ ADICIONAR ESTAS LINHAS LOGO DEPOIS:
error_log("=== DEBUG CONTROLLER CAPTURA ===");
error_log("GET status no controller: " . var_export($_GET['status'] ?? 'NÃO_EXISTE', true));
error_log("StatusFiltro no controller: " . var_export($statusFiltro, true));
error_log("Vai passar para index(): " . var_export($statusFiltro, true));
error_log("=== FIM DEBUG CONTROLLER ===");
		$pagina = intval($_GET['pagina'] ?? 1);
        
        if ($pagina < 1) $pagina = 1;
        
        // VALIDAÇÃO PRÉVIA: Verificar se sessão está válida
        if (empty($_SESSION['FC_empresa']) || empty($_SESSION['SS_cod_repres'])) {
            throw new Exception('Sessão inválida. Faça login novamente.');
        }
        
        error_log("=== BUSCA PEDIDOS ===");
        error_log("Data Início: $dataInicio, Data Fim: $dataFim, Cliente: " . ($clienteId ?: 'TODOS'));
        error_log("Página: $pagina");
        error_log("Sessão - Empresa: " . $_SESSION['FC_empresa'] . ", Representante: " . $_SESSION['SS_cod_repres']);
        
        error_log("=== ANTES DE CHAMAR INDEX ===");
error_log("StatusFiltro antes do index: " . var_export($statusFiltro, true));
$resultado = $this->index($dataInicio, $dataFim, $clienteId, $pagina, $statusFiltro);
error_log("=== DEPOIS DE CHAMAR INDEX ===");
        
        error_log("Pedidos encontrados: " . count($resultado['pedidos']));
        
// Limpar buffer novamente antes do JSON
if (ob_get_level()) {
    ob_clean();
}

header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'pedidos' => $resultado['pedidos'],
            'pagina_atual' => $resultado['pagina_atual'],
            'total_paginas' => $resultado['total_paginas'],
            'total_registros' => $resultado['total_registros'],
            'tem_anterior' => $resultado['tem_anterior'],
            'tem_proxima' => $resultado['tem_proxima'],
            'filtros' => [
                'data_inicio' => $resultado['data_inicio'],
                'data_fim' => $resultado['data_fim'],
                'cliente_id' => $resultado['cliente_id']
            ]
        ]);
        exit;
        
    } catch (Exception $e) {
        error_log("Erro na busca de pedidos: " . $e->getMessage());
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Erro ao buscar pedidos: ' . $e->getMessage(),
            'pedidos' => [],
            'total_registros' => 0
        ]);
        exit;
    }
}
    
    // Novo método para obter detalhes do pedido
public function obterDetalhes() {
    try {
        $nrPedido = $_GET['nr_pedido'] ?? null;
        
        if (!$nrPedido) {
            throw new Exception('Número do pedido não informado');
        }
        
        // VALIDAÇÃO PRÉVIA: Verificar se sessão está válida
        if (empty($_SESSION['FC_empresa']) || empty($_SESSION['SS_cod_repres'])) {
            error_log("ERRO DE SESSÃO - FC_empresa: " . ($_SESSION['FC_empresa'] ?? 'VAZIO') . 
                     ", SS_cod_repres: " . ($_SESSION['SS_cod_repres'] ?? 'VAZIO'));
            throw new Exception('Sessão inválida. Faça login novamente.');
        }
        
        $detalhes = $this->model->obterDetalhesPedido($nrPedido);
        
        if (!$detalhes) {
            throw new Exception('Pedido não encontrado ou não pertence ao usuário atual');
        }
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'detalhes' => $detalhes
        ]);
        exit;
        
    } catch (Exception $e) {
        error_log("Erro ao obter detalhes do pedido: " . $e->getMessage());
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
        exit;
    }
}
    
    // Métodos existentes permanecem inalterados...
    public function buscar() {
        $dataInicio = $_GET['data_inicio'] ?? null;
        $dataFim = $_GET['data_fim'] ?? null;
        $clienteId = $_GET['cliente_id'] ?? null;
        $vendedorId = $_GET['vendedor_id'] ?? null;
        
        $pedidos = $this->model->buscarPedidos($dataInicio, $dataFim, $clienteId, $vendedorId);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'pedidos' => $pedidos,
            'total' => count($pedidos)
        ]);
        exit;
    }
    
public function novo() {
    // 🔄 LIMPEZA COMPLETA antes de criar novo
    unset($_SESSION['pedido_atual']);
    unset($_SESSION['carrinho']);
    
    // Inicializar novo pedido na sessão
    $_SESSION['pedido_atual'] = [
        'cliente' => null,
        'observacoes' => '',
        'itens' => []
    ];
    
    // Limpar carrinho também  
    $_SESSION['carrinho'] = [];
    
    return ['success' => true, 'message' => 'Novo pedido iniciado - sessão limpa'];
}
    
public function selecionarCliente() {
    // Forçar início da sessão se não estiver ativa
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
// ✅ LIMPAR BUFFER DE SAÍDA PARA EVITAR PROBLEMAS COM JSON
while (ob_get_level()) {
    ob_end_clean();
}
ob_start();
    
    error_log("=== INÍCIO selecionarCliente ===");
    error_log("Método: " . $_SERVER['REQUEST_METHOD']);
    error_log("POST dados: " . print_r($_POST, true));
    error_log("GET dados: " . print_r($_GET, true));
    
    try {
        // Verificar se os dados foram enviados
        $clienteId = null;
        if ($_POST && isset($_POST['cliente_id'])) {
            $clienteId = $_POST['cliente_id'];
        } elseif ($_GET && isset($_GET['cliente_id'])) {
            $clienteId = $_GET['cliente_id'];
        }
        
        // Validar cliente_id
        if (empty($clienteId) || !is_numeric($clienteId) || $clienteId <= 0) {
            throw new Exception('ID do cliente inválido: ' . $clienteId);
        }
        
        error_log("Cliente ID para buscar: " . $clienteId);
        
        // Garantir que o modelo de pessoas está disponível
        if (!isset($this->pessoasModel)) {
            require_once 'Models/mod_pessoas.php';
            $this->pessoasModel = new PessoasModel();
            error_log("PessoasModel instanciado");
        }
        
        // Buscar cliente no banco
        $cliente = $this->pessoasModel->obterPessoaPorId($clienteId);
        error_log("Cliente retornado do banco: " . ($cliente ? "ENCONTRADO" : "NÃO ENCONTRADO"));
        
        if (empty($cliente) || !is_array($cliente)) {
            throw new Exception('Cliente não encontrado no banco de dados para ID: ' . $clienteId);
        }
        
        // Validar dados essenciais do cliente
        if (empty($cliente['NOME']) && empty($cliente['nome'])) {
            throw new Exception('Cliente encontrado mas sem nome válido');
        }
        
        // Forçar criação da estrutura do pedido_atual
        if (!isset($_SESSION['pedido_atual'])) {
            $_SESSION['pedido_atual'] = [
                'cliente' => null,
                'observacoes' => '',
                'itens' => []
            ];
            error_log("Estrutura pedido_atual criada");
        }
        
        // Criar dados do cliente padronizados
        $clientePadronizado = [
            'COD_PESSOA' => $cliente['COD_PESSOA'] ?? $cliente['cod_pessoa'],
            'NOME' => $cliente['NOME'] ?? $cliente['nome'],
            'FANTASIA' => $cliente['FANTASIA'] ?? $cliente['fantasia'] ?? '',
            'ENDERECO' => $cliente['ENDERECO'] ?? '',
            'TELEFONE' => $cliente['TELEFONE'] ?? $cliente['FONE_PRINC'] ?? '',
            'LIMITE_CREDITO' => floatval($cliente['LIMITE_CREDITO'] ?? 0),
            'COD_COND_PADRAO' => intval($cliente['COD_COND_PADRAO'] ?? 0),
            'STATUS' => $cliente['STATUS'] ?? 'ATIVO'
        ];
        
        // Salvar cliente na sessão
        $_SESSION['pedido_atual']['cliente'] = $clientePadronizado;
        error_log("Cliente atribuído à sessão");
        
        // Forçar gravação da sessão
        session_write_close();
        session_start();
        
        // Verificar se realmente foi salvo
        $clienteSalvo = $_SESSION['pedido_atual']['cliente'] ?? null;
        error_log("Verificação pós-salvamento: " . ($clienteSalvo ? "SALVO" : "ERRO"));
        
        if (empty($clienteSalvo)) {
            throw new Exception('ERRO CRÍTICO: Cliente não foi salvo na sessão');
        }
        
        $resposta = [
            'success' => true,
            'cliente' => $cliente,
            'message' => 'Cliente selecionado e salvo na sessão com sucesso',
            'debug' => [
                'cliente_id' => $clienteId,
                'cliente_nome' => $clientePadronizado['NOME'],
                'sessao_id' => session_id(),
                'timestamp' => date('Y-m-d H:i:s')
            ]
        ];
        
        error_log("Resposta preparada com sucesso");
        error_log("=== FIM selecionarCliente (SUCESSO) ===");
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($resposta, JSON_UNESCAPED_UNICODE);
        exit;
        
    } catch (Exception $e) {
        error_log("ERRO em selecionarCliente: " . $e->getMessage());
        error_log("=== FIM selecionarCliente (ERRO) ===");
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage(),
            'debug' => [
                'post' => $_POST,
                'get' => $_GET,
                'session_id' => session_id(),
                'timestamp' => date('Y-m-d H:i:s')
            ]
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
    
    public function adicionarCarrinhoAoPedido() {
        $carrinho = $_SESSION['carrinho'] ?? [];
        
        if (!empty($carrinho)) {
            foreach ($carrinho as $item) {
                $_SESSION['pedido_atual']['itens'][] = $item;
            }
            
            // Limpar carrinho após adicionar ao pedido
            $_SESSION['carrinho'] = [];
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Produtos adicionados ao pedido',
                'total_itens' => count($_SESSION['pedido_atual']['itens'])
            ]);
            exit;
        }
        
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Carrinho vazio']);
        exit;
    }
    
	
	public function verificarSessao() {
    error_log("=== VERIFICAÇÃO SESSÃO ===");
    error_log("pedido_atual completo: " . print_r($_SESSION['pedido_atual'] ?? 'NAO_EXISTE', true));
    
    $pedido = $_SESSION['pedido_atual'] ?? [
        'cliente' => null,
        'observacoes' => '',
        'itens' => []
    ];
    
    $resultado = [
        'success' => true,
        'pedido' => $pedido,
        'debug' => [
            'tem_cliente' => !empty($pedido['cliente']),
            'total_itens' => count($pedido['itens']),
            'sessao_id' => session_id(),
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ];
    
    if (empty($pedido['cliente'])) {
        $resultado['warning'] = 'Cliente não está salvo na sessão';
    }
    
    error_log("Resultado verificação: " . print_r($resultado, true));
    error_log("=== FIM VERIFICAÇÃO SESSÃO ===");
    
    header('Content-Type: application/json');
    echo json_encode($resultado);
    exit;
}
	
	
public function salvar() {
    if ($_POST && isset($_SESSION['pedido_atual'])) {
        $pedido = $_SESSION['pedido_atual'];
        $observacoes = $_POST['observacoes'] ?? '';
        $condicaoPagamento = $_POST['condicao_pagamento'] ?? null;
        
        $pedido['observacoes'] = $observacoes;
        $pedido['condicao_pagamento'] = $condicaoPagamento;
        
        error_log("=== DEBUG SALVAMENTO PEDIDO ===");
        error_log("Cliente na sessão: " . print_r($_SESSION['pedido_atual']['cliente'], true));
        error_log("Total de itens: " . count($_SESSION['pedido_atual']['itens']));
        error_log("Dados do pedido para salvar: " . print_r($pedido, true));
        error_log("=== FIM DEBUG SALVAMENTO ===");
        
        error_log("=== DEBUG VALIDAÇÃO V0406 NO SALVAMENTO ===");
        
        // ✅ VERIFICAR SE HÁ VALIDAÇÕES PENDENTES DA V0406
        if (isset($_SESSION['pedido_validacoes']['V0406'])) {
            error_log("Encontrada validação V0406 pendente na sessão");
            $validacaoV0406 = $_SESSION['pedido_validacoes']['V0406'];
            error_log("Detalhes V0406: " . print_r($validacaoV0406, true));
        }
        
        // ✅ VALIDAR PEDIDO ANTES DE SALVAR (seu código existente já faz isso)
        require_once 'Models/mod_validacoes.php';
        $validacoesModel = new ValidacoesModel();
        
        error_log("=== VALIDANDO PEDIDO COMPLETO ANTES DE SALVAR ===");
        $resultadoValidacao = $validacoesModel->validarPedidoCompleto($pedido);
        
        error_log("Status validação: " . $resultadoValidacao['status']);
        error_log("Requer liberação: " . ($resultadoValidacao['requer_liberacao'] ? 'SIM' : 'NÃO'));
        error_log("Restrições encontradas: " . count($resultadoValidacao['restricoes_encontradas']));
        
// ✅ DETERMINAR STATUS CORRETO ANTES DE SALVAR
$statusPedido = $resultadoValidacao['requer_liberacao'] ? 'A' : 'P';
$pedido['status_compra_venda'] = $statusPedido;

// ✅ ADICIONAR DEBUG ESPECÍFICO PARA V0406
if (isset($resultadoValidacao['restricoes_encontradas']['V0406'])) {
    error_log("V0406 detectada no resultado da validação!");
    error_log("Dados V0406: " . print_r($resultadoValidacao['restricoes_encontradas']['V0406'], true));
}

error_log("Status do pedido definido como: " . $statusPedido);
        
        // ✅ SALVAR PEDIDO JÁ COM STATUS CORRETO (UMA ÚNICA VEZ)
        $resultado = $this->model->salvarPedido($pedido);
        
        if ($resultado['success']) {
            $nrPedido = $resultado['nr_pedido'];
            
            // ✅ SE REQUER LIBERAÇÃO, CRIAR APENAS AS LIBERAÇÕES (STATUS JÁ FOI SALVO CORRETO)
            if ($resultadoValidacao['requer_liberacao']) {
                error_log("📝 CRIANDO LIBERAÇÕES (status já salvo como 'A')");
                
                try {
                    // Criar liberações SEM atualizar status (evita duplicação)
                    $this->model->criarLiberacoesPedido(
                        $nrPedido, 
                        $resultadoValidacao['restricoes_encontradas'],
                        $pedido['cliente'],
                        $resultado['total_pedido']
                    );
                    error_log("✅ Liberações criadas com sucesso para pedido: " . $nrPedido);
                } catch (Exception $e) {
                    error_log("❌ Erro ao criar liberações: " . $e->getMessage());
                    // Continua mesmo com erro nas liberações
                }
            }
            
            // Limpar sessão
            unset($_SESSION['pedido_atual']);
            
            // ✅ RESPOSTA DIFERENCIADA BASEADA NO STATUS
            $response = [
                'success' => true,
                'nr_pedido' => $resultado['nr_pedido'],
                'nro_ped_venda' => $resultado['nro_ped_venda'] ?? null,
                'total_pedido' => $resultado['total_pedido'] ?? 0
            ];
            
            if ($resultadoValidacao['requer_liberacao']) {
                $response['status'] = 'aguardando_liberacao';
                $response['message'] = '⚠️ Pedido salvo, mas aguarda liberação do supervisor.';
                $response['restricoes'] = count($resultadoValidacao['restricoes_encontradas']);
                $response['motivos_liberacao'] = array_map(function($restricao) {
                    return $restricao['descricao'] ?? 'Restrição não especificada';
                }, $resultadoValidacao['restricoes_encontradas']);
            } else {
                $response['status'] = 'aprovado';
                $response['message'] = '✅ Pedido salvo com sucesso!';
            }
            
            error_log("=== PEDIDO SALVO COM SUCESSO ===");
            error_log("Nr Pedido: " . $nrPedido);
            error_log("Status: " . $statusPedido);
            error_log("Total: " . ($resultado['total_pedido'] ?? 0));
            error_log("=== FIM SALVAMENTO ===");
            
            header('Content-Type: application/json');
            echo json_encode($response);
            exit;
            
        } else {
            error_log("❌ Erro no salvamento do pedido: " . ($resultado['message'] ?? 'Erro não especificado'));
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Erro ao salvar pedido: ' . ($resultado['message'] ?? 'Erro desconhecido'),
                'debug' => [
                    'pedido_data' => !empty($pedido),
                    'cliente_data' => !empty($pedido['cliente']),
                    'itens_count' => count($pedido['itens'] ?? []),
                    'condicao_pagamento' => $condicaoPagamento
                ]
            ]);
            exit;
        }
        
    } else {
        error_log("❌ Dados insuficientes para salvar pedido");
        error_log("POST existe: " . ($_POST ? 'SIM' : 'NÃO'));
        error_log("Sessão pedido_atual existe: " . (isset($_SESSION['pedido_atual']) ? 'SIM' : 'NÃO'));
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false, 
            'message' => 'Dados insuficientes para salvar pedido',
            'debug' => [
                'post_exists' => !empty($_POST),
                'session_exists' => isset($_SESSION['pedido_atual']),
                'session_data' => $_SESSION['pedido_atual'] ?? null
            ]
        ]);
        exit;
    }
}
    
    public function obterPedidoAtual() {
        return $this->model->obterPedidoAtual();
    }
    
    public function adicionarItem() {
        if ($_POST && isset($_POST['produto_id'], $_POST['quantidade'], $_POST['preco'])) {
            $produtoId = $_POST['produto_id'];
            $quantidade = floatval($_POST['quantidade']);
            $preco = floatval($_POST['preco']);
            
            // Buscar dados do produto
            $produto = $this->produtosModel->obterProdutoPorId($produtoId);
            
            if ($produto && $quantidade > 0 && $preco > 0) {
                if (!isset($_SESSION['pedido_atual'])) {
                    $_SESSION['pedido_atual'] = ['cliente' => null, 'observacoes' => '', 'itens' => []];
                }
                
                $_SESSION['pedido_atual']['itens'][] = [
                    'produto_id' => $produtoId,
                    'descricao' => $produto['DESCRICAO'],
                    'quantidade' => $quantidade,
                    'preco_unitario' => $preco,
                    'total' => $quantidade * $preco,
                    'codigo' => $produto['CODIGO'] ?? '',
                    'unidade' => $produto['UNIDADE'] ?? 'UN'
                ];
                
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'Item adicionado ao pedido',
                    'total_itens' => count($_SESSION['pedido_atual']['itens'])
                ]);
                exit;
            }
        }
        
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
        exit;
    }
    
    public function removerItem() {
        if ($_POST && isset($_POST['indice'])) {
            $indice = intval($_POST['indice']);
            
            if (isset($_SESSION['pedido_atual']['itens'][$indice])) {
                array_splice($_SESSION['pedido_atual']['itens'], $indice, 1);
                
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'Item removido do pedido',
                    'total_itens' => count($_SESSION['pedido_atual']['itens'])
                ]);
                exit;
            }
        }
        
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Item não encontrado']);
        exit;
    }
	
	
public function adicionarItemPedidoDireto() {
    ob_clean();
    
    if ($_POST && isset($_POST['produto_id'])) {
        $produtoId = (int)$_POST['produto_id'];
        $quantidade = floatval($_POST['quantidade'] ?? 1);
        $pm = floatval($_POST['pm'] ?? 1);
        $preco = floatval($_POST['preco'] ?? 0);
        $desconto = floatval($_POST['desconto'] ?? 0);
        $descontoPercentual = floatval($_POST['desconto_percentual'] ?? 0);
        $precoMinimo = floatval($_POST['preco_minimo'] ?? 0);
        
        // Obter dados do produto
        require_once 'Models/mod_produtos.php';
        $produtosModel = new ProdutosModel();
        $produto = $produtosModel->obterProdutoPorId($produtoId);
        
        if (!$produto) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Produto não encontrado']);
            exit;
        }
        
        // Verificar estoque
        if ($quantidade > $produto['ESTOQUE_ATUAL']) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false, 
                'message' => 'Estoque insuficiente. Disponível: ' . $produto['ESTOQUE_ATUAL'] . ' ' . strtolower($produto['UNIDADE'])
            ]);
            exit;
        }
        
        // Variável para controlar se há restrições
        $temRestricao = false;
        $mensagemRestricao = '';
        
        // Validar desconto V0406 se aplicado
        error_log("=== DEBUG V0406 ===");
        error_log("Desconto percentual recebido: " . ($descontoPercentual ?? 'NULL'));
        error_log("Preco recebido: " . ($preco ?? 'NULL'));
        error_log("PrecoMinimo: " . ($precoMinimo ?? 'NULL'));

        if ($descontoPercentual > 0) {
            error_log("Iniciando validação V0406 - Desconto: {$descontoPercentual}%");
            
            require_once 'models/mod_validacoes.php';
            $validacoesModel = new ValidacoesModel();
            
            $dadosItem = [
                'percentual_desconto' => $descontoPercentual,
                'preco_venda' => $preco,
                'preco_minimo' => $precoMinimo ?? 0,
                'produto_id' => $produto['ID'],
                'produto_nome' => $produto['DESCRICAO']
            ];
            
            error_log("Dados para validação: " . print_r($dadosItem, true));
            
            $validacaoDesconto = $validacoesModel->validarDescontoItem($dadosItem);
            
            error_log("Resultado validação: " . print_r($validacaoDesconto, true));
            
            if ($validacaoDesconto['status'] === 'requer_liberacao') {
                error_log("V0406: Desconto requer liberação - mas item será adicionado!");
                $_SESSION['pedido_validacoes']['V0406'] = $validacaoDesconto;
                $_SESSION['pedido_requer_liberacao'] = true;
                
                // Marcar que há restrição, mas NÃO fazer exit
                $temRestricao = true;
                $mensagemRestricao = 'ATENÇÃO: ' . $validacaoDesconto['mensagem_usuario'];
            }
        } else {
            error_log("Desconto percentual é 0 ou não informado - pulando validação V0406");
        }
        error_log("=== FIM DEBUG V0406 ===");
        
        // Inicializar pedido se não existir
        if (!isset($_SESSION['pedido_atual'])) {
            $_SESSION['pedido_atual'] = [
                'cliente' => null,
                'observacoes' => '',
                'itens' => []
            ];
        }
        
        // Calcular total do item
        $valorTotal = ($quantidade * $pm * $preco) - $desconto;
        
        // Adicionar item ao pedido (SEMPRE executa, mesmo com restrição)
        $_SESSION['pedido_atual']['itens'][] = [
            'produto_id' => $produto['ID'],
            'nome' => $produto['DESCRICAO'],
            'quantidade' => $quantidade,
            'pm' => $pm,
            'preco_unitario' => $preco,
            'desconto' => $desconto,
            'valor_total' => $valorTotal,
            'emoji' => $produto['EMOJI'] ?? '📦',
            'unidade' => $produto['UNIDADE'],
            'codigo' => $produto['CODIGO'],
            'descricao' => $produto['DESCRICAO'],
            'desconto_percentual' => $descontoPercentual, // Adicionar para controle
            'tem_restricao_v0406' => $temRestricao // Marcar item com restrição
        ];
        
        // Preparar resposta baseada em restrições
        $mensagemFinal = 'Item adicionado ao pedido';
        if ($temRestricao) {
            $mensagemFinal .= '. ' . $mensagemRestricao;
        }
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => $mensagemFinal,
            'total_itens' => count($_SESSION['pedido_atual']['itens']),
            'tem_restricao' => $temRestricao
        ]);
        exit;
    }
}

public function editarItemPedido() {
    if ($_POST && isset($_POST['item_index'])) {
        $index = (int)$_POST['item_index'];
        $quantidade = floatval($_POST['quantidade'] ?? 1);
        $pm = floatval($_POST['pm'] ?? 1);
        $preco = floatval($_POST['preco'] ?? 0);
        $desconto = floatval($_POST['desconto'] ?? 0);
        
        if (isset($_SESSION['pedido_atual']['itens'][$index])) {
            // Recalcular total
            $valorTotal = ($quantidade * $pm * $preco) - $desconto;
            
            // Atualizar item
            $_SESSION['pedido_atual']['itens'][$index]['quantidade'] = $quantidade;
            $_SESSION['pedido_atual']['itens'][$index]['pm'] = $pm;
            $_SESSION['pedido_atual']['itens'][$index]['preco_unitario'] = $preco;
            $_SESSION['pedido_atual']['itens'][$index]['desconto'] = $desconto;
            $_SESSION['pedido_atual']['itens'][$index]['valor_total'] = $valorTotal;
            
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Item atualizado com sucesso']);
            exit;
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Item não encontrado']);
    exit;
}

public function removerItemPedidoDireto() {
    if ($_POST && isset($_POST['item_index'])) {
        $index = (int)$_POST['item_index'];
        
        if (isset($_SESSION['pedido_atual']['itens'][$index])) {
            // Remover item
            unset($_SESSION['pedido_atual']['itens'][$index]);
            // Reindexar array
            $_SESSION['pedido_atual']['itens'] = array_values($_SESSION['pedido_atual']['itens']);
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true, 
                'message' => 'Item removido do pedido',
                'total_itens' => count($_SESSION['pedido_atual']['itens'])
            ]);
            exit;
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Item não encontrado']);
    exit;
}

public function validarClienteV0603() {
    $clienteId = $_GET['cliente_id'] ?? $_POST['cliente_id'] ?? null;
    
    if (!$clienteId) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Cliente não informado']);
        exit;
    }
    
    require_once 'Models/mod_validacoes.php';
    $validacoesModel = new ValidacoesModel();
    
    $resultado = $validacoesModel->validarClienteInadimplencia($clienteId);
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'validacao' => $resultado
    ]);
    exit;
}


public function validarClienteAntesSelecao() {
    $clienteId = $_POST['cliente_id'] ?? $_GET['cliente_id'] ?? null;
    
    if (!$clienteId) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Cliente não informado']);
        exit;
    }
    
    try {
        require_once 'Models/mod_validacoes.php';
        $validacoesModel = new ValidacoesModel();
        
        // Executar múltiplas validações
$validacaoInadimplencia = $validacoesModel->validarClienteInadimplencia($clienteId);
$validacaoNegativado = $validacoesModel->validarClienteNegativado($clienteId);

// Determinar validação prioritária
$validacao = $validacaoInadimplencia;
if ($validacaoNegativado['status'] === 'bloqueado') {
    $validacao = $validacaoNegativado; // Negativado bloqueia completamente
} elseif ($validacaoNegativado['status'] === 'aprovado_com_restricao' && $validacaoInadimplencia['status'] === 'aprovado') {
    $validacao = $validacaoNegativado; // Mostrar alerta de negativado
}
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'validacao' => $validacao,
            'cliente_id' => $clienteId
        ]);
        exit;
        
    } catch (Exception $e) {
        error_log("Erro na validação prévia: " . $e->getMessage());
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false, 
            'message' => 'Erro na validação'
        ]);
        exit;
    }
}	
	
public function atualizarStatusPedido($nrPedido, $novoStatus) {
    try {
        require_once 'config/con_database.php';
        $db = getDatabase();
        
        $sql = "UPDATE PEDIDOS_CAB SET COMPRA_VENDA = ? 
                WHERE NR_PEDIDO = ? AND COD_EMPRESA = ?";
        
        $stmt = $db->connect()->prepare($sql);
        $stmt->execute([$novoStatus, $nrPedido, $_SESSION['FC_empresa']]);
        
        error_log("✅ STATUS ATUALIZADO: Pedido $nrPedido → Status $novoStatus");
        return true;
        
    } catch (Exception $e) {
        error_log("❌ Erro ao atualizar status: " . $e->getMessage());
        return false;
    }
}	

public function obterLimiteDescontoUsuario() {
    error_log("=== DEBUG BUSCAR LIMITE DESCONTO ===");
    error_log("Usuário: " . ($_SESSION['user_id'] ?? 'NULL'));
    error_log("Empresa: " . ($_SESSION['FC_empresa'] ?? 'NULL'));
    
    try {
        require_once 'Models/mod_validacoes.php';
        $validacoesModel = new ValidacoesModel();
        
        $limite = $validacoesModel->obterLimitePermissao('V0406', $_SESSION['user_id'], $_SESSION['FC_empresa']);
        
        error_log("Limite encontrado: " . $limite);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'limite_desconto' => $limite
        ]);
        
    } catch (Exception $e) {
        error_log("Erro ao buscar limite: " . $e->getMessage());
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage(),
            'limite_desconto' => 20 // Fallback para teste
        ]);
    }
    exit;
}
	
}