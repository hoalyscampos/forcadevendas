                <div class="dashboard-hero">
                    <div class="hero-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h2>Olá! <?php echo htmlspecialchars($userName); ?>!</h2>
                    <p>Sistema de Força de Vendas</p>
                </div>

                <div class="main-menu">
                    <?php foreach ($menuData as $menu): ?>
                    <button class="menu-item <?php echo $menu['id']; ?>" onclick="showScreen('<?php echo $menu['id']; ?>')">
                        <div class="menu-icon">
                            <i class="<?php echo $menu['icone']; ?>"></i>
                        </div>
                        <div class="menu-title"><?php echo $menu['titulo']; ?></div>
                        <div class="menu-subtitle"><?php echo $menu['subtitulo']; ?></div>
                        <?php if ($menu['contador']): ?>
                        <div style="font-size: 10px; color: var(--accent-color); margin-top: 5px;">
                            <?php echo $menu['contador']; ?> <?php echo $menu['id'] === 'pessoas' ? 'pessoas' : 'itens'; ?>
                        </div>
                        <?php endif; ?>
                    </button>
                    <?php endforeach; ?>
                </div>
