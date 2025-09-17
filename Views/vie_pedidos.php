<!-- Filtros Ultra-Compactos para Mobile -->
<div class="card" style="margin-bottom: 15px;">
    <div class="card-header" style="padding: 8px 12px;">
        <div class="card-title" style="margin: 0; font-size: 14px;">Filtros de Pesquisa</div>
    </div>
    <div style="padding: 8px 12px;">
        <!-- Primeira linha: Datas (espaçamento reduzido) -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 6px;">
            <div>
                <label class="form-label" style="font-size: 12px; margin-bottom: 2px; display: block;">Data Início</label>
                <input type="date" id="dataInicioPedidos" class="form-control" style="padding: 6px 8px; font-size: 14px; height: 36px;">
            </div>
            <div>
                <label class="form-label" style="font-size: 12px; margin-bottom: 2px; display: block;">Data Fim</label>
                <input type="date" id="dataFimPedidos" class="form-control" style="padding: 6px 8px; font-size: 14px; height: 36px;">
            </div>
        </div>
        
        <!-- Segunda linha: Cliente e Status (espaçamento reduzido) -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 6px;">
            <div>
                <label class="form-label" style="font-size: 12px; margin-bottom: 2px; display: block;">Cliente (opcional)</label>
                <input type="text" id="clienteFiltro" class="form-control" style="padding: 6px 8px; font-size: 14px; height: 36px;" placeholder="Toque para selecionar" readonly onclick="abrirSeletorClienteFiltro()">
                <input type="hidden" id="clienteFiltroId" value="">
            </div>
            <div>
                <label class="form-label" style="font-size: 12px; margin-bottom: 2px; display: block;">Status</label>
                <select id="filtroStatus" class="form-control" style="padding: 6px 8px; font-size: 14px; height: 36px;">
                    <option value="">Todos os Status</option>
                    <option value="P">Pendente</option>
                    <option value="A">Aguardando Liberação</option>
                    <option value="1">Aprovado/Faturado</option>
                    <option value="3">Cancelado</option>
                </select>
            </div>
        </div>
        
        <!-- Botões (espaçamento reduzido) -->
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 6px; margin-top: 8px;">
            <button class="btn btn-primary" onclick="buscarPedidos()" style="padding: 8px 12px; font-size: 14px; height: 36px;">
                <i class="fas fa-search"></i> Buscar Pedidos
            </button>
            <button class="btn btn-secondary" onclick="limparFiltrosPedidos()" style="padding: 8px 12px; font-size: 14px; height: 36px;">
                <i class="fas fa-eraser"></i> Limpar
            </button>
        </div>
    </div>
</div>

    <!-- Lista de Pedidos -->
    <div id="pedidosList">
        <div class="empty-state">
            <i class="fas fa-clipboard-list"></i>
            <p>Selecione as datas e clique em "Buscar Pedidos" para visualizar</p>
            <p style="font-size: 14px;">Você pode filtrar por cliente específico ou deixar em branco para ver todos</p>
        </div>
    </div>

    <!-- PaginaÃ§Ã£o -->
    <div class="pagination" id="pedidosPagination" style="display: none;">
        <button onclick="buscarPedidos(paginaAtualPedidos - 1)" id="btnAnteriorPedidos" disabled>
            <i class="fas fa-chevron-left"></i> Anterior
        </button>
        <div class="page-info" id="paginaInfoPedidos">
            Página 1 de 1
        </div>
        <button onclick="buscarPedidos(paginaAtualPedidos + 1)" id="btnProximoPedidos">
            Próximo <i class="fas fa-chevron-right"></i>
        </button>
    </div>

    <!-- BotÃ£o para novo pedido -->
    <button class="floating-btn" onclick="novoPedido()">
        <i class="fas fa-plus"></i>
    </button>
