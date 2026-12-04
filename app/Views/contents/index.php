<section class="page-banner"><div class="container px-3 px-lg-4"><span class="eyebrow">Biblioteca de conteúdos</span><h1>Encontre informação para navegar com consciência.</h1><p>Pesquise por palavras do título ou do texto e filtre os resultados por categoria.</p></div></section>
<section class="section-block pt-4"><div class="container px-3 px-lg-4">
    <form class="search-panel" method="get" action="<?= url('portal.php') ?>">
        <input type="hidden" name="r" value="content/index">
        <div class="search-input-wrap"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" value="<?= e($term) ?>" placeholder="Pesquisar por tema, palavra-chave ou assunto..."></div>
        <select class="form-select" name="categoria" aria-label="Filtrar por categoria"><option value="0">Todas as categorias</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id_categoria'] ?>" <?= (int) $selectedCategory === (int) $category['id_categoria'] ? 'selected' : '' ?>><?= e($category['nome_categoria']) ?></option><?php endforeach; ?></select>
        <button class="btn btn-primary" type="submit">Pesquisar</button>
    </form>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 my-4"><p class="results-count mb-0"><strong><?= count($contents) ?></strong> resultado(s) encontrado(s)</p><?php if ($term !== '' || $selectedCategory > 0): ?><a class="text-link" href="<?= url('portal.php?r=content/index') ?>">Limpar filtros</a><?php endif; ?></div>
    <?php if (empty($contents)): ?>
        <div class="empty-state"><i class="bi bi-search"></i><h2>Nenhum conteúdo encontrado</h2><p>Tente outras palavras ou selecione uma categoria diferente.</p></div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($contents as $item): ?><div class="col-md-6 col-lg-4"><article class="content-card h-100">
                <?php if (!empty($item['foto_capa'])): ?><a href="<?= url('portal.php?r=content/show/' . (int) $item['id_conteudo']) ?>" class="content-card-image"><img src="<?= url($item['foto_capa']) ?>" alt="Imagem de <?= e($item['titulo']) ?>" loading="lazy"></a><?php else: ?><div class="content-card-placeholder"><i class="bi bi-journal-richtext"></i></div><?php endif; ?>
                <div class="content-card-body"><div class="d-flex justify-content-between align-items-center gap-2 mb-2"><span class="category-label"><?= e($item['nome_categoria']) ?></span><?php if ($item['tipo_conteudo'] === 'experiencia'): ?><span class="badge-experience">Experiência</span><?php endif; ?></div><h2><a href="<?= url('portal.php?r=content/show/' . (int) $item['id_conteudo']) ?>"><?= e($item['titulo']) ?></a></h2><p><?= e($item['descricao']) ?></p><div class="content-meta"><span><i class="bi bi-person-circle me-1"></i><?= e($item['autor_nome']) ?></span><span><i class="bi bi-heart me-1"></i><?= (int) $item['quant_curtida'] ?></span></div></div>
            </article></div><?php endforeach; ?>
        </div>
    <?php endif; ?>
</div></section>
