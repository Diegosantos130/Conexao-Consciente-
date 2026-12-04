<?php
namespace App\Controllers;

use App\Models\PortalCategory;
use App\Models\PortalComment;
use App\Models\PortalContent;

// Controlador que gerencia todas as publicações/conteúdos (buscar, ver, criar, editar, apagar, curtir, denunciar e aprovar)
class ContentController extends PortalControllerBase
{
    // Essa função busca conteúdos e categorias no banco (filtrando por texto ou categoria) e mostra a tela de pesquisa
    public function index(): void
    {
        $term = trim((string) ($_GET['q'] ?? '')); // Pega o texto pesquisado na URL (?q=...)
        $categoryId = max(0, (int) ($_GET['categoria'] ?? 0)); // Pega o ID da categoria selecionada na URL

        // Busca os conteúdos filtrados e todas as categorias no banco e manda pra tela
        $this->render('contents/index', [
            'title' => 'Pesquisar conteúdos',
            'contents' => PortalContent::search($term, $categoryId),
            'categories' => PortalCategory::all(),
            'term' => $term,
            'selectedCategory' => $categoryId,
        ]);
    }

    // Essa função é um atalho que chama a função index() acima para fazer a pesquisa
    public function search(): void
    {
        $this->index();
    }

    // Essa função busca uma publicação específica, seus anexos, comentários e curtida no banco e exibe a página dela
    public function show(string $id = ''): void
    {
        $user = $this->currentUser(); // Pega o usuário logado (se houver)
        
        // Busca a publicação no banco (respeitando se o usuário é dono ou admin para ver rascunhos/ocultos)
        $content = PortalContent::find((int) $id, $user ? (int) $user['id_usuario'] : null, $this->isAdmin());
        
        // Se não achar a publicação (ou não tiver permissão), mostra erro 404
        if (!$content) {
            http_response_code(404);
            $this->render('portal/not-found', ['title' => 'Conteúdo não encontrado']);
            return;
        }

        // Busca anexos, comentários e checa no banco se o usuário logado já curtiu esse post
        $this->render('contents/show', [
            'title' => $content['titulo'],
            'contentItem' => $content,
            'attachments' => PortalContent::attachments((int) $id),
            'comments' => PortalComment::byContent((int) $id),
            'liked' => $user ? PortalContent::isLiked((int) $id, (int) $user['id_usuario']) : false,
        ]);
    }

    // Essa função busca as categorias no banco e abre o formulário para criar uma nova publicação
    public function create(): void
    {
        $user = $this->requireLogin(); // Só usuário logado pode acessar
        $this->render('contents/form', [
            'title' => $this->isPublisher() ? 'Publicar conteúdo educativo' : 'Compartilhar experiência',
            'categories' => PortalCategory::all(), // Busca as categorias no banco para preencher o select
            'isPublisher' => $this->isPublisher(), // Diz pra tela se é especialista/admin ou usuário comum
            'contentItem' => null,
            'errors' => [],
        ]);
    }

    // Essa função valida os dados, faz upload da capa/anexos e salva a nova publicação no banco de dados
    public function store(): void
    {
        $user = $this->requireLogin(); // Garante que está logado
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        $this->checkCsrf(); // Confere o token de segurança

        // Pega e limpa os textos enviados
        $title = trim((string) ($_POST['titulo'] ?? ''));
        $description = trim((string) ($_POST['descricao'] ?? ''));
        $body = trim((string) ($_POST['texto'] ?? ''));
        $categoryId = (int) ($_POST['id_categoria'] ?? 0);

        // Valida os campos obrigatórios
        $errors = [];
        if ($title === '' || strlen($title) > 150) $errors[] = 'O título é obrigatório e deve ter até 150 caracteres.';
        if ($description === '' || strlen($description) > 300) $errors[] = 'A descrição é obrigatória e deve ter até 300 caracteres.';
        if ($body === '') $errors[] = 'Escreva o conteúdo da publicação.';

        // Define se é 'educativo' (especialista/admin) ou 'experiencia' (usuário comum)
        $publisher = $this->isPublisher();
        $type = $publisher ? 'educativo' : 'experiencia';
        if (!$publisher) {
            // Usuário comum vai automaticamente para a categoria "Relatos e experiências" do banco
            $category = PortalCategory::findByName('Relatos e experiências');
            $categoryId = (int) ($category['id_categoria'] ?? 0);
            if ($categoryId <= 0) $errors[] = 'A categoria de relatos não foi encontrada. Execute a atualização do banco de dados.';
        } elseif (!PortalCategory::find($categoryId)) {
            $errors[] = 'Selecione uma categoria válida.'; // Confere no banco se a categoria escolhida existe
        }

        // Se deu erro na validação, volta pro formulário mantendo o que foi digitado
        if ($errors) {
            $this->render('contents/form', ['title' => $publisher ? 'Publicar conteúdo educativo' : 'Compartilhar experiência',
                'categories' => PortalCategory::all(), 'isPublisher' => $publisher, 'contentItem' => null,
                'errors' => $errors, 'old' => $_POST]);
            return;
        }

        $cover = null;
        $createdId = null;
        try {
            // Faz upload da foto de capa para o servidor
            $cover = $this->uploadFile($_FILES['foto_capa'] ?? [], 'conteudos', ['image/jpeg', 'image/png', 'image/webp']);
            
            // Especialista/admin já sai 'publicado'; usuário comum fica como 'rascunho' aguardando aprovação
            $status = $publisher ? 'publicado' : 'rascunho';

            // Insere a publicação no banco de dados e guarda o ID gerado
            $createdId = PortalContent::create([
                'id_usuario' => (int) $user['id_usuario'],
                'id_categoria' => $categoryId,
                'titulo' => $title,
                'descricao' => $description,
                'texto' => $body,
                'foto_capa' => $cover,
                'status' => $status,
                'tipo_conteudo' => $type,
            ]);
            $this->saveAttachments($createdId); // Salva os arquivos anexos no servidor e no banco
        } catch (\Throwable $exception) {
            // Se der qualquer erro no meio do caminho, desfaz tudo (apaga registro do banco e arquivos enviados)
            if ($createdId) {
                try {
                    $deleted = PortalContent::delete($createdId);
                    foreach ($deleted as $path) $this->deleteStoredFile($path);
                } catch (\Throwable) {
                    // A mensagem principal é exibida abaixo; eventual limpeza fica registrada no log.
                }
            } else {
                $this->deleteStoredFile($cover);
            }
            $this->render('contents/form', ['title' => $publisher ? 'Publicar conteúdo educativo' : 'Compartilhar experiência',
                'categories' => PortalCategory::all(), 'isPublisher' => $publisher, 'contentItem' => null,
                'errors' => [$exception->getMessage()], 'old' => $_POST]);
            return;
        }

        // Redireciona pro post se já foi publicado, ou pro perfil avisando que está em análise
        if ($publisher) {
            $this->flash('success', 'Conteúdo publicado com sucesso.');
            $this->redirect('content/show/' . $createdId);
        }
        $this->flash('success', 'Sua experiência foi enviada e ficará disponível após a análise da equipe. Seu perfil será identificado como relato de usuário não especialista.');
        $this->redirect('profile/show/' . (int) $user['id_usuario']);
    }

    // Essa função busca a publicação no banco, confere se o usuário é o autor (ou admin) e abre o formulário de edição
    public function edit(string $id = ''): void
    {
        $user = $this->requireLogin();
        $content = PortalContent::find((int) $id, (int) $user['id_usuario'], $this->isAdmin());
        
        // Bloqueia com erro 403 se não existir ou se não for o dono nem admin
        if (!$content || (!$this->isAdmin() && (int) $content['id_usuario'] !== (int) $user['id_usuario'])) {
            http_response_code(403);
            exit('Você não pode editar esta publicação.');
        }

        // Carrega o formulário preenchido com os dados atuais da publicação
        $this->render('contents/form', [
            'title' => 'Editar publicação', 'categories' => PortalCategory::all(),
            'isPublisher' => $this->isPublisher(), 'contentItem' => $content, 'errors' => [],
        ]);
    }

    // Essa função valida os dados editados, troca a capa se enviou uma nova e atualiza a publicação no banco
    public function update(string $id = ''): void
    {
        $user = $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        $this->checkCsrf(); // Confere o token de segurança

        $id = (int) $id;
        $existing = PortalContent::find($id, (int) $user['id_usuario'], $this->isAdmin());
        
        // Garante que só o autor ou admin pode salvar alterações
        if (!$existing || (!$this->isAdmin() && (int) $existing['id_usuario'] !== (int) $user['id_usuario'])) {
            http_response_code(403);
            exit('Você não pode editar esta publicação.');
        }

        // Pega e valida os novos textos
        $title = trim((string) ($_POST['titulo'] ?? ''));
        $description = trim((string) ($_POST['descricao'] ?? ''));
        $body = trim((string) ($_POST['texto'] ?? ''));
        $categoryId = (int) ($_POST['id_categoria'] ?? 0);
        $errors = [];
        if ($title === '' || strlen($title) > 150) $errors[] = 'O título é obrigatório e deve ter até 150 caracteres.';
        if ($description === '' || strlen($description) > 300) $errors[] = 'A descrição é obrigatória e deve ter até 300 caracteres.';
        if ($body === '') $errors[] = 'Escreva o conteúdo da publicação.';
        if ($existing['tipo_conteudo'] === 'educativo' && !PortalCategory::find($categoryId)) $errors[] = 'Selecione uma categoria válida.';
        if ($existing['tipo_conteudo'] === 'experiencia') {
            $category = PortalCategory::findByName('Relatos e experiências');
            $categoryId = (int) ($category['id_categoria'] ?? $existing['id_categoria']);
        }

        if ($errors) {
            $this->render('contents/form', ['title' => 'Editar publicação', 'categories' => PortalCategory::all(),
                'isPublisher' => $this->isPublisher(), 'contentItem' => $existing, 'errors' => $errors, 'old' => $_POST]);
            return;
        }

        try {
            // Se enviou uma nova foto de capa, faz upload, atualiza no banco e apaga a capa antiga do servidor
            $newCover = $this->uploadFile($_FILES['foto_capa'] ?? [], 'conteudos', ['image/jpeg', 'image/png', 'image/webp']);
            PortalContent::update($id, ['id_categoria' => $categoryId, 'titulo' => $title,
                'descricao' => $description, 'texto' => $body, 'foto_capa' => $newCover]);
            if ($newCover) $this->deleteStoredFile($existing['foto_capa'] ?? null);
            $this->saveAttachments($id); // Salva novos anexos, se houver
        } catch (\Throwable $exception) {
            $this->flash('danger', $exception->getMessage());
            $this->redirect('content/edit/' . $id);
        }

        $this->flash('success', 'Publicação atualizada.');
        $this->redirect('content/show/' . $id);
    }

    // Essa função apaga a publicação do banco de dados e remove a capa e anexos do servidor
    public function delete(string $id = ''): void
    {
        $user = $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        $this->checkCsrf(); // Confere o token de segurança

        $id = (int) $id;
        $content = PortalContent::find($id, (int) $user['id_usuario'], $this->isAdmin());
        
        // Confere se é o dono da publicação ou admin antes de apagar
        if (!$content || (!$this->isAdmin() && (int) $content['id_usuario'] !== (int) $user['id_usuario'])) {
            http_response_code(403);
            exit('Você não pode excluir esta publicação.');
        }

        $paths = PortalContent::delete($id); // Apaga do banco e recebe os caminhos dos arquivos para deletar
        foreach ($paths as $path) $this->deleteStoredFile($path); // Apaga cada arquivo físico do servidor
        
        $this->flash('success', 'Publicação removida.');
        $this->redirect($this->isAdmin() ? 'admin/index' : 'profile/show/' . (int) $user['id_usuario']);
    }

    // Essa função (exclusiva de admin) aprova um relato pendente e muda o status para 'publicado' no banco
    public function publish(string $id = ''): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        $this->checkCsrf();
        PortalContent::publish((int) $id); // Atualiza o status da publicação para publicado no banco
        $this->flash('success', 'Publicação aprovada e disponibilizada.');
        $this->redirect('admin/index');
    }

    // Essa função registra a curtida do usuário na publicação dentro do banco de dados
    public function like(string $id = ''): void
    {
        $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        $this->checkCsrf();
        $id = (int) $id;
        
        // Tenta gravar a curtida no banco; retorna false se já curtiu antes
        if (PortalContent::like($id, (int) $this->currentUser()['id_usuario'])) {
            $this->flash('success', 'Você curtiu esta publicação.');
        } else {
            $this->flash('info', 'Esta publicação já recebeu sua curtida ou não está disponível.');
        }
        $this->redirect('content/show/' . $id);
    }

    // Essa função grava uma denúncia contra a publicação no banco para o admin analisar
    public function report(string $id = ''): void
    {
        $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        $this->checkCsrf();
        $reason = trim((string) ($_POST['motivo'] ?? ''));
        if ($reason === '') $reason = 'Motivo não informado';
        
        // Registra a denúncia no banco (limitando o motivo a 255 caracteres)
        $saved = PortalContent::report((int) $id, (int) $this->currentUser()['id_usuario'], $this->text($reason, 255));
        $this->flash($saved ? 'success' : 'info', $saved ? 'Sua denúncia foi encaminhada para análise da administração.' : 'Você já denunciou esta publicação ou ela não está disponível.');
        $this->redirect('content/show/' . (int) $id);
    }

    // Essa função (exclusiva de admin) oculta ou libera a exibição pública de uma publicação no banco
    public function moderate(string $id = ''): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        $this->checkCsrf();
        $status = (string) ($_POST['status_moderacao'] ?? 'normal');
        PortalContent::moderate((int) $id, $status); // Muda o status de moderação no banco
        $this->flash('success', $status === 'oculto' ? 'Conteúdo ocultado.' : 'Conteúdo liberado.');
        $this->redirect('admin/index');
    }

    // Essa função auxiliar recebe os arquivos anexos enviados (imagens ou PDF), salva na pasta e registra no banco
    private function saveAttachments(int $contentId): void
    {
        if (!isset($_FILES['anexos']) || !is_array($_FILES['anexos']['name'] ?? null)) {
            return; // Se não enviou nenhum anexo, sai da função
        }
        $files = $_FILES['anexos'];
        $count = count($files['name']);
        if ($count > 5) {
            throw new \RuntimeException('Envie no máximo cinco arquivos complementares por publicação.');
        }
        // Percorre cada arquivo enviado, salva no servidor e grava o registro na tabela de anexos
        for ($i = 0; $i < $count; $i++) {
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $single = [
                'name' => $files['name'][$i], 'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i],
            ];
            $path = $this->uploadFile($single, 'arquivos', ['image/jpeg', 'image/png', 'image/webp', 'application/pdf']);
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            PortalContent::addAttachment($contentId, $this->text(basename((string) $single['name']), 150),
                (string) $path, $extension, round(((int) $single['size']) / 1024, 2));
        }
    }
}