<?php
/**
 * /Config/con_rotas.php
 * Sistema de Roteamento - MVC
 */

class RouterConfig {
    
    public static function processar($action, $controllers) {
        // Limpar buffer de saída para evitar problemas com JSON
        if (ob_get_level()) {
            ob_clean();
        }
        
        // Log da ação para debug
        error_log("Ação executada: $action");
        
        // Definir rotas e seus respectivos controllers/métodos
$rotas = [
    // Ações de pessoas
    'buscar_pessoas' => ['controller' => 'pessoas', 'metodo' => 'buscar'],
    'detalhes_pessoa' => ['controller' => 'pessoas', 'metodo' => 'detalhes'],
	'salvar_cliente' => ['controller' => 'pessoas', 'metodo' => 'salvarCliente'],
    'buscar_pendencias' => ['controller' => 'pessoas', 'metodo' => 'buscarPendencias'],
    'carregar_pessoas' => ['controller' => 'pessoas', 'metodo' => 'carregar'],
    
    // Ações de produtos
    'buscar_produtos' => ['controller' => 'produtos', 'metodo' => 'buscar'],
    'detalhes_produto' => ['controller' => 'produtos', 'metodo' => 'detalhes'],
    'adicionar_carrinho' => ['controller' => 'produtos', 'metodo' => 'adicionarAoCarrinho'],
    'obter_carrinho' => ['controller' => 'produtos', 'metodo' => 'obterCarrinhoJson'],
    'limpar_carrinho' => ['controller' => 'produtos', 'metodo' => 'limparCarrinho'],
    'remover_carrinho' => ['controller' => 'produtos', 'metodo' => 'removerDoCarrinho'],
    'atualizar_quantidade_carrinho' => ['controller' => 'produtos', 'metodo' => 'atualizarQuantidadeCarrinho'],
    
    // Ações de pedidos
    'buscar_pedidos' => ['controller' => 'pedidos', 'metodo' => 'buscarPedidos'],
    'obter_condicoes_pagamento' => ['controller' => 'pedidos', 'metodo' => 'obterCondicoesPagamento'],
    'novo_pedido' => ['controller' => 'pedidos', 'metodo' => 'novoJson'],
    'selecionar_cliente' => ['controller' => 'pedidos', 'metodo' => 'selecionarCliente'],
	'validar_cliente_inadimplencia' => ['controller' => 'pedidos', 'metodo' => 'validarClienteV0603'],
	'validar_cliente_antes_selecao' => ['controller' => 'pedidos', 'metodo' => 'validarClienteAntesSelecao'],
    'adicionar_carrinho_pedido' => ['controller' => 'pedidos', 'metodo' => 'adicionarCarrinhoAoPedido'],
    'remover_item_pedido' => ['controller' => 'pedidos', 'metodo' => 'removerItem'],
    'finalizar_pedido' => ['controller' => 'pedidos', 'metodo' => 'finalizar'],
    'salvar_pedido' => ['controller' => 'pedidos', 'metodo' => 'salvar'],
    'obter_pedido_atual' => ['controller' => 'pedidos', 'metodo' => 'obterPedidoAtualJson'],
    'adicionar_item_pedido_direto' => ['controller' => 'pedidos', 'metodo' => 'adicionarItemPedidoDireto'],
    'editar_item_pedido' => ['controller' => 'pedidos', 'metodo' => 'editarItemPedido'],
    'remover_item_pedido_direto' => ['controller' => 'pedidos', 'metodo' => 'removerItemPedidoDireto'],
    'detalhes_pedido' => ['controller' => 'pedidos', 'metodo' => 'obterDetalhes'],
    'verificar_sessao_debug' => ['controller' => 'pedidos', 'metodo' => 'verificarSessao'],
	'obter_limite_desconto' => ['controller' => 'pedidos', 'metodo' => 'obterLimiteDescontoUsuario'],
    
    // Ações de relatórios
    'vendas_periodo' => ['controller' => 'relatorios', 'metodo' => 'vendasPorPeriodo'],
    'top_produtos' => ['controller' => 'relatorios', 'metodo' => 'topProdutos'],
    'vendedores' => ['controller' => 'relatorios', 'metodo' => 'vendedores'],
    'exportar_relatorio' => ['controller' => 'relatorios', 'metodo' => 'exportar'],
    'metricas_tempo_real' => ['controller' => 'relatorios', 'metodo' => 'metricasTempoReal'],
    
    // Autenticação
    'logout' => ['controller' => 'auth', 'metodo' => 'logout']
];
        
        // Verificar se rota existe
        if (!isset($rotas[$action])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Ação não encontrada']);
            exit;
        }
        
        $rota = $rotas[$action];
        $nomeController = $rota['controller'];
        $metodo = $rota['metodo'];
        
        // Executar ação no controller apropriado
        if (isset($controllers[$nomeController])) {
            $controller = $controllers[$nomeController];
            
            if (method_exists($controller, $metodo)) {
                $controller->$metodo();
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Método não encontrado']);
                exit;
            }
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Controller não encontrado']);
            exit;
        }
    }
}
?>