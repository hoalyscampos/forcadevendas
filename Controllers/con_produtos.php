<?php
/**
 * /controllers/con_produtos.php
 * Controller de Produtos - Atualizado com busca real
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}


require_once 'models/mod_produtos.php';


class ProdutosController {
    private $model;
    
    public function __construct() {
        $this->model = new ProdutosModel();
    }
    
    public function index($busca = '', $tipoBusca = '', $pagina = 1) {
        $limite = 12; // 12 produtos por página para grid
        
        // Buscar produtos com filtros
        $produtos = $this->model->buscarProdutos($busca, $tipoBusca, $pagina, $limite);
        
        // Contar total de registros para paginação
        $totalRegistros = $this->model->contarProdutosFiltrado($busca, $tipoBusca);
        $totalPaginas = ceil($totalRegistros / $limite);
        
        return [
            'produtos' => $produtos,
            'busca' => $busca,
            'tipo_busca' => $tipoBusca,
            'pagina_atual' => $pagina,
            'total_paginas' => $totalPaginas,
            'total_registros' => $totalRegistros,
            'tem_anterior' => $pagina > 1,
            'tem_proxima' => $pagina < $totalPaginas,
            'limite_por_pagina' => $limite
        ];
    }
	
	public function obterCarrinhoJson() {
    $carrinho = $this->obterCarrinho();
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'carrinho' => $carrinho]);
    exit;
}

public function buscar() {
    // CRÍTICO: Limpar completamente qualquer saída anterior
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // Garantir que não há saída antes do JSON
    ob_start();
    
    try {
        $busca = trim($_GET['busca'] ?? '');
        $tipoBusca = trim($_GET['tipo_busca'] ?? '');
        $pagina = intval($_GET['pagina'] ?? 1);
        
        if ($pagina < 1) $pagina = 1;
        
        // Log para debug (não vai para o output)
        error_log("=== BUSCA PRODUTOS ===");
        error_log("Busca: '$busca', Tipo: '$tipoBusca', Página: $pagina");
        error_log("Empresa na sessão: " . ($_SESSION['FC_empresa'] ?? 'NÃO DEFINIDA'));
        
        $resultado = $this->index($busca, $tipoBusca, $pagina);
        
        error_log("Produtos encontrados: " . count($resultado['produtos']));
        
        // Limpar buffer antes de enviar JSON
        ob_clean();
        
        // Headers corretos
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, must-revalidate');
        
        // Criar resposta
        $response = [
            'success' => true,
            'produtos' => $resultado['produtos'],
            'pagina_atual' => $resultado['pagina_atual'],
            'total_paginas' => $resultado['total_paginas'],
            'total_registros' => $resultado['total_registros'],
            'tem_anterior' => $resultado['tem_anterior'],
            'tem_proxima' => $resultado['tem_proxima'],
            'busca' => $resultado['busca'],
            'tipo_busca' => $resultado['tipo_busca']
        ];
        
        // Converter para JSON com tratamento de erro
        $json = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        
        if ($json === false) {
            throw new Exception('Erro ao converter para JSON: ' . json_last_error_msg());
        }
        
        echo $json;
        
    } catch (Exception $e) {
        // Limpar buffer em caso de erro
        ob_clean();
        
        error_log("ERRO na busca de produtos: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        
        header('Content-Type: application/json; charset=utf-8');
        header('HTTP/1.1 500 Internal Server Error');
        
        $errorResponse = [
            'success' => false,
            'message' => 'Erro interno do servidor',
            'error_details' => $e->getMessage(),
            'produtos' => [],
            'total_registros' => 0
        ];
        
        echo json_encode($errorResponse, JSON_UNESCAPED_UNICODE);
    }
    
    // Finalizar buffer e sair
    ob_end_flush();
    exit;
}
    
public function detalhes($id) {
    // Limpar qualquer saída anterior
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    try {
        error_log("=== DETALHES PRODUTO ===");
        error_log("ID solicitado: $id");
        
        $produto = $this->model->obterProdutoPorId($id);
        
        if (!$produto) {
            error_log("Produto não encontrado: ID $id");
            
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false, 
                'message' => 'Produto não encontrado'
            ]);
            exit;
        }
        
        error_log("Produto encontrado: " . $produto['DESCRICAO']);
        
        // TESTE 1: Só produto básico
        $json_teste1 = json_encode(['success' => true, 'produto' => $produto], JSON_UNESCAPED_UNICODE);
        if ($json_teste1 === false) {
            error_log("ERRO no produto básico: " . json_last_error_msg());
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Erro nos dados do produto: ' . json_last_error_msg()]);
            exit;
        }
        
        // TESTE 2: Obter movimento
        try {
            $movimento = $this->obterMovimentoProduto($produto['COD_ITEM']);
            $json_teste2 = json_encode(['movimento' => $movimento], JSON_UNESCAPED_UNICODE);
            if ($json_teste2 === false) {
                error_log("ERRO no movimento: " . json_last_error_msg());
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => 'Erro nos dados de movimento: ' . json_last_error_msg()]);
                exit;
            }
        } catch (Exception $e) {
            error_log("ERRO no método obterMovimentoProduto: " . $e->getMessage());
            $movimento = ['erro' => 'Dados não disponíveis'];
        }
        
        // TESTE 3: Analisar situação
        try {
            $situacaoEstoque = $this->analisarSituacaoEstoque($produto);
            $json_teste3 = json_encode(['situacao' => $situacaoEstoque], JSON_UNESCAPED_UNICODE);
            if ($json_teste3 === false) {
                error_log("ERRO na situação: " . json_last_error_msg());
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => 'Erro na análise de estoque: ' . json_last_error_msg()]);
                exit;
            }
        } catch (Exception $e) {
            error_log("ERRO no método analisarSituacaoEstoque: " . $e->getMessage());
            $situacaoEstoque = ['situacao' => 'ERRO', 'observacoes' => ['Análise não disponível']];
        }
        
        header('Content-Type: application/json; charset=utf-8');
        
        // TESTE 4: Resposta final
        $response = [
            'success' => true,
            'produto' => $produto,
            'movimento' => $movimento,
            'situacao_estoque' => $situacaoEstoque
        ];
        
        $json = json_encode($response, JSON_UNESCAPED_UNICODE);
        
        if ($json === false) {
            error_log("ERRO na resposta final: " . json_last_error_msg());
            // Tentar resposta mínima
            $response_minima = [
                'success' => true,
                'produto' => [
                    'COD_ITEM' => $produto['COD_ITEM'],
                    'DESCRICAO' => $produto['DESCRICAO'],
                    'PRECO_VENDA' => $produto['PRECO_VENDA'],
                    'QTD' => $produto['QTD']
                ]
            ];
            $json_minima = json_encode($response_minima);
            if ($json_minima !== false) {
                echo $json_minima;
            } else {
                echo json_encode(['success' => false, 'message' => 'Erro crítico na conversão JSON']);
            }
        } else {
            echo $json;
        }
        exit;
        
    } catch (Exception $e) {
        error_log("ERRO nos detalhes do produto: " . $e->getMessage());
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Erro interno: ' . $e->getMessage()
        ]);
        exit;
    }
}
    
    // Métodos para carrinho (apenas quando acessado via pedidos)
    public function adicionarAoCarrinho() {
        if ($_POST) {
            $produtoId = $_POST['produto_id'] ?? null;
            $quantidade = (int)($_POST['quantidade'] ?? 1);
            
            if (!$produtoId) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Produto não informado']);
                exit;
            }
            
            $produto = $this->model->obterProdutoPorId($produtoId);
            
            if (!$produto) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Produto não encontrado']);
                exit;
            }
            
            // Verificar estoque disponível
            if ($quantidade > $produto['ESTOQUE_ATUAL']) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false, 
                    'message' => 'Estoque insuficiente. Disponível: ' . $produto['ESTOQUE_ATUAL'] . ' ' . strtolower($produto['UNIDADE'])
                ]);
                exit;
            }
            
            // Simular adição ao carrinho (usando sessão)
            if (!isset($_SESSION['carrinho'])) {
                $_SESSION['carrinho'] = [];
            }
            
            $found = false;
            foreach ($_SESSION['carrinho'] as &$item) {
                if ($item['id'] == $produtoId) {
                    $novaQuantidade = $item['quantidade'] + $quantidade;
                    if ($novaQuantidade <= $produto['ESTOQUE_ATUAL']) {
                        $item['quantidade'] = $novaQuantidade;
                        $found = true;
                    } else {
                        header('Content-Type: application/json');
                        echo json_encode([
                            'success' => false, 
                            'message' => 'Estoque insuficiente para a quantidade total solicitada'
                        ]);
                        exit;
                    }
                    break;
                }
            }
            
            if (!$found) {
                $_SESSION['carrinho'][] = [
                    'id' => $produto['ID'],
                    'nome' => $produto['DESCRICAO'],
                    'preco' => $produto['PRECO_VENDA'],
                    'quantidade' => $quantidade,
                    'emoji' => $produto['EMOJI'],
                    'unidade' => $produto['UNIDADE'],
                    'codigo' => $produto['CODIGO']
                ];
            }
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Produto adicionado ao carrinho',
                'carrinho_total' => $this->contarItensCarrinho()
            ]);
            exit;
        }
    }
    
    public function obterCarrinho() {
        $carrinho = $_SESSION['carrinho'] ?? [];
        $total = 0;
        
        foreach ($carrinho as $item) {
            $total += $item['preco'] * $item['quantidade'];
        }
        
        return [
            'itens' => $carrinho,
            'total_itens' => $this->contarItensCarrinho(),
            'valor_total' => $total
        ];
    }
    
    public function limparCarrinho() {
        unset($_SESSION['carrinho']);
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Carrinho limpo']);
        exit;
    }
    
    public function removerDoCarrinho() {
        if ($_POST && isset($_POST['item_index'])) {
            $index = (int)$_POST['item_index'];
            
            if (isset($_SESSION['carrinho'][$index])) {
                unset($_SESSION['carrinho'][$index]);
                $_SESSION['carrinho'] = array_values($_SESSION['carrinho']);
                
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'Item removido do carrinho',
                    'carrinho_total' => $this->contarItensCarrinho()
                ]);
                exit;
            }
        }
        
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Item não encontrado']);
        exit;
    }
    
    public function atualizarQuantidadeCarrinho() {
        if ($_POST && isset($_POST['item_index']) && isset($_POST['nova_quantidade'])) {
            $index = (int)$_POST['item_index'];
            $novaQuantidade = (int)$_POST['nova_quantidade'];
            
            if (isset($_SESSION['carrinho'][$index]) && $novaQuantidade > 0) {
                $item = $_SESSION['carrinho'][$index];
                
                // Verificar estoque disponível
                $produto = $this->model->obterProdutoPorId($item['id']);
                if ($produto && $novaQuantidade <= $produto['ESTOQUE_ATUAL']) {
                    $_SESSION['carrinho'][$index]['quantidade'] = $novaQuantidade;
                    
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => true,
                        'message' => 'Quantidade atualizada',
                        'carrinho_total' => $this->contarItensCarrinho()
                    ]);
                    exit;
                } else {
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => false, 
                        'message' => 'Estoque insuficiente. Disponível: ' . ($produto['ESTOQUE_ATUAL'] ?? 0)
                    ]);
                    exit;
                }
            }
        }
        
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
        exit;
    }
    
    private function contarItensCarrinho() {
        $carrinho = $_SESSION['carrinho'] ?? [];
        $total = 0;
        
        foreach ($carrinho as $item) {
            $total += $item['quantidade'];
        }
        
        return $total;
    }
    
    private function obterMovimentoProduto($codItem) {
        // Dados fictícios de movimento - pode ser implementado com consulta real
        return [
            'entradas_mes' => rand(50, 200),
            'saidas_mes' => rand(30, 150),
            'preco_medio_compra' => rand(15, 35) + (rand(0, 99) / 100),
            'ultima_entrada' => date('d/m/Y', strtotime('-' . rand(1, 30) . ' days')),
            'ultima_saida' => date('d/m/Y', strtotime('-' . rand(1, 7) . ' days')),
            'fornecedor_principal' => 'FORNECEDOR XYZ LTDA',
            'giro_estoque' => rand(2, 8) + (rand(0, 9) / 10)
        ];
    }
    
    private function analisarSituacaoEstoque($produto) {
        $situacao = 'NORMAL';
        $observacoes = [];
        
        $estoque = floatval($produto['ESTOQUE_ATUAL']);
        
        if ($estoque <= 0) {
            $situacao = 'SEM_ESTOQUE';
            $observacoes[] = 'Produto sem estoque';
        } elseif ($estoque < 10) {
            $situacao = 'ESTOQUE_BAIXO';
            $observacoes[] = 'Estoque abaixo do mínimo recomendado';
        } elseif ($estoque > 1000) {
            $situacao = 'ESTOQUE_ALTO';
            $observacoes[] = 'Estoque elevado - verificar giro';
        }
        
        // Verificar preço
        $preco = floatval($produto['PRECO_VENDA']);
        if ($preco <= 0) {
            $observacoes[] = 'Produto sem preço de venda';
        }
        
        return [
            'situacao' => $situacao,
            'observacoes' => $observacoes,
            'pode_vender' => $estoque > 0 && $preco > 0,
            'nivel_estoque' => $this->calcularNivelEstoque($estoque)
        ];
    }
    
    private function calcularNivelEstoque($quantidade) {
        if ($quantidade <= 0) return 'ZERO';
        if ($quantidade < 10) return 'BAIXO';
        if ($quantidade < 50) return 'MEDIO';
        if ($quantidade < 200) return 'ALTO';
        return 'MUITO_ALTO';
    }
    
    public function obterEstatisticas() {
        return $this->model->obterEstatisticas();
    }
    
    public function exportarProdutos() {
        $formato = $_GET['formato'] ?? 'json';
        $filtro = $_GET['filtro'] ?? 'todos'; // todos, ativos, estoque_baixo
        
        switch ($filtro) {
            case 'estoque_baixo':
                // Implementar filtro específico se necessário
                $produtos = $this->model->buscarProdutos('', '', 1, 1000);
                $produtos = array_filter($produtos, function($p) {
                    return $p['ESTOQUE_ATUAL'] < 10;
                });
                break;
            case 'sem_estoque':
                $produtos = $this->model->buscarProdutos('', '', 1, 1000);
                $produtos = array_filter($produtos, function($p) {
                    return $p['ESTOQUE_ATUAL'] <= 0;
                });
                break;
            default:
                $produtos = $this->model->buscarProdutos('', '', 1, 1000);
                break;
        }
        
        switch ($formato) {
            case 'csv':
                header('Content-Type: text/csv');
                header('Content-Disposition: attachment; filename="produtos_' . date('Y-m-d') . '.csv"');
                $this->exportarCSV($produtos);
                break;
            case 'json':
            default:
                header('Content-Type: application/json');
                header('Content-Disposition: attachment; filename="produtos_' . date('Y-m-d') . '.json"');
                echo json_encode($produtos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                break;
        }
        
        exit;
    }
    
    private function exportarCSV($dados) {
        $output = fopen('php://output', 'w');
        
        if (!empty($dados)) {
            // Cabeçalhos principais para CSV
            $headers = [
                'COD_ITEM', 'DESCRICAO', 'COD_UNIDADE', 'GRUPO', 'MARCA',
                'PRECO_VENDA', 'QTD', 'APLICACAO', 'REF_FORNEC', 'DATA_CADASTRO'
            ];
            
            fputcsv($output, $headers);
            
            foreach ($dados as $produto) {
                $row = [
                    $produto['COD_ITEM'],
                    $produto['DESCRICAO'],
                    $produto['COD_UNIDADE'],
                    $produto['GRUPO'],
                    $produto['MARCA'],
                    $produto['PRECO_VENDA'],
                    $produto['QTD'],
                    $produto['APLICACAO'],
                    $produto['REF_FORNEC'],
                    $produto['DATA_CADASTRO']
                ];
                fputcsv($output, $row);
            }
        }
        
        fclose($output);
    }
}
?>