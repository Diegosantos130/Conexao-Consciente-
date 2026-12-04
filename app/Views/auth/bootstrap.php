<section class="auth-card">
    <div class="auth-card-heading"><span class="eyebrow">Primeiro acesso</span><h1>Configuração administrativa</h1><p>Crie a primeira conta de administração. Esta página será bloqueada automaticamente depois que um administrador existir no banco.</p></div>
    <?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="<?= url('portal.php?r=auth/bootstrap') ?>" class="portal-form">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <div class="mb-3"><label for="nome" class="form-label">Nome do administrador</label><input class="form-control" id="nome" name="nome" maxlength="100" value="<?= e($old['nome'] ?? '') ?>" required></div>
        <div class="mb-3"><label for="email" class="form-label">E-mail</label><input class="form-control" id="email" name="email" type="email" maxlength="150" value="<?= e($old['email'] ?? '') ?>" required></div>
        <div class="mb-3"><label for="senha" class="form-label">Senha</label><input class="form-control" id="senha" name="senha" type="password" minlength="8" maxlength="72" required></div>
        <div class="mb-4"><label for="confirmar_senha" class="form-label">Confirme a senha</label><input class="form-control" id="confirmar_senha" name="confirmar_senha" type="password" minlength="8" maxlength="72" required></div>
        <button class="btn btn-primary btn-lg w-100" type="submit">Criar primeira conta administrativa</button>
    </form>
</section>
