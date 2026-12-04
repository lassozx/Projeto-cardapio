<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/app/Config/Conn.php';
require_once __DIR__ . '/app/Helpers/seguranca.php';
require_once __DIR__ . '/app/Models/Usuarios.php';

exigirAdministrador();

if (empty($_SESSION['csrf_excluir'])) {
    $_SESSION['csrf_excluir'] = bin2hex(random_bytes(32));
}

$dados = new Usuarios();

// Paginação
$pagina = max(1, isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1);
$limite = 10;
$inicio = ($pagina - 1) * $limite;

$list = $dados->list($inicio, $limite);
$total = $dados->total();
$totalPaginas = ceil($total / $limite);
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Usuários</title>
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/list.css">
    <link rel="stylesheet" href="assets/css/modalMensagem.css">
    <link rel="stylesheet" href="assets/css/modalExcluir.css?v=2">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

</head>

<body>
    <?php include_once 'header.php'; ?>

    <h1 class="titulo-pagina">Lista de Usuários</h1>

    <div class="table-container">
        <div class="toolbar-acoes">
            <a href="./cadUsuario.php" class="btn-novo"><i class="fa fa-plus"></i> Novo</a>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Foto</th>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Endereço</th>
                        <th>Cadastro</th>
                        <th>Atualização</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($list as $linha) { ?>
                    <tr>
                        <td><?= (int)$linha['id_usuario'] ?></td>
                        <td>
                            <?php $foto = !empty($linha['foto']) ? 'assets/img/fotos/' . rawurlencode(basename($linha['foto'])) : 'assets/img/fotos/sem_foto.jpg' ?>
                            <img src="<?= $foto ?>" onerror="this.onerror=null;this.src='assets/img/fotos/sem_foto.jpg'"
                                alt="Foto de <?= htmlspecialchars($linha['nome'], ENT_QUOTES, 'UTF-8') ?>"
                                class="foto-usuario js-foto-zoom"
                                data-nome="<?= htmlspecialchars($linha['nome'], ENT_QUOTES, 'UTF-8') ?>">
                        </td>
                        <td class="nome-usuario"><?= htmlspecialchars($linha['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="email-usuario"><?= htmlspecialchars($linha['email'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="endereco-usuario">
                            <?php
                                $cidade = trim((string)($linha['cidade'] ?? ''));
                                $estado = trim((string)($linha['estado'] ?? ''));
                                $logradouro = trim((string)($linha['logradouro'] ?? ''));
                                $numero = trim((string)($linha['numero'] ?? ''));
                                $bairro = trim((string)($linha['bairro'] ?? ''));
                                $cep = trim((string)($linha['cep'] ?? ''));

                                $endereco = [];
                                if ($logradouro !== '') $endereco[] = $logradouro;
                                if ($numero !== '') $endereco[] = $numero;
                                if ($bairro !== '') $endereco[] = $bairro;
                                if ($cidade !== '' || $estado !== '') $endereco[] = trim($cidade . ' / ' . $estado);
                                if ($cep !== '') $endereco[] = 'CEP ' . $cep;

                                echo htmlspecialchars(!empty($endereco) ? implode(', ', $endereco) : 'Sem endereço', ENT_QUOTES, 'UTF-8');
                            ?>
                        </td>
                        <td><?= date_format(new DateTime($linha['criado_em']), 'd/m/Y H:i:s') ?></td>
                        <td><?= $linha['atualizado_em'] === null ? 'Não atualizado' : (new DateTime($linha['atualizado_em']))->format('d/m/Y H:i:s') ?></td>
                        <td>
                            <div class="acoes-tabela">
                                <a href="editUsuario.php?id=<?= (int)$linha['id_usuario'] ?>" class="btn-edit">
                                    <i class="fa fa-edit"></i> Editar
                                </a>

                                <button type="button" class="btn-delete js-excluir" data-excluir-modal="modalExcluir"
                                    data-excluir-id="<?= (int) $linha['id_usuario'] ?>"
                                    data-excluir-nome="<?= htmlspecialchars((string) $linha['nome'], ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa fa-trash"></i> Excluir
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <div class="paginacao">
            <?php for ($i = 1; $i <= $totalPaginas; $i++) { ?>
            <a href="?pagina=<?= $i ?>" class="<?= ($i == $pagina) ? 'ativo' : '' ?>">
                <?= $i ?>
            </a>
            <?php } ?>
        </div>
    </div>

    <!-- Modal para zoom da foto -->
    <div id="modalFoto" class="modal-foto">
        <span class="fechar-modal js-fechar-modal">&times;</span>
        <div class="modal-foto-conteudo">
            <img id="fotoAmpliada" src="" alt="Foto ampliada">
            <p id="nomeFoto"></p>
        </div>
    </div>

    <!-- Modal para excluir -->
    <dialog id="modalExcluir" class="modal-excluir" aria-labelledby="tituloExcluir" aria-describedby="descricaoExcluir">
        <div class="excluir-icone" aria-hidden="true"><i class="fa fa-trash"></i></div>
        <h2 id="tituloExcluir">Excluir registro?</h2>
        <p id="descricaoExcluir">Tem certeza de que deseja excluir <strong data-excluir-nome></strong>?</p>
        <p class="excluir-alerta">Essa ação não poderá ser desfeita.</p>
        <form action="deleteUsuario.php" method="post" id="formExcluir">
            <input type="hidden" name="id" id="idExcluir" value="">
            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_excluir'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="excluir-acoes">
                <button type="button" class="excluir-cancelar" data-excluir-cancelar>Cancelar</button>
                <button type="submit" class="excluir-confirmar"><i class="fa fa-trash"></i> Sim, excluir</button>
            </div>
        </form>
    </dialog>

    <script src="assets/js/zoomFoto.js"></script>
    <script src="assets/js/modalExcluir.js?v=2"></script>
    <script src="assets/js/modalMensagem.js"></script>

    <?php include_once './modalMensagem.php'; ?>
    <?php include_once 'footer.php'; ?>
</body>

</html>