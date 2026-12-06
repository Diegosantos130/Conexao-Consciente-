<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Informação, orientação e proteção para crianças e adolescentes na internet.">
    <title><?= e($title ?? 'Conexão Consciente') ?></title>
    <link rel="icon" href="<?= asset('assets/favicon.ico') ?>" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/bootstrap-theme.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/estilo.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/portal.css') ?>">
</head>
<body class="portal-body">
<header class="site-header">
    <nav class="navbar navbar-expand-lg portal-navbar">
        <div class="container px-3 px-lg-4">
            <a class="navbar-brand portal-brand" href="<?= url('portal.php') ?>">
                <img src="<?= asset('assets/logo-simbolo.png') ?>" alt="Símbolo do Conexão Consciente">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#portalMenu" aria-controls="portalMenu" aria-expanded="false" aria-label="Abrir menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="portalMenu">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                    <li class="nav-item"><a class="nav-link" href="<?= url('portal.php') ?>">Início</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('portal.php?r=content/index') ?>">Pesquisar conteúdos</a></li>
                    <?php if ($currentUser): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= url('portal.php?r=content/create') ?>"><i class="bi bi-plus-circle me-1"></i>Compartilhar</a></li>
                        <?php if (($currentUser['tipo_user'] ?? '') === 'admin'): //Validação admim?>
                            <li class="nav-item"><a class="nav-link" href="<?= url('portal.php?r=admin/index') ?>"><i class="bi bi-shield-lock me-1"></i>Administração</a></li>
                        <?php endif; ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" id="profileMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <?php if (!empty($currentUser['foto_perfil'])): ?> 
                                    <img class="avatar avatar-small" src="<?= url($currentUser['foto_perfil']) ?>" alt="">
                                <?php else: ?>
                                    <span class="avatar avatar-small avatar-placeholder"><i class="bi bi-person"></i></span>
                                <?php endif; ?>
                                <span><?= e($currentUser['nome'] ?? 'Minha conta') ?><?php if (($currentUser['tipo_user'] ?? '') === 'admin'): ?> <span class="role-pill role-admin">ADM</span><?php elseif ((int) ($currentUser['especialista_verificado'] ?? 0) === 1): ?> <span class="role-pill role-expert">Especialista</span><?php endif; ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="profileMenu">
                                <li><a class="dropdown-item" href="<?= url('portal.php?r=profile/show/' . (int) $currentUser['id_usuario']) ?>">Meu perfil</a></li>
                                <li><a class="dropdown-item" href="<?= url('portal.php?r=profile/edit') ?>">Editar perfil</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="post" action="<?= url('portal.php?r=auth/logout') ?>" class="px-3">
                                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                        <button class="btn btn-link p-0 text-decoration-none text-danger" type="submit">Sair da conta</button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="<?= url('portal.php?r=auth/login') ?>">Entrar</a></li>
                        <li class="nav-item ms-lg-2"><a class="btn btn-primary btn-sm px-3" href="<?= url('portal.php?r=auth/register') ?>">Criar conta</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>
<main class="portal-main">
    <?php foreach ($flashes as $flash): ?>
        <div class="container pt-3"><div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>
<footer class="site-footer">
    <div class="container px-3 px-lg-4">
        <div class="footer-main">
            <div>
                <a class="footer-brand" href="<?= url('portal.php') ?>">Conexão Consciente</a>
                <p>Informação, orientação e proteção para crianças e adolescentes na internet.</p>
            </div>
            <div class="footer-team">
                <strong>Projeto desenvolvido por</strong>
                <span>Diego Santos Silva</span>
                <span>Taemy Anelizy Souza Magalhães</span>
                <span>Beatriz Batista da Costa</span>
                <span>Niege Ágabe Santos Porto</span>
            </div>
        </div>
        <div class="footer-bottom"><span>© <?= date('Y') ?> Conexão Consciente · Todos os direitos reservados.</span><span>Projeto Interdisciplinar · IF Baiano — Campus Guanambi</span></div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/app.js') ?>" defer></script>
<script src="<?= asset('js/template.js') ?>" defer></script>
<script src="<?= asset('js/portal.js') ?>" defer></script>
</body>
</html>
