<?php
/**
 * /controllers/con_relatorios.php
 * Controller de Relatórios
 */

require_once 'models/mod_relatorios.php';

class RelatoriosController {
    private $model;
    
    public function __construct() {
        $this->model = new RelatoriosModel();
    }
    
    public function index() {
        $dados = [
            'vendas_mes' => $this->model->obterVendasMes(),
            'estatisticas' => $this->model->obterEstatisticasGerais(),
            'top_produtos' => $this->model->obterTopProdutos(),
            'vendedores' => $this->model->obterVendasPorVendedor(),
            'clientes_top' => $this->model->obterClientesTop(),
            'analise_estoque' => $this->model->obterAnaliseEstoque()
        ];
        
        return $dados;
    }
    
    public function vendasPorPeriodo() {
        $dataInicio = $_GET['data_inicio'] ?? date('Y-m-01');
        $dataFim = $_GET['data_fim'] ?? date('Y-m-d');
        
        $dados = $this->model->obterVendasPorPeriodo($dataInicio, $dataFim);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'periodo' => [
                'inicio' => $dataInicio,
                'fim' => $dataFim
            ],
            'dados' => $dados,
            'total_periodo' => array_sum(array_column($dados, 'valor'))
        ]);
        exit;
    }
    
    public function topProdutos() {
        $limite = (int)($_GET['limite'] ?? 10);
        $produtos = $this->model->obterTopProdutos($limite);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'produtos' => $produtos,
            'total' => count($produtos)
        ]);
        exit;
    }
    
    public function vendedores() {
        $periodo = (int)($_GET['periodo'] ?? 30);
        $vendedores = $this->model->obterVendasPorVendedor($periodo);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'vendedores' => $vendedores,
            'periodo_dias' => $periodo,
            'total' => count($vendedores)
        ]);
        exit;
    }
    
    public function clientesTop() {
        $limite = (int)($_GET['limite'] ?? 10);
        $clientes = $this->model->obterClientesTop($limite);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'clientes' => $clientes,
            'total' => count($clientes)
        ]);
        exit;
    }
    
    public function dashboard() {
        return $this->model->obterDashboardData();
    }
    
    public function exportar() {
        $tipo = $_GET['tipo'] ?? 'vendas';
        $formato = $_GET['formato'] ?? 'json';
        
        $dados = [];
        
        switch ($tipo) {
            case 'vendas':
                $dados = $this->model->obterVendasMes();
                break;
            case 'produtos':
                $dados = $this->model->obterTopProdutos();
                break;
            case 'clientes':
                $dados = $this->model->obterClientesTop();
                break;
            case 'estatisticas':
                $dados = $this->model->obterEstatisticasGerais();
                break;
        }
        
        switch ($formato) {
            case 'json':
                header('Content-Type: application/json');
                header('Content-Disposition: attachment; filename="relatorio_' . $tipo . '_' . date('Y-m-d') . '.json"');
                echo json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                break;
                
            case 'csv':
                header('Content-Type: text/csv');
                header('Content-Disposition: attachment; filename="relatorio_' . $tipo . '_' . date('Y-m-d') . '.csv"');
                $this->arrayToCsv($dados);
                break;
                
            default:
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Formato não suportado']);
        }
        
        exit;
    }
    
    private function arrayToCsv($dados) {
        $output = fopen('php://output', 'w');
        
        if (!empty($dados)) {
            // Se é array associativo, pegar as chaves como header
            if (is_array($dados[0] ?? null)) {
                fputcsv($output, array_keys($dados[0]));
                foreach ($dados as $row) {
                    fputcsv($output, $row);
                }
            } else {
                // Array simples
                fputcsv($output, array_keys($dados));
                fputcsv($output, $dados);
            }
        }
        
        fclose($output);
    }
    
    public function metricasTempoReal() {
        // Simular métricas em tempo real
        $metricas = [
            'vendas_hoje' => rand(15, 45),
            'valor_hoje' => rand(2000, 8000),
            'pedidos_pendentes' => rand(3, 12),
            'clientes_ativos' => rand(8, 25),
            'ultima_atualizacao' => date('H:i:s')
        ];
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'metricas' => $metricas,
            'timestamp' => time()
        ]);
        exit;
    }
}
?>