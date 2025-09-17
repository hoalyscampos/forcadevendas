                <div class="card">
                    <div class="card-header">
                        <div class="card-title">Vendas do Mês</div>
                    </div>
                    <div style="font-size: 32px; font-weight: bold; color: #27ae60; text-align: center; padding: 20px;">
                        R$ <?php echo number_format($relatoriosData['vendas_mes']['valor_total'], 2, ',', '.'); ?>
                    </div>
                    <div style="font-size: 14px; color: #7f8c8d; text-align: center;">
                        <i class="fas fa-arrow-up" style="color: #27ae60;"></i> +<?php echo $relatoriosData['vendas_mes']['crescimento']; ?>% em relação ao mês passado
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div class="card-title">Estatísticas</div>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                        <div style="text-align: center; padding: 15px;">
                            <div style="font-size: 24px; font-weight: bold; color: #3498db;"><?php echo $relatoriosData['estatisticas']['pedidos']['total']; ?></div>
                            <div style="font-size: 12px; color: #7f8c8d;">Pedidos</div>
                        </div>
                        <div style="text-align: center; padding: 15px;">
                            <div style="font-size: 24px; font-weight: bold; color: #e74c3c;"><?php echo $relatoriosData['estatisticas']['clientes']['total']; ?></div>
                            <div style="font-size: 12px; color: #7f8c8d;">Clientes</div>
                        </div>
                        <div style="text-align: center; padding: 15px;">
                            <div style="font-size: 24px; font-weight: bold; color: #f39c12;">R$ <?php echo number_format($relatoriosData['estatisticas']['financeiro']['ticket_medio'], 0); ?></div>
                            <div style="font-size: 12px; color: #7f8c8d;">Ticket Médio</div>
                        </div>
                        <div style="text-align: center; padding: 15px;">
                            <div style="font-size: 24px; font-weight: bold; color: #9b59b6;"><?php echo $relatoriosData['vendas_mes']['percentual_meta']; ?>%</div>
                            <div style="font-size: 12px; color: #7f8c8d;">Meta Alcançada</div>
                        </div>
                    </div>
                </div>
