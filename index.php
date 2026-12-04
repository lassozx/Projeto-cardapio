<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/app/Config/Conn.php';
require_once __DIR__ . '/app/Helpers/seguranca.php';
require_once __DIR__ . '/app/Models/Usuarios.php';
require_once __DIR__ . '/app/Models/Produtos.php';

exigirLogin();

if (!isset($_SESSION['carrinho'])) {
    $_SESSION['carrinho'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'adicionar') {
    $produtoModel = new Produtos();
    $idProduto = (int)($_POST['id_produto'] ?? 0);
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
        $_SESSION['mensagem_carrinho'] = 'Produto adicionado ao carrinho com sucesso!';
    } else {
        $_SESSION['mensagem_carrinho'] = 'Produto indisponível no momento.';
    }

    header('Location: index.php');
    exit;
}

$dados = new Produtos();
$list = $dados->listCardapio();
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cardapio - Painel</title>
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
</head>

<body>

    <?php include_once 'header.php'; ?>

    <main class="container">
        <?php if (!empty($_SESSION['mensagem_carrinho'])): ?>
            <div class="alerta-carrinho" style="margin-bottom: 20px;">
                <?= htmlspecialchars($_SESSION['mensagem_carrinho'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php unset($_SESSION['mensagem_carrinho']); ?>
        <?php endif; ?>

        <div class="titulo-secao">
            <h2>Nosso Cardápio</h2>
        </div>


        <div class="grid-cardapio">
            <?php foreach ($list as $linha) { ?>
            <div class="card-prato">
                <?php $foto = !empty($linha['foto']) ? 'assets/img/produtos/' . rawurlencode(basename($linha['foto'])) : 'assets/img/produtos/sem_foto.jpg' ?>
                <img src="<?= $foto ?>" onerror="this.onerror=null;this.src='assets/img/produtos/sem_foto.jpg'"
                    alt="Foto de <?= htmlspecialchars((string)$linha['nome'], ENT_QUOTES, 'UTF-8') ?>"
                    class="card-imagem">
                <div class="card-conteudo">
                    <div class="card-cabecalho">
                        <h3><?= htmlspecialchars((string)$linha['nome'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <span class="preco">R$ <?= number_format((float)$linha['preco'], 2, ',', '.') ?></span>
                    </div>
                    <p class="descricao"><?= htmlspecialchars((string)$linha['descricao'], ENT_QUOTES, 'UTF-8') ?></p>

                    <div class="acoes-cardapio">
                        <a href="detalhesProduto.php?id=<?= (int)$linha['id_produto'] ?>" class="btn-detalhes">
                            <i class="fa-solid fa-eye"></i>
                            Ver detalhes
                        </a>

                        <form method="POST" action="index.php" class="form-carrinho">
                            <input type="hidden" name="acao" value="adicionar">
                            <input type="hidden" name="id_produto" value="<?= (int)$linha['id_produto'] ?>">
                            <input type="hidden" name="quantidade" value="1">

                            <button type="submit" class="btn-adicionar">
                                <i class="fa-solid fa-cart-plus"></i>
                                Adicionar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>
    </main>

    <?php include_once 'footer.php'; ?>

</body>

</html>