<!-- Novo Pedido Screen -->

    <div class="card">
        <div class="card-header">
            <div class="card-title">Dados do Cliente</div>
        </div>
        <div class="form-group">
            <label class="form-label">Cliente</label>
            <input type="text" class="form-control" id="clientePedido" placeholder="Clique para selecionar cliente..." readonly onclick="abrirSeletorCliente()">
        </div>
<!-- Os dados do cliente serÃ£o inseridos aqui via JavaScript -->
    </div>

    <!-- Campo de CondiÃ§Ã£o de Pagamento - ADICIONAR ESTE BLOCO -->
    <div class="form-group" id="condicaoPagamentoGroup" style="display: none;">
        <label class="form-label">
            Condição de Pagamento
            <span style="font-size: 12px; color: #7f8c8d; font-weight: normal;">(obrigatório)</span>
        </label>
        <select class="form-control" id="condicaoPagamento" required>
            <option value="">Selecione a condição de pagamento</option>
        </select>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Observações</div>
        </div>
        <div class="form-group">
            <textarea class="form-control" placeholder="Observações para o pedido" rows="3" id="observacoesPedido"><?php echo htmlspecialchars($pedidoAtual['observacoes']); ?></textarea>
        </div>
    </div>

<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <div class="card-title">Itens do Pedido</div>
        <?php if (!empty($pedidoAtual['itens'])): ?>
        <button class="btn btn-primary" onclick="showScreen('catalogoProdutos')" style="padding: 5px 10px; font-size: 12px;">
            <i class="fas fa-plus"></i> Adicionar Produto
        </button>
        <?php endif; ?>
    </div>
    <div id="itensPedido">
            <?php if (empty($pedidoAtual['itens'])): ?>
       <div class="empty-state">
            <i class="fas fa-shopping-basket"></i>
            <p>Nenhum item adicionado</p>
            <button class="btn" onclick="showScreen('catalogoProdutos')" style="margin-top: 10px;">
                <i class="fas fa-plus"></i> Adicionar Produtos
            </button>
        </div>
            <?php else: ?>
<?php foreach ($pedidoAtual['itens'] as $index => $item): ?>
<div class="cart-item">
    <div class="cart-item-image"><?php echo $item['emoji'] ?? 'ðŸ“¦'; ?></div>
    <div class="cart-item-info">
        <div class="cart-item-name"><?php echo htmlspecialchars($item['nome']); ?></div>
        <div class="cart-item-details" style="font-size: 11px; color: #7f8c8d; margin: 2px 0;">
            Qtd: <?php echo $item['quantidade']; ?> | 
            PM: <?php echo number_format($item['pm'] ?? 1, 3, ',', '.'); ?> | 
            R$: <?php echo number_format($item['preco_unitario'], 2, ',', '.'); ?>
            <?php if (($item['desconto'] ?? 0) > 0): ?>
                | Desc: R$ <?php echo number_format($item['desconto'], 2, ',', '.'); ?>
            <?php endif; ?>
        </div>
        <div style="font-weight: bold; color: #27ae60;">R$ <?php echo number_format($item['valor_total'], 2, ',', '.'); ?></div>
    </div>
    <div style="display: flex; gap: 5px; margin-left: auto;">
        <button class="btn btn-warning" onclick="editarItemPedido(<?php echo $index; ?>)" style="padding: 8px; font-size: 12px;">
            <i class="fas fa-edit"></i>
        </button>
        <button class="btn btn-danger" onclick="removerItemPedido(<?php echo $index; ?>)" style="padding: 8px; font-size: 12px;">
            <i class="fas fa-trash"></i>
        </button>
    </div>
</div>
<?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

<?php if (!empty($pedidoAtual['itens'])): ?>
<div id="totalPedido">
    <?php $total = $pedidosController->calcularTotal($pedidoAtual['itens']); ?>
    <div class="total-section">
        <div class="total-row">
            <span>Subtotal:</span>
            <span id="subtotalPedido">R$ <?php echo number_format($total, 2, ',', '.'); ?></span>
        </div>
        <div class="total-row">
            <span>Desconto:</span>
            <span id="descontoPedido">R$ 0,00</span>
        </div>
        <div class="total-row total-final">
            <span>Total:</span>
            <span id="totalFinalPedido">R$ <?php echo number_format($total, 2, ',', '.'); ?></span>
        </div>
<button class="btn btn-success" onclick="salvarPedido()" style="width: 100%; margin-top: 15px; padding: 15px;">
    <i class="fas fa-save"></i> Salvar Pedido
</button>
    </div>
</div>
<?php endif; ?>
