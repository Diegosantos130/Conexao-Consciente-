<section class="auth-card">
    <div class="auth-card-heading"><span class="eyebrow">Bem-vindo de volta</span><h1>Entre na sua conta</h1><p>Acesse a comunidade Conexão Consciente.</p></div>
    <form method="post" action="<?= url('portal.php?r=auth/authenticate') ?>" class="portal-form">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <div class="mb-3"><label for="email" class="form-label">E-mail</label><input id="email" class="form-control" type="email" name="email" maxlength="150" autocomplete="email" required placeholder="voce@email.com"></div>
        <div class="mb-4"><label for="senha" class="form-label">Senha</label><input id="senha" class="form-control" type="password" name="senha" autocomplete="current-password" required placeholder="Sua senha"></div>
        <button class="btn btn-primary btn-lg w-100" type="submit">Entrar <i class="bi bi-arrow-right ms-2"></i></button>
    </form>
    <p class="auth-switch">Ainda não tem uma conta? <a href="<?= url('portal.php?r=auth/register') ?>">Cadastre-se</a></p>
</section>
