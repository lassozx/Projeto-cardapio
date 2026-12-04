<?php
session_start();
ob_start();
require_once __DIR__ . '/app/Config/Conn.php';
require_once __DIR__ . '/app/Helpers/seguranca.php';
require_once __DIR__ . '/app/Models/Usuarios.php';

$mensagemErro = '';

exigirAdministrador();

$estados = [
    'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'
];
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Usuário</title>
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
        $dados = new Usuarios();
        $dados->formData = $formData;

        try {
            if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)$_POST['csrf_token'])) {
                throw new RuntimeException('Sessão expirada. Atualize a página e tente novamente.');
            }

            $retorno = $dados->createComImagem();

            if ($retorno) {
                $_SESSION['msg'] = 'Registro cadastrado com sucesso!';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: listUsuario.php');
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
            <h2>Cadastrar Usuário</h2>
            <a href="listUsuario.php" class="btn-novo">
                <i class="fa-solid fa-list"></i> Ver Listagem
            </a>
        </div>

        <form action="" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <label for="nome">Nome:</label>
            <input type="text" id="nome" name="nome" placeholder="Digite o nome completo" required>

            <label for="email">E-mail:</label>
            <input type="email" id="email" name="email" placeholder="Digite o e-mail" required>

            <label for="senha">Senha:</label>
            <input type="password" id="senha" name="senha" placeholder="Digite a senha" required minlength="6" maxlength="255">

            <label for="cep">CEP:</label>
            <input type="text" id="cep" name="cep" placeholder="Digite o CEP" maxlength="9">

            <label for="logradouro">Logradouro:</label>
            <input type="text" id="logradouro" name="logradouro" placeholder="Rua, avenida, etc." maxlength="255">

            <label for="numero">Número:</label>
            <input type="text" id="numero" name="numero" placeholder="Número da residência" maxlength="20">

            <label for="complemento">Complemento:</label>
            <input type="text" id="complemento" name="complemento" placeholder="Apartamento, bloco, etc." maxlength="100">

            <label for="bairro">Bairro:</label>
            <input type="text" id="bairro" name="bairro" placeholder="Digite o bairro" maxlength="100">

            <label for="cidade">Cidade:</label>
            <input type="text" id="cidade" name="cidade" placeholder="Digite a cidade" maxlength="100">

            <label for="estado">Estado:</label>
            <select id="estado" name="estado">
                <option value="">Selecione o estado</option>
                <?php foreach ($estados as $estado): ?>
                    <option value="<?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>

            <label for="foto">Foto de Perfil:</label>
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp,image/gif">

            <div class="preview-box">
                <label>Pré-visualização:</label>
                <img id="preview" src="assets/img/fotos/sem_foto.jpg" alt="Preview da Imagem" onclick="abrirZoom()">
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
            preview.src = 'assets/img/fotos/sem_foto.jpg';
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

    const cepInput = document.getElementById('cep');
    const logradouroInput = document.getElementById('logradouro');
    const bairroInput = document.getElementById('bairro');
    const cidadeInput = document.getElementById('cidade');
    const estadoSelect = document.getElementById('estado');

    if (cepInput) {
        cepInput.addEventListener('blur', function () {
            const cep = this.value.replace(/\D/g, '');
            if (cep.length !== 8) {
                return;
            }

            fetch(`https://viacep.com.br/ws/${cep}/json/`)
                .then(response => response.json())
                .then(data => {
                    if (data.erro) {
                        alert('CEP não encontrado.');
                        return;
                    }

                    if (logradouroInput) logradouroInput.value = data.logradouro || '';
                    if (bairroInput) bairroInput.value = data.bairro || '';
                    if (cidadeInput) cidadeInput.value = data.localidade || '';
                    if (estadoSelect) {
                        const uf = data.uf || '';
                        const optionExists = [...estadoSelect.options].some(opt => opt.value === uf);
                        if (optionExists) {
                            estadoSelect.value = uf;
                        }
                    }
                })
                .catch(() => {
                    alert('Não foi possível buscar o endereço do CEP informado.');
                });
        });
    }
    </script>
</body>

</html>