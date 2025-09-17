<?php
/**
 * /models/mod_relatorios.php
 * Model de Relatórios
 */

class RelatoriosModel {
    
    public function obterVendasMes($mes = null, $ano = null) {
        // Dados fictícios para demonstração
        return [
            'valor_total' => 45230.00,
            'crescimento' => 15, // % em relação ao mês anterior
            'periodo' => $mes ? date('m/Y', mktime(0, 0, 0, $mes, 1, $ano)) : date('m/Y'),
            'meta' => 50000.00,
            'percentual_meta' => 90.46
        ];
    }
    
    public function obterEstatisticasGerais() {
        return [
            'pedidos' => [
                'total' => 127,
                'pendentes' => 5,
                'finalizados' => 120,
                'cancelados' => 2
            ],
            'clientes' => [
                'total' => 23,
                'ativos' => 20,
                'inativos' => 3
            ],
            'produtos' => [
                'total' => 156,
                'ativos' => 148,
                'estoque_baixo' => 8
            ],
            'financeiro' => [
                'ticket_medio' => 356.00,
                'faturamento_mes' => 45230.00,
                'receber' => 12500.00,
                'vencidas' => 3200.00
            ]
        ];
    }
    
    public function obterTopProdutos($limite = 10) {
        return [
            ['nome' => 'BACON', 'quantidade' => 85, 'valor' => 2167.50],
            ['nome' => 'CARCAÇA SUÍNA', 'quantidade' => 72, 'valor' => 1079.28],
            ['nome' => 'BISTECA SUÍNA', 'quantidade' => 64, 'valor' => 1407.36],
            ['nome' => 'BARRIGA', 'quantidade' => 58, 'valor' => 1360.10],
            ['nome' => 'BACON PEDAÇO', 'quantidade' => 45, 'valor' => 1214.55],
            ['nome' => 'CARCAÇA SUÍNA CARIOCA', 'quantidade' => 38, 'valor' => 645.62],
            ['nome' => 'BANHA SUÍNA LÍQUIDA', 'quantidade' => 28, 'valor' => 485.24],
            ['nome' => 'BANHA', 'quantidade' => 22, 'valor' => 252.78]
        ];
    }
    
    public function obterVendasPorPeriodo($dataInicio, $dataFim) {
        // Simular dados por período
        $dias = [];
        $inicio = new DateTime($dataInicio);
        $fim = new DateTime($dataFim);
        
        while ($inicio <= $fim) {
            $dias[] = [
                'data' => $inicio->format('Y-m-d'),
                'data_formatada' => $inicio->format('d/m'),
                'valor' => rand(800, 2500),
                'pedidos' => rand(3, 15)
            ];
            $inicio->add(new DateInterval('P1D'));
        }
        
        return $dias;
    }
    
    public function obterVendasPorVendedor($periodo = 30) {
        return [
            ['vendedor' => 'Administrador', 'pedidos' => 127, 'valor' => 45230.00],
            ['vendedor' => 'João Silva', 'pedidos' => 89, 'valor' => 31450.00],
            ['vendedor' => 'Maria Santos', 'pedidos' => 67, 'valor' => 23890.00]
        ];
    }
    
    public function obterClientesTop($limite = 10) {
        return [
            ['nome' => 'DISTRIBUIDORA ABC LTDA', 'pedidos' => 15, 'valor' => 8900.00],
            ['nome' => 'JOÃO PEREIRA & CIA LTDA', 'pedidos' => 12, 'valor' => 7650.00],
            ['nome' => 'HOALYS MOURA CAMPOS', 'pedidos' => 8, 'valor' => 4320.00],
            ['nome' => 'MARIA SILVA SANTOS', 'pedidos' => 6, 'valor' => 2890.00]
        ];
    }
    
    public function obterAnaliseEstoque() {
        return [
            'produtos_estoque_baixo' => 8,
            'valor_total_estoque' => 156780.00,
            'produtos_zerados' => 2,
            'giro_medio' => 2.5,
            'itens_parados' => 5
        ];
    }
    
    public function obterDashboardData() {
        return [
            'vendas_mes' => $this->obterVendasMes(),
            'estatisticas' => $this->obterEstatisticasGerais(),
            'top_produtos' => array_slice($this->obterTopProdutos(), 0, 5),
            'vendedores' => $this->obterVendasPorVendedor()
        ];
    }
}
?>