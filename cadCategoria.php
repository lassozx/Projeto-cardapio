<?php
session_start();
ob_start();
require_once __DIR__ . '/app/Config/Conn.php';
require_once __DIR__ . '/app/Helpers/seguranca.php';
require_once __DIR__ . '/app/Models/Categorias.php';

$mensagemErro = '';

exigirAdministrador();
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Categorias</title>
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
        $dados = new Categorias();
        $dados->formData = $formData;

        try {
            if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)$_POST['csrf_token'])) {
                throw new RuntimeException('Sessão expirada. Atualize a página e tente novamente.');
            }

            $retorno = $dados->createComImagem();

            if ($retorno) {
                $_SESSION['msg'] = 'Registro cadastrado com sucesso!';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: listCategoria.php');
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
            <h2>Cadastrar Categorias</h2>
            <a href="listCategoria.php" class="btn-novo">
                <i class="fa-solid fa-list"></i> Ver Listagem
            </a>
        </div>

        <form action="" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <label for="nome">Nome:</label>
            <input type="text" id="nome" name="nome" placeholder="Digite o nome da categoria" required>

            <label for="descricao">Descrição:</label>
            <input type="text" id="descricao" name="descricao" placeholder="Digite a descrição">

            <button type="submit" name="btnSalvar" value="1" class="btn-salvar">
                <i class="fa-solid fa-floppy-disk"></i> Salvar Registro
            </button>
        </form>
    </main>

    <?php include_once __DIR__ . '/footer.php'; ?>
</body>

</html>