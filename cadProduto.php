<?php
session_start();
ob_start();
require_once __DIR__ . '/app/Config/Conn.php';
require_once __DIR__ . '/app/Helpers/seguranca.php';
require_once __DIR__ . '/app/Models/Produtos.php';
require_once __DIR__ . '/app/Models/Categorias.php';

$mensagemErro = '';

exigirAdministrador();

$categorias = (new Categorias())->all();
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Produto</title>
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/cadastro.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
</head>

<body>

    <?php include_once __DIR__ . '/header.php'; ?>

    <?php
    $formData = filter_input_array(INPUT_POST, FILTER_DEFAULT) ?: [];
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($formData['btnSalvar'])) {
        $dados = new Produtos();
        $dados->formData = $formData;

        try {
            if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)$_POST['csrf_token'])) {
                throw new RuntimeException('Sessão expirada. Atualize a página e tente novamente.');
            }

            $retorno = $dados->createComImagem();

            if ($retorno) {
                $_SESSION['msg'] = 'Registro cadastrado com sucesso!';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: listProduto.php');
                exit;
            }

            $_SESSION['msg'] = 'Erro: registro não cadastrado com sucesso.';
        } catch (Throwable $e) {
            $mensagemErro = $e->getMessage();
        }
    }
    ?>

    <div class="msg-alerta">
        <?php if (!empty($mensagemErro)): ?>
            <p role="alert"><?= htmlspecialchars($mensagemErro, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if (isset($_SESSION['msg'])): ?>
            <p><?= htmlspecialchars((string)$_SESSION['msg'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php unset($_SESSION['msg']); ?>
        <?php endif; ?>
    </div>

    <main class="form-container">
        <div class="acoes">
            <h2>Cadastrar Produto</h2>
            <a href="listProduto.php" class="btn-novo">
                <i class="fa-solid fa-list"></i> Ver Listagem
            </a>
        </div>

        <form action="" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <label for="nome">Nome:</label>
            <input type="text" id="nome" name="nome" placeholder="Digite o nome completo" required>

            <label for="descricao">Descrição:</label>
            <input type="text" id="descricao" name="descricao" placeholder="Descrição do produto" maxlength="300">

            <label for="preco">Preço (R$):</label>
            <input type="number" step="0.01" name="preco" id="preco" required placeholder="0.00">

            <label for="categoria">Categoria:</label>
            <select id="categoria" name="categoria" required>
                <option value="">Selecione uma categoria</option>
                <?php foreach ($categorias as $cat): ?>
                <option value="<?= (int)$cat['id_categoria'] ?>">
                    <?= htmlspecialchars($cat['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>

            <label for="disponivel">Disponibilidade:</label>
            <select id="disponivel" name="disponivel" required>
                <option value="1">Disponível</option>
                <option value="0">Indisponível</option>
            </select>

            <label for="foto">Foto do Produto:</label>
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp,image/gif">

            <div class="preview-box">
                <label>Pré-visualização:</label>
                <img id="preview" src="assets/img/produtos/sem_foto.jpg" alt="Preview da Imagem" onclick="abrirZoom()">
            </div>

            <button type="submit" name="btnSalvar" value="1" class="btn-salvar">
                <i class="fa-solid fa-floppy-disk"></i> Salvar Registro
            </button>
        </form>
    </main>

    <!-- Modal de Zoom da Foto -->
    <div id="modalZoom" class="modal-zoom" onclick="fecharZoom(event)">
        <span class="fechar" onclick="fecharZoom(event)">&times;</span>
        <img src="" id="imagemZoom" alt="Imagem Ampliada">
    </div>

    <?php include_once __DIR__ . '/footer.php'; ?>

    <!-- Script de Pré-visualização e Zoom da Imagem -->
    <script>
    const fotoInput = document.getElementById('foto');
    const preview = document.getElementById('preview');
    const modalZoom = document.getElementById('modalZoom');
    const imagemZoom = document.getElementById('imagemZoom');

    fotoInput.addEventListener('change', function() {
        const arquivo = this.files[0];
        if (arquivo) {
            const leitor = new FileReader();
            leitor.onload = function(e) {
                preview.src = e.target.result;
            }
            leitor.readAsDataURL(arquivo);
        } else {
            preview.src = 'assets/img/produtos/sem_foto.jpg';
        }
    });

    function abrirZoom() {
        if (preview.src && !preview.src.includes('sem_foto.jpg')) {
            imagemZoom.src = preview.src;
            modalZoom.style.display = 'flex';
        }
    }

    function fecharZoom(event) {
        if (!event || event.target === modalZoom || event.target.classList.contains('fechar')) {
            modalZoom.style.display = 'none';
        }
    }

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            modalZoom.style.display = 'none';
        }
    });
    </script>
</body>

</html>