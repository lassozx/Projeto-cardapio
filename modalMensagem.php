<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$mensagemModal = $_SESSION['msg'] ?? null;
if (isset($_SESSION['msg'])) {
    unset($_SESSION['msg']);
}

if ($mensagemModal !== null && trim(strip_tags((string) $mensagemModal)) !== ''):
    $textoModal = trim(html_entity_decode(strip_tags((string) $mensagemModal), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $ehErro = preg_match('/\b(erro|falha|inválid|não foi|não cadastrad|não atualizad|não encontrad)\b/ui', $textoModal) === 1;
?>
    <div id="modalMensagem" class="mensagem-overlay" role="presentation">
        <section class="mensagem-dialogo <?= $ehErro ? 'mensagem-erro' : 'mensagem-sucesso' ?>" role="dialog"
            aria-modal="true" aria-labelledby="tituloMensagem" aria-describedby="textoMensagem">
            <button type="button" class="mensagem-fechar" aria-label="Fechar" data-fechar-mensagem>&times;</button>
            <div class="mensagem-icone" aria-hidden="true"><?= $ehErro ? '⚠' : '✓' ?></div>
            <h2 id="tituloMensagem"><?= $ehErro ? 'Atenção' : 'Sucesso' ?></h2>
            <div id="textoMensagem" class="mensagem-texto"><?= htmlspecialchars($textoModal, ENT_QUOTES, 'UTF-8') ?></div>
            <button type="button" class="mensagem-ok" data-fechar-mensagem>OK</button>
        </section>
    </div>
<?php endif; ?>