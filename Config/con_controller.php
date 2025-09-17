<?php
/**
 * /Controllers/con_aplicacao.php
 * Controller Principal da Aplicação - MVC
 */

require_once 'Controllers/con_auth.php';
require_once 'Controllers/con_dashboard.php';
require_once 'Controllers/con_pedidos.php';
require_once 'Controllers/con_produtos.php';
require_once 'Controllers/con_relatorios.php';

class AplicacaoController {
    private $authController;
    private $dashboardController;
    private $pedidosController;
    private $produtosController;
    private $relatoriosController;
    
    public function __construct() {
        $this->authController = new AuthController();
        $this->dashboardController = new DashboardController();
        $this->pedidosController = new PedidosController();
        $this->produtosController = new ProdutosController();
        $this->relatoriosController = new RelatoriosController();
    }
    
    public function exibirInterface() {
        // Verificar autenticação
        $this->authController->requireLogin();
        
        // Obter dados do usuário
        $userData = $this->authController->getUserData();
        $userName = $userData['NOME'] ?? 'Usuário';
        
        // Obter dados básicos para o dashboard (otimizado)
        $dashboardData = $this->dashboardController->index();
        $menuData = $this->dashboardController->getMenuData();
        
        // Dados iniciais vazios - serão carregados via AJAX quando necessário
        $pessoasData = ['pessoas' => [], 'total' => 0];
        $produtosData = ['produtos' => [], 'total' => 0];
        $pedidosData = $this->pedidosController->index();
        $relatoriosData = $this->relatoriosController->index();
        $pedidoAtual = $this->pedidosController->obterPedidoAtual();
        $carrinhoData = $this->produtosController->obterCarrinho();
        
        // Variáveis para JavaScript
        $phpVars = SessaoConfig::obterVariaveisJavaScript();
        
        // Incluir layout principal
        require_once 'Views/vie_layout_principal.php';
    }
}
?>