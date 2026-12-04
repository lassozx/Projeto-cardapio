<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/app/Config/Conn.php';
require_once __DIR__ . '/app/Helpers/seguranca.php';
require_once __DIR__ . '/app/Models/Produtos.php';
require_once __DIR__ . '/app/Models/Categorias.php';

exigirAdministrador();

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

$categorias = (new Categorias())->all();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['msg'] = 'ID de produto inválido.';
    header('Location: listProduto.php');
    exit;
}

$model = new Produtos();
$registro = $model->findById((int) $id);
if (!$registro) {
    $_SESSION['msg'] = 'Produto não encontrado.';
    header('Location: listProduto.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Solicitação inválida.');
    }

    $nome = trim((string)($_POST['nome'] ?? ''));
    $descricao = trim((string)($_POST['descricao'] ?? ''));
    $preco = $_POST['preco'] ?? '';
    $categoria = $_POST['categoria'] ?? '';
    $disponivel = $_POST['disponivel'] ?? '';

    if ($nome === '' || !is_numeric($preco) || (float)$preco < 0 || !ctype_digit((string)$categoria) || (int)$categoria < 1 || !in_array((string)$disponivel, ['0', '1'], true)) {
        $erro = 'Confira os campos e tente novamente.';
    } else {
        try {
            $model->formData = [
                'nome' => $nome,
                'descricao' => $descricao,
                'preco' => $preco,
                'categoria' => (int)$categoria,
                'disponivel' => (string)$disponivel,
            ];

            $atualizado = $model->update((int) $id);
        } catch (Throwable $ex) {
            $erro = $ex->getMessage();
            $atualizado = false;
        }

        if ($atualizado) {
            $_SESSION['msg'] = 'Produto atualizado com sucesso.';
            header('Location: listProduto.php');
            exit;
        }

        if ($erro === '') {
            $erro = 'Não foi possível atualizar o produto.';
        }
    }

    $registro = array_merge($registro, [
        'nome' => $nome,
        'descricao' => $descricao,
        'preco' => $preco,
        'categoria' => $categoria,
        'disponivel' => $disponivel,
    ]);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Editar produto</title>
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/cadastro.css">
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
</head>

<body><?php include 'header.php'; ?>
    <main class="form-container">
        <div class="acoes">
            <h2>Editar produto #<?= (int) $id ?></h2><a class="btn-novo" href="listProduto.php">Voltar à lista</a>
        </div><?php if ($erro): ?>
        <p role="alert"><?= e($erro) ?></p><?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= (int)$id ?>">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

            <div class="preview-box">
                <label>Foto atual:</label>
                <img id="preview"
                    src="<?= !empty($registro['foto']) ? 'assets/img/produtos/' . rawurlencode(basename($registro['foto'])) : 'assets/img/produtos/sem_foto.jpg' ?>"
                    alt="Foto do produto" style="max-width:160px">
            </div>

            <label for="foto">Trocar foto (opcional)</label>
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp,image/gif">

            <label for="nome">Nome</label>
            <input id="nome" name="nome" required maxlength="80" value="<?= e($registro['nome']) ?>">

            <label for="descricao">Descrição</label>
            <textarea id="descricao" name="descricao" maxlength="300"><?= e($registro['descricao']) ?></textarea>

            <label for="preco">Preço (R$)</label>
            <input type="number" id="preco" name="preco" min="0" step="0.01" required value="<?= e($registro['preco']) ?>">

            <label for="categoria">Categoria</label>
            <select id="categoria" name="categoria" required>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?= (int)$cat['id_categoria'] ?>"
                        <?= ((int)($registro['id_categoria'] ?? 0) === (int)$cat['id_categoria']) ? 'selected' : '' ?>>
                        <?= e($cat['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="disponivel">Disponibilidade</label>
            <select id="disponivel" name="disponivel">
                <option value="1" <?= ((int)($registro['disponivel'] ?? 0) === 1) ? 'selected' : '' ?>>Disponível</option>
                <option value="0" <?= ((int)($registro['disponivel'] ?? 0) === 0) ? 'selected' : '' ?>>Indisponível</option>
            </select>

            <button class="btn-salvar" type="submit">Salvar alterações</button>
        </form>
    </main><?php include 'footer.php'; ?>
    <script>
    const campoFoto = document.getElementById('foto');
    const preview = document.getElementById('preview');
    if (campoFoto && preview) {
        campoFoto.addEventListener('change', () => {
            const arquivo = campoFoto.files[0];
            if (arquivo) {
                const leitor = new FileReader();
                leitor.onload = e => preview.src = e.target.result;
                leitor.readAsDataURL(arquivo);
            }
        });
    }
    </script>
</body>

</html>