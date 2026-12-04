<section class="auth-card">
    <div class="auth-card-heading"><span class="eyebrow">Faça parte</span><h1>Crie sua conta</h1><p>Participe das discussões e compartilhe experiências com responsabilidade.</p></div>
    <?php if (!empty($errors)): ?><div class="alert alert-danger"><strong>Confira os campos:</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="<?= url('portal.php?r=auth/store') ?>" class="portal-form">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <div class="mb-3"><label for="nome" class="form-label">Nome</label><input id="nome" class="form-control" name="nome" maxlength="100" value="<?= e($old['nome'] ?? '') ?>" autocomplete="name" required></div>
        <div class="mb-3"><label for="email" class="form-label">E-mail</label><input id="email" class="form-control" type="email" name="email" maxlength="150" value="<?= e($old['email'] ?? '') ?>" autocomplete="email" required></div>
        <div class="mb-3"><label for="perfil_atuacao" class="form-label">Perfil de atuação</label><select id="perfil_atuacao" class="form-select" name="perfil_atuacao" required><option value="Responsável" <?= ($old['perfil_atuacao'] ?? '') === 'Responsável' ? 'selected' : '' ?>>Pai, mãe ou responsável</option><option value="Educador(a)" <?= ($old['perfil_atuacao'] ?? '') === 'Educador(a)' ? 'selected' : '' ?>>Educador(a)</option><option value="Criança ou adolescente" <?= ($old['perfil_atuacao'] ?? '') === 'Criança ou adolescente' ? 'selected' : '' ?>>Criança ou adolescente</option><option value="Outro" <?= ($old['perfil_atuacao'] ?? '') === 'Outro' ? 'selected' : '' ?>>Outro</option></select><div class="form-text">A criação da conta não concede o selo de especialista. A verificação é feita pela administração.</div></div>
        <div class="mb-3"><label for="senha" class="form-label">Senha</label><input id="senha" class="form-control" type="password" name="senha" minlength="8" maxlength="72" autocomplete="new-password" required></div>
        <div class="mb-4"><label for="confirmar_senha" class="form-label">Confirme a senha</label><input id="confirmar_senha" class="form-control" type="password" name="confirmar_senha" minlength="8" maxlength="72" autocomplete="new-password" required></div>
        <button class="btn btn-primary btn-lg w-100" type="submit">Criar conta</button>
    </form>
    <p class="auth-switch">Já possui uma conta? <a href="<?= url('portal.php?r=auth/login') ?>">Entrar</a></p>
</section>
