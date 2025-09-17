<?php
/**
 * /controllers/con_dashboard.php
 * Controller do Dashboard - Atualizado
 */

require_once 'models/mod_relatorios.php';
require_once 'models/mod_pessoas.php';
require_once 'models/mod_produtos.php';
require_once 'models/mod_pedidos.php';

class DashboardController {
    private $relatoriosModel;
    private $pessoasModel;
    private $produtosModel;
    private $pedidosModel;
    
    public function __construct() {
        $this->relatoriosModel = new RelatoriosModel();
        $this->pessoasModel = new PessoasModel();
        $this->produtosModel = new ProdutosModel();
        $this->pedidosModel = new PedidosModel();
    }
    
    public function index() {
        // Dados básicos do dashboard (otimizado para carregamento rápido)
        $dados = [
            'vendas_mes' => $this->relatoriosModel->obterVendasMes(),
            'estatisticas' => $this->relatoriosModel->obterEstatisticasGerais(),
            'usuario' => $_SESSION['FC_usuario']['NOME'] ?? 'Usuário'
        ];
        
        return $dados;
    }
    
    public function getMenuData() {
        return [
            [
                'id' => 'pessoas',
                'titulo' => 'Pessoas',
                'subtitulo' => 'Clientes e fornecedores',
                'icone' => 'fas fa-users',
                'cor' => '#3498db',
                'contador' => $this->pessoasModel->contarPessoas() // Usar contador rápido
            ],
            [
                'id' => 'produtos',
                'titulo' => 'Produtos',
                'subtitulo' => 'Catálogo completo',
                'icone' => 'fas fa-box',
                'cor' => '#e74c3c',
                'contador' => $this->produtosModel->contarProdutos() // Usar contador real
            ],
            [
                'id' => 'pedidos',
                'titulo' => 'Pedidos',
                'subtitulo' => 'Vendas realizadas',
                'icone' => 'fas fa-shopping-cart',
                'cor' => '#f39c12',
                'contador' => $this->pedidosModel->obterEstatisticas()['total_pedidos']
            ],
            [
                'id' => 'relatorios',
                'titulo' => 'Relatórios',
                'subtitulo' => 'Análises e estatísticas',
                'icone' => 'fas fa-chart-pie',
                'cor' => '#9b59b6',
                'contador' => null
            ]
        ];
    }
}
?>