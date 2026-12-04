<section class="page-banner"><div class="container px-3 px-lg-4"><span class="eyebrow">Permissões administrativas</span><h1>Cadastrar administrador autorizado</h1><p>Somente um administrador autenticado pode criar outra conta administrativa.</p></div></section>
<section class="section-block"><div class="container px-3 px-lg-4"><div class="form-shell">
    <?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="<?= url('portal.php?r=admin/createAdmin') ?>" class="portal-form">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <div class="mb-3"><label for="nome" class="form-label">Nome</label><input class="form-control" id="nome" name="nome" maxlength="100" value="<?= e($old['nome'] ?? '') ?>" required></div>
        <div class="mb-3"><label for="email" class="form-label">E-mail</label><input class="form-control" id="email" name="email" type="email" maxlength="150" value="<?= e($old['email'] ?? '') ?>" required></div>
        <div class="mb-4"><label for="senha" class="form-label">Senha inicial</label><input class="form-control" id="senha" name="senha" type="password" minlength="8" maxlength="72" required><div class="form-text">A senha será armazenada com password_hash do PHP.</div></div>
        <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">Cadastrar administrador</button><a class="btn btn-outline-secondary" href="<?= url('portal.php?r=admin/index') ?>">Cancelar</a></div>
    </form>
</div></div></section>
