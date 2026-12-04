<section class="hero-section">
    <div class="container px-3 px-lg-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="eyebrow"><i class="bi bi-shield-check me-2"></i>Educação e cidadania digital</span>
                <h1>Uma internet mais consciente começa com <span>informação e diálogo.</span></h1>
                <p class="hero-lead">Um espaço para compreender os impactos das redes sociais na infância e na adolescência, conhecer direitos, compartilhar experiências e encontrar orientações para uma relação mais saudável com o ambiente digital.</p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a class="btn btn-primary btn-lg" href="<?= url('portal.php?r=content/index') ?>">Explorar conteúdos <i class="bi bi-arrow-right ms-2"></i></a>
                    <?php if (!$currentUser): ?><a class="btn btn-outline-primary btn-lg" href="<?= url('portal.php?r=auth/register') ?>">Participar da comunidade</a><?php else: ?><a class="btn btn-outline-primary btn-lg" href="<?= url('portal.php?r=content/create') ?>">Compartilhar experiência</a><?php endif; ?>
                </div>
                <div class="hero-values"><span><i class="bi bi-book-half"></i> Conhecimento acessível</span><span><i class="bi bi-people"></i> Diálogo respeitoso</span><span><i class="bi bi-heart"></i> Proteção e cuidado</span></div>
            </div>
            <div class="col-lg-5">
                <div class="hero-illustration">
                    <div class="hero-orbit orbit-one"></div><div class="hero-orbit orbit-two"></div>
                    <div class="hero-logo-card"><img src="<?= asset('assets/logo-conexao.webp') ?>" alt="Símbolo do Conexão Consciente"><span>Conectar com consciência é cuidar.</span></div>
                    <span class="floating-icon floating-book"><i class="bi bi-journal-text"></i></span>
                    <span class="floating-icon floating-heart"><i class="bi bi-heart-pulse"></i></span>
                    <span class="floating-icon floating-lock"><i class="bi bi-lock"></i></span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-block about-section">
    <div class="container px-3 px-lg-4">
        <div class="section-heading">
            <span class="eyebrow">Sobre o projeto</span>
            <h2>Conectar pessoas ao conhecimento também é uma forma de proteção.</h2>
            <p>O Conexão Consciente é uma plataforma web educativa e informativa criada para aproximar crianças, adolescentes, pais, responsáveis e educadores de informações confiáveis sobre o uso consciente das redes sociais.</p>
        </div>
        <div class="row g-4 mt-2">
            <div class="col-md-4"><article class="info-card"><span class="info-icon icon-lilac"><i class="bi bi-lightbulb"></i></span><h3>Por que existe?</h3><p>O uso das plataformas digitais faz parte do cotidiano. Por isso, é importante ampliar o diálogo sobre os benefícios, os riscos e os cuidados necessários para que crianças e adolescentes participem desse ambiente com mais segurança.</p></article></div>
            <div class="col-md-4"><article class="info-card"><span class="info-icon icon-mint"><i class="bi bi-shield-check"></i></span><h3>O que oferece?</h3><p>Reúne materiais educativos, orientações para responsáveis, explicações sobre direitos previstos no Estatuto da Criança e do Adolescente (ECA) e pesquisas científicas apresentadas em linguagem acessível.</p></article></div>
            <div class="col-md-4"><article class="info-card"><span class="info-icon icon-blue"><i class="bi bi-people"></i></span><h3>Para quem?</h3><p>Para famílias, educadores, crianças e adolescentes interessados em compreender temas como saúde mental, dependência digital, cyberbullying e adultização infantil.</p></article></div>
        </div>
    </div>
</section>

<section class="section-block topics-section">
    <div class="container px-3 px-lg-4">
        <div class="section-heading text-center">
            <span class="eyebrow">Temas para conhecer</span>
            <h2>Informação organizada para facilitar a compreensão.</h2>
            <p>Explore os assuntos abordados pela plataforma e encontre materiais de acordo com sua necessidade.</p>
        </div>
        <div class="row g-3 mt-3">
            <?php
            $topicIcons = ['bi-heart-pulse', 'bi-phone', 'bi-chat-square-heart', 'bi-person-bounding-box', 'bi-journal-check', 'bi-people'];
            $topicDescriptions = [
                'Reflexões e orientações sobre bem-estar emocional no ambiente digital.',
                'Uso equilibrado das plataformas, hábitos e sinais de atenção.',
                'Prevenção, reconhecimento e enfrentamento do bullying on-line.',
                'Proteção da infância diante de cobranças e exposição inadequadas.',
                'Conheça direitos e garantias previstos no Estatuto da Criança e do Adolescente.',
                'Informações e apoio para famílias, responsáveis e educadores.',
            ];
            $topicNames = ['Saúde mental', 'Dependência digital', 'Cyberbullying', 'Adultização infantil', 'Direitos e ECA', 'Orientações para responsáveis'];
            ?>
            <?php foreach ($topicNames as $i => $topic): ?>
                <div class="col-6 col-lg-4"><a class="topic-card" href="<?= url('portal.php?r=content/index') ?>">
                    <span class="topic-icon"><i class="bi <?= e($topicIcons[$i]) ?>"></i></span><span><strong><?= e($topic) ?></strong><small><?= e($topicDescriptions[$i]) ?></small></span><i class="bi bi-arrow-up-right topic-arrow"></i>
                </a></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section-block guidance-section">
    <div class="container px-3 px-lg-4">
        <div class="guidance-panel">
            <div class="guidance-icon"><i class="bi bi-chat-square-text"></i></div>
            <div><span class="eyebrow">Um convite ao diálogo</span><h2>Orientação não substitui escuta, cuidado e acompanhamento.</h2><p>Os materiais desta plataforma têm finalidade educativa. Eles ajudam a iniciar conversas e a localizar informações, mas não substituem avaliação ou acompanhamento profissional quando forem necessários. Famílias e educadores podem contribuir criando espaços de diálogo, acolhimento e orientação.</p></div>
        </div>
    </div>
</section>

<section class="section-block latest-section" id="ultimos-conteudos">
    <div class="container px-3 px-lg-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 section-heading">
            <div><span class="eyebrow">Biblioteca da comunidade</span><h2>Conteúdos mais recentes</h2><p>Publicações disponíveis na plataforma, organizadas pelas mais recentes.</p></div>
            <a class="text-link" href="<?= url('portal.php?r=content/index') ?>">Ver todos os conteúdos <i class="bi bi-arrow-right"></i></a>
        </div>
        <?php if (empty($latestContents)): ?>
            <div class="empty-state"><i class="bi bi-journal-plus"></i><h3>Em breve, novas publicações</h3><p>Os conteúdos publicados aparecerão aqui. Especialistas verificados e administradores podem contribuir com materiais educativos.</p></div>
        <?php else: ?>
            <div class="row g-4 mt-1">
                <?php foreach ($latestContents as $item): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="content-card h-100">
                            <?php if (!empty($item['foto_capa'])): ?><a href="<?= url('portal.php?r=content/show/' . (int) $item['id_conteudo']) ?>" class="content-card-image"><img src="<?= url($item['foto_capa']) ?>" alt="Imagem de <?= e($item['titulo']) ?>" loading="lazy"></a>
                            <?php else: ?><div class="content-card-placeholder"><i class="bi bi-book-half"></i></div><?php endif; ?>
                            <div class="content-card-body"><div class="d-flex justify-content-between align-items-center gap-2 mb-2"><span class="category-label"><?= e($item['nome_categoria']) ?></span><?php if ($item['tipo_conteudo'] === 'experiencia'): ?><span class="badge-experience">Experiência</span><?php endif; ?></div>
                                <h3><a href="<?= url('portal.php?r=content/show/' . (int) $item['id_conteudo']) ?>"><?= e($item['titulo']) ?></a></h3>
                                <p><?= e($item['descricao']) ?></p>
                                <div class="content-meta"><span><i class="bi bi-person-circle me-1"></i><?= e($item['autor_nome']) ?></span><span><i class="bi bi-heart me-1"></i><?= (int) $item['quant_curtida'] ?></span></div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<section class="closing-cta"><div class="container px-3 px-lg-4"><div><span class="eyebrow">Participe</span><h2>Conhecimento se fortalece quando é compartilhado com responsabilidade.</h2></div><a href="<?= url('portal.php?r=content/index') ?>" class="btn btn-light btn-lg">Acessar a biblioteca <i class="bi bi-arrow-right ms-2"></i></a></div></section>
