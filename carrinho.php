<?php
session_start();
require_once __DIR__ . '/app/Config/Conn.php';
require_once __DIR__ . '/app/Models/Produtos.php';
require_once __DIR__ . '/app/Models/Vendas.php';

if (empty($_SESSION['usuario_id'])) {
    $_SESSION['mensagem_login'] = 'Faça login para continuar no carrinho.';
    header('Location: login.php');
    exit;
}

if (!isset($_SESSION['carrinho'])) {
    $_SESSION['carrinho'] = [];
}

$mensagem = $_SESSION['mensagem_carrinho'] ?? '';
unset($_SESSION['mensagem_carrinho']);

$produtoModel = new Produtos();
$vendaModel = new Vendas();
$usuarioLogadoId = (int)($_SESSION['usuario_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = (string)($_POST['acao'] ?? '');
    $idProduto = (int)($_POST['id_produto'] ?? 0);

    if ($acao === 'adicionar') {
        if ($idProduto <= 0) {
            $mensagem = 'Produto inválido.';
        } else {
            $quantidade = max(1, (int)($_POST['quantidade'] ?? 1));
            $produto = $produtoModel->findById($idProduto);

            if ($produto && (int)$produto['disponivel'] === 1) {
                if (!isset($_SESSION['carrinho'][$idProduto])) {
                    $_SESSION['carrinho'][$idProduto] = [
                        'id_produto' => $idProduto,
                        'quantidade' => 0,
                        'nome' => $produto['nome'],
                        'preco' => (float)$produto['preco'],
                        'foto' => $produto['foto'] ?? '',
                    ];
                }

                $_SESSION['carrinho'][$idProduto]['quantidade'] += $quantidade;
                $mensagem = 'Produto adicionado ao carrinho com sucesso!';
            } else {
                $mensagem = 'Produto indisponível no momento.';
            }
        }
    }

    if ($acao === 'remover') {
        if ($idProduto > 0) {
            unset($_SESSION['carrinho'][$idProduto]);
        }
        $mensagem = 'Produto removido do carrinho.';
    }

    if ($acao === 'atualizar') {
        if ($idProduto > 0) {
            $quantidade = max(0, (int)($_POST['quantidade'] ?? 0));

            if ($quantidade <= 0) {
                unset($_SESSION['carrinho'][$idProduto]);
                $mensagem = 'Produto removido do carrinho.';
            } else {
                if (isset($_SESSION['carrinho'][$idProduto])) {
                    $_SESSION['carrinho'][$idProduto]['quantidade'] = $quantidade;
                    $mensagem = 'Quantidade atualizada.';
                }
            }
        }
    }

    if ($acao === 'limpar') {
        $_SESSION['carrinho'] = [];
        $mensagem = 'Carrinho limpo.';
    }

    if ($acao === 'finalizar_pedido') {
        if (empty($_SESSION['carrinho'])) {
            $mensagem = 'Seu carrinho está vazio.';
        } else {
            $usuarioId = (int)($_SESSION['usuario_id'] ?? 0);

            if ($usuarioId <= 0) {
                $mensagem = 'Faça login para concluir o pedido.';
            } else {
                try {
                    $vendaId = $vendaModel->registrarVenda($usuarioId, $_SESSION['carrinho']);
                    $_SESSION['carrinho'] = [];
                    $mensagem = 'Pedido concluído com sucesso! Número da venda: #' . $vendaId;
                } catch (Throwable $e) {
                    $mensagem = 'Não foi possível concluir o pedido: ' . $e->getMessage();
                }
            }
        }
    }

    if ($mensagem !== '') {
        $_SESSION['mensagem_carrinho'] = $mensagem;
        header('Location: carrinho.php');
        exit;
    }
}

$itensCarrinho = [];
$totalCarrinho = 0.0;

foreach ($_SESSION['carrinho'] as $idProdutoCarrinho => $item) {
    $produto = $produtoModel->findById((int)$idProdutoCarrinho);

    if (!$produto || (int)$produto['disponivel'] !== 1) {
        unset($_SESSION['carrinho'][$idProdutoCarrinho]);
        continue;
    }

    $quantidade = max(1, (int)($item['quantidade'] ?? 1));
    $subtotal = (float)$produto['preco'] * $quantidade;
    $itensCarrinho[] = [
        'id' => (int)$produto['id_produto'],
        'nome' => $produto['nome'],
        'foto' => $produto['foto'] ?? '',
        'preco' => (float)$produto['preco'],
        'quantidade' => $quantidade,
        'subtotal' => $subtotal,
    ];

    $totalCarrinho += $subtotal;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrinho</title>
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
</head>
<body>
    <?php include_once __DIR__ . '/header.php'; ?>

    <main class="container carrinho-container">
        <div class="titulo-secao">
            <h2>Seu Carrinho</h2>
            <p>Revise os itens e finalize seu pedido.</p>
        </div>

        <?php if (!empty($mensagem)): ?>
            <div class="alerta-carrinho">
                <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if (empty($itensCarrinho)): ?>
            <div class="carrinho-vazio">
                <i class="fa-solid fa-cart-shopping"></i>
                <h3>Seu carrinho está vazio</h3>
                <p>Escolha algum item do cardápio para continuar.</p><br>
                <a href="index.php" class="btn-voltar">Ver cardápio</a>
            </div>
        <?php else: ?>
            <div class="carrinho-layout">
                <section class="lista-itens-carrinho">
                    <?php foreach ($itensCarrinho as $item): ?>
                        <article class="item-carrinho">
                            <?php $fotoItem = !empty($item['foto']) ? 'assets/img/produtos/' . rawurlencode(basename($item['foto'])) : 'assets/img/produtos/sem_foto.jpg'; ?>
                            <img src="<?= $fotoItem ?>" alt="<?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?>" onerror="this.onerror=null;this.src='assets/img/produtos/sem_foto.jpg'">

                            <div class="detalhes-item">
                                <h3><?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p>Preço unitário: <strong>R$ <?= number_format($item['preco'], 2, ',', '.') ?></strong></p>

                                <div class="acoes-item">
                                    <form method="POST" action="carrinho.php" class="form-quantidade">
                                        <input type="hidden" name="acao" value="atualizar">
                                        <input type="hidden" name="id_produto" value="<?= (int)$item['id'] ?>">
                                        <label for="q-<?= (int)$item['id'] ?>">Quantidade</label>
                                        <input id="q-<?= (int)$item['id'] ?>" type="number" name="quantidade" min="0" max="8" value="<?= (int)$item['quantidade'] ?>">
                                        <button type="submit" class="btn-quantidade">Atualizar</button>
                                    </form>

                                    <form method="POST" action="carrinho.php">
                                        <input type="hidden" name="acao" value="remover">
                                        <input type="hidden" name="id_produto" value="<?= (int)$item['id'] ?>">
                                        <button type="submit" class="btn-remover">Remover</button>
                                    </form>
                                </div>
                            </div>

                            <div class="subtotal-item">
                                <span>Subtotal</span>
                                <strong>R$ <?= number_format($item['subtotal'], 2, ',', '.') ?></strong>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>

                <aside class="resumo-carrinho">
                    <h3 class="titulo-resumo">Resumo do pedido</h3>   
                    <div class="linha-resumo">
                        <span>Total:</span>
                        <strong>R$ <?= number_format($totalCarrinho, 2, ',', '.') ?></strong>
                    </div>
                    <div class="linha-resumo">
                        <span>Itens:</span>
                        <strong><?= array_sum(array_map(fn($item) => (int)$item['quantidade'], $itensCarrinho)) ?></strong>
                    </div>
                    <div class="linha-resumo">
                        <span>Cliente: <?= htmlspecialchars((string)($_SESSION['usuario_nome'] ?? 'Usuário'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <form method="POST" action="carrinho.php">
                        <input type="hidden" name="acao" value="limpar">
                        <button type="submit" class="btn-limpar">Limpar carrinho</button>
                    </form>

                    <form method="POST" action="carrinho.php">
                        <input type="hidden" name="acao" value="finalizar_pedido">
                        <button type="submit" class="btn-finalizar">Finalizar pedido</button>
                    </form>
                </aside>
            </div>
        <?php endif; ?>
    </main>

    <?php include_once __DIR__ . '/footer.php'; ?>
</body>
</html>