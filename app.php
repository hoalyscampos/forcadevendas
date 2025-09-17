<?php
/**
 * /app.php
 * Aplicação Principal - MVC Pattern
 */

// Incluir configurações
require_once 'Config/con_sessao.php';
require_once 'Config/con_rotas.php';

// Inicializar sessão e configurações
SessaoConfig::inicializar();

// Incluir controllers
require_once 'Controllers/con_auth.php';
require_once 'Controllers/con_dashboard.php';
require_once 'Controllers/con_pessoas.php';
require_once 'Controllers/con_produtos.php';
require_once 'Controllers/con_pedidos.php';
require_once 'Controllers/con_relatorios.php';

// No app.php, dentro da seção de roteamento AJAX, adicione APÓS o tratamento de detalhes_produto:

if (isset($_GET['action']) || isset($_POST['action'])) {
    $action = $_GET['action'] ?? $_POST['action'];
    
    // Debug da ação recebida
    error_log("=== APP.PHP DEBUG ===");
    error_log("Ação recebida: " . $action);
    error_log("Método: " . $_SERVER['REQUEST_METHOD']);
    error_log("Sessão FC_empresa: " . ($_SESSION['FC_empresa'] ?? 'NÃO DEFINIDA'));
	
	// ✅ DEBUG COMPLETO DOS PARÂMETROS GET
error_log("=== DEBUG PARÂMETROS GET ===");
error_log("GET completo: " . print_r($_GET, true));
error_log("GET['status'] existe? " . (isset($_GET['status']) ? 'SIM' : 'NÃO'));
if (isset($_GET['status'])) {
    error_log("GET['status'] valor: '" . $_GET['status'] . "'");
    error_log("GET['status'] tipo: " . gettype($_GET['status']));
    error_log("GET['status'] empty: " . (empty($_GET['status']) ? 'SIM' : 'NÃO'));
}
error_log("=== FIM DEBUG GET ===");
    
    // Instanciar controllers
    $controllers = [
        'auth' => new AuthController(),
        'pessoas' => new PessoasController(),
        'produtos' => new ProdutosController(), 
        'pedidos' => new PedidosController(),
        'relatorios' => new RelatoriosController()
    ];
    
    // TRATAMENTO ESPECÍFICO para detalhes_produto (já existe)
    if ($action === 'detalhes_produto') {
        error_log("Chamando detalhes do produto - ID: " . ($_GET['id'] ?? 'NÃO INFORMADO'));
        $controllers['produtos']->detalhes($_GET['id'] ?? null);
        exit;
    }
    
    // 🆕 ADICIONAR: TRATAMENTO ESPECÍFICO para detalhes_pessoa
    if ($action === 'detalhes_pessoa') {
        error_log("Chamando detalhes da pessoa - ID: " . ($_GET['id'] ?? 'NÃO INFORMADO'));
        $resultado = $controllers['pessoas']->detalhes($_GET['id'] ?? null);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($resultado);
        exit;
    }
	
// TRATAMENTO ESPECÍFICO para buscar_pedidos
if ($action === 'buscar_pedidos') {
    error_log("Chamando busca de pedidos");
    $controllers['pedidos']->buscarPedidos();  // ✅ MÉTODO CORRETO
    exit;
}
	
	// 🆕 ADICIONAR: TRATAMENTO ESPECÍFICO para buscar_pendencias
	if ($action === 'buscar_pendencias') {
		error_log("Chamando buscar pendências - ID: " . ($_GET['cod_pessoa'] ?? 'NÃO INFORMADO'));
		$controllers['pessoas']->buscarPendencias();
		exit;
	}    
    // Processar rota normal (manter código existente)
    RouterConfig::processar($action, $controllers);
    exit;
}

// Se não é uma ação AJAX, exibir interface principal
require_once 'Controllers/con_aplicacao.php';
$app = new AplicacaoController();
$app->exibirInterface();
?>