<?php
/**
 * /config/con_validacoes_config.php
 * Configuração das Validações de Vendas
 */

return [
    // ===== VALIDAÇÕES FINANCEIRAS - V06xx =====
    'V0603' => [
        'nome' => 'Venda Cliente com Inadimplência',
        'descricao' => 'Permite vender para clientes com títulos em atraso',
        'mensagem' => 'Cliente possui títulos em atraso há {dias_atraso} dias (limite permitido: {limite_dias} dias). Confirma venda mesmo assim?',
        'tipo_liberacao' => '2', // Tipo financeiro conforme tabela LIBERACOES
        'usa_valor_limite' => true,
        'funcao_validacao' => 'validarClienteInadimplencia',
        'tabela_origem' => 'contas_receber'
    ],
    'V0606' => [
        'nome' => 'Venda Cliente Negativado',
        'descricao' => 'Permite vender para clientes negativado',
        'mensagem' => 'Cliente Negativado pela Empresa.',
        'tipo_liberacao' => '2', // Tipo financeiro conforme tabela LIBERACOES
        'usa_valor_limite' => false,
        'funcao_validacao' => 'validarClienteNegativado',
        'tabela_origem' => 'pessoas'
    ],	
    
    // ===== VALIDAÇÕES DE ESTOQUE - V01xx =====
    'V0109' => [
        'nome' => 'Venda Sem Estoque',
        'descricao' => 'Permite vender produtos sem estoque disponível', 
        'mensagem' => 'Produto {nome_produto} sem estoque disponível. Confirma venda?',
        'tipo_liberacao' => '1', // Tipo estoque
        'usa_valor_limite' => false,
        'funcao_validacao' => 'validarEstoqueProduto',
        'tabela_origem' => 'itens_estoque'
    ],
    
    // ===== VALIDAÇÕES DE DESCONTO - V03xx =====
    'V0301' => [
        'nome' => 'Desconto Superior ao Permitido',
        'descricao' => 'Permite aplicar desconto superior ao limite padrão',
        'mensagem' => 'Desconto de {perc_desconto}% superior ao limite de {limite_desconto}%. Confirma?',
        'tipo_liberacao' => '3', // Tipo desconto
        'usa_valor_limite' => true,
        'funcao_validacao' => 'validarDescontoProduto',
        'tabela_origem' => 'pedidos_itens'
    ],
	
	// ===== VALIDAÇÕES DE DESCONTO - V04xx =====
'V0406' => [
    'nome' => 'Desconto Superior ao Permitido',
    'descricao' => 'Permite aplicar desconto superior ao limite configurado',
    'mensagem' => 'Desconto de {perc_desconto}% superior ao limite de {limite_desconto}%. Confirma mesmo assim?',
    'tipo_liberacao' => '3', // Tipo desconto
    'usa_valor_limite' => true,
    'funcao_validacao' => 'validarDescontoItem',
    'tabela_origem' => 'pedidos_itens'
],
    
    // Outras validações podem ser adicionadas aqui...
];
?>