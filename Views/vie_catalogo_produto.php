                <div style="display: flex; gap: 10px; margin-bottom: 20px;">
                    <select class="form-control" id="tipoBuscaCatalogo" style="flex: 0 0 140px; padding: 15px 10px 15px 15px; border: 2px solid #ecf0f1; border-radius: 12px; font-size: 16px; background: white; height: 52px;">
                        <option value="">Todos os campos</option>
                        <option value="descricao">Descrição</option>
                        <option value="codigo">Código</option>
                        <option value="grupo">Grupo</option>
                        <option value="marca">Marca</option>
                    </select>
                    <div class="search-container" style="flex: 1;">
                        <input type="text" class="search-input" placeholder="Buscar produto..." id="searchCatalogo">
                        <button class="search-btn" onclick="buscarCatalogo()">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>

                <div id="catalogoList">
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <p>Digite um termo de busca para encontrar produtos</p>
                        <p style="font-size: 14px;">Clique em um produto para adicionar ao carrinho</p>
                    </div>
                </div>

                <div class="pagination" id="catalogoPagination" style="display: none;">
                    <button onclick="buscarCatalogo(paginaAtualCatalogo - 1)" id="btnAnteriorCatalogo" disabled>
                        <i class="fas fa-chevron-left"></i> Anterior
                    </button>
                    <div class="page-info" id="paginaInfoCatalogo">
                        Página 1 de 1
                    </div>
                    <button onclick="buscarCatalogo(paginaAtualCatalogo + 1)" id="btnProximoCatalogo">
                        Próximo <i class="fas fa-chevron-right"></i>
                    </button>
                </div>

                <button class="floating-btn" onclick="showCart()" id="cartBtnCatalogo" style="display: none;">
                    <i class="fas fa-shopping-cart"></i>
                    <span id="cartCountCatalogo" style="position: absolute; top: 5px; right: 5px; background: white; color: #e74c3c; border-radius: 50%; width: 20px; height: 20px; font-size: 12px; display: none; align-items: center; justify-content: center;">0</span>
                </button>
