<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Acesso') ?> · Conexão Consciente</title>
    <link rel="icon" href="<?= asset('assets/favicon.ico') ?>" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/bootstrap-theme.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/estilo.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/portal.css') ?>">
</head>
<body class="auth-body">
<main class="auth-shell">
    <a class="auth-logo" href="<?= url('portal.php') ?>"><img src="<?= asset('assets/logo-conexao.webp') ?>" alt="Conexão Consciente"></a>
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
    <p class="auth-back"><a href="<?= url('portal.php') ?>"><i class="bi bi-arrow-left me-1"></i>Voltar ao início</a></p>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/portal.js') ?>" defer></script>
</body>
</html>
