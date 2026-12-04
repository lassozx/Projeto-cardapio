<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $paginaAtual = basename($_SERVER['PHP_SELF'] ?? 'index.php');
    require_once __DIR__ . '/app/Helpers/seguranca.php';
    $usuarioLogado = !empty($_SESSION['usuario_id']);
    $usuarioEhAdmin = usuarioLogadoEhAdmin();
?>
    <header class="header">
        <a href="index.php" class="logo" aria-label="Voltar para a página inicial">
            <i class="fa-solid fa-utensils" id="home"></i> Lasso
        </a>
        <nav class="nav-menu">
            <?php if ($usuarioLogado): ?>
                <a href="index.php" class="<?= $paginaAtual === 'index.php' ? 'active' : '' ?>">
                    <i class="fa-solid fa-house"></i> Início
                </a>

                <?php if ($usuarioEhAdmin): ?>
                    <a href="listUsuario.php" class="<?= $paginaAtual === 'listUsuario.php' ? 'active' : '' ?>">
                        <i class="fa-solid fa-users"></i> Usuários
                    </a>
                    <a href="./listProduto.php" class="<?= $paginaAtual === 'listProduto.php' ? 'active' : '' ?>">
                        <i class="fa-solid fa-store"></i> Produtos
                    </a>
                    <a href="./listCategoria.php" class="<?= $paginaAtual === 'listCategoria.php' ? 'active' : '' ?>">
                        <i class="fa-solid fa-list"></i> Categorias
                    </a>
                <?php endif; ?>

                <a href="./carrinho.php" class="<?= $paginaAtual === 'carrinho.php' ? 'active' : '' ?>">
                    <i class="fa-solid fa-shopping-cart"></i> Carrinho
                    <?php $qtdCarrinho = isset($_SESSION['carrinho']) ? array_sum(array_map(fn($item) => (int)($item['quantidade'] ?? 0), $_SESSION['carrinho'])) : 0; ?>
                    <?php if ($qtdCarrinho > 0): ?>
                        <span class="badge-carrinho"><?= (int)$qtdCarrinho ?></span>
                    <?php endif; ?>
                </a>

                <a href="logout.php" class="<?= $paginaAtual === 'logout.php' ? 'active' : '' ?>">
                    <i class="fa-solid fa-right-from-bracket"></i> Sair
                </a>
            <?php else: ?>
                <a href="login.php" class="<?= $paginaAtual === 'login.php' ? 'active' : '' ?>">
                    <i class="fa-solid fa-right-to-bracket"></i> Login
                </a>
            <?php endif; ?>
        </nav>
    </header>