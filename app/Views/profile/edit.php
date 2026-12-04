<section class="page-banner"><div class="container px-3 px-lg-4"><span class="eyebrow">Sua conta</span><h1>Editar perfil</h1><p>Atualize suas informações e mantenha sua apresentação organizada.</p></div></section>
<section class="section-block pt-4"><div class="container px-3 px-lg-4"><div class="form-shell">
    <?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" action="<?= url('portal.php?r=profile/update') ?>" class="portal-form">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <div class="profile-edit-photo mb-4"><?php if (!empty($profile['foto_perfil'])): ?><img src="<?= url($profile['foto_perfil']) ?>" alt="Foto de perfil atual"><?php else: ?><span><i class="bi bi-person"></i></span><?php endif; ?><div><strong>Foto de perfil</strong><p class="text-muted mb-2">JPG, PNG ou WEBP · até 5 MB</p><input class="form-control" type="file" name="foto_perfil" accept="image/jpeg,image/png,image/webp"></div></div>
        <div class="mb-3"><label class="form-label" for="nome">Nome</label><input class="form-control" id="nome" name="nome" maxlength="100" required value="<?= e($profile['nome'] ?? '') ?>"></div>
        <div class="mb-3"><label class="form-label" for="perfil_atuacao">Perfil de atuação</label><input class="form-control" id="perfil_atuacao" name="perfil_atuacao" maxlength="50" value="<?= e($profile['perfil_atuacao'] ?? '') ?>"><div class="form-text">A indicação de especialista verificado é concedida somente pela administração.</div></div>
        <div class="mb-4"><label class="form-label" for="biografia">Biografia</label><textarea class="form-control" id="biografia" name="biografia" rows="5" maxlength="2000" placeholder="Conte um pouco sobre você..."><?= e($profile['biografia'] ?? '') ?></textarea></div>
        <button class="btn btn-primary btn-lg" type="submit">Salvar perfil</button>
    </form>
    <hr class="my-5">
    <div class="form-section-heading"><h2>Alterar senha</h2><p>Use uma senha com pelo menos oito caracteres.</p></div>
    <form method="post" action="<?= url('portal.php?r=profile/changePassword') ?>" class="portal-form">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <div class="mb-3"><label class="form-label" for="senha_atual">Senha atual</label><input class="form-control" id="senha_atual" type="password" name="senha_atual" autocomplete="current-password" required></div>
        <div class="mb-3"><label class="form-label" for="senha_nova">Nova senha</label><input class="form-control" id="senha_nova" type="password" name="senha_nova" minlength="8" maxlength="72" autocomplete="new-password" required></div>
        <div class="mb-4"><label class="form-label" for="confirmar_senha">Confirmar nova senha</label><input class="form-control" id="confirmar_senha" type="password" name="confirmar_senha" minlength="8" maxlength="72" autocomplete="new-password" required></div>
        <button class="btn btn-outline-primary" type="submit">Atualizar senha</button>
    </form>
</div></div></section>
