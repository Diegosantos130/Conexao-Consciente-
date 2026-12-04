<?php
namespace App\Controllers;

use App\Models\PortalComment;

// Controlador que gerencia tudo de comentários (criar, denunciar, editar, apagar e moderar)
class CommentController extends PortalControllerBase
{
    // Essa função valida o texto e salva um novo comentário (ou resposta) no banco de dados
    public function store(string $contentId = ''): void
    {
        $user = $this->requireLogin(); // Garante que o usuário está logado e pega os dados dele
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.'); // Bloqueia se não vier via envio de formulário (POST)
        }
        $this->checkCsrf(); // Confere o token de segurança do formulário

        $contentId = (int) $contentId; // Converte o ID do conteúdo (postagem) para número inteiro
        $text = trim((string) ($_POST['texto'] ?? '')); // Pega o texto do comentário e tira espaços das pontas
        
        // Vê se é uma resposta a outro comentário; se tiver ID pai, guarda o número, senão fica nulo
        $parent = isset($_POST['id_comentario_pai']) && $_POST['id_comentario_pai'] !== ''
            ? (int) $_POST['id_comentario_pai'] : null;

        // Valida se o texto não está vazio e se tem no máximo 3.000 caracteres
        if ($text === '' || strlen($text) > 3000) {
            $this->flash('danger', 'O comentário deve ter entre 1 e 3.000 caracteres.'); // Salva mensagem de erro
            $this->redirect('content/show/' . $contentId); // Volta pra página da publicação
        }

        PortalComment::create($contentId, (int) $user['id_usuario'], $text, $parent); // Grava o comentário no banco de dados
        $this->flash('success', 'Comentário publicado.'); // Salva mensagem de sucesso
        $this->redirect('content/show/' . $contentId); // Volta pra página da publicação
    }

    // Essa função registra no banco a denúncia feita por um usuário contra um comentário
    public function report(string $id = ''): void
    {
        $this->requireLogin(); // Só usuário logado pode denunciar
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        $this->checkCsrf(); // Confere o token de segurança

        $commentId = (int) $id; // ID do comentário denunciado
        $reason = trim((string) ($_POST['motivo'] ?? 'Motivo não informado')); // Pega o motivo da denúncia

        // Salva a denúncia no banco (corta o motivo em até 255 caracteres) e retorna true/false
        $saved = PortalComment::report($commentId, (int) $this->currentUser()['id_usuario'], $this->text($reason, 255));

        // Mostra mensagem de sucesso se salvou, ou aviso caso o usuário já tenha denunciado antes
        $this->flash($saved ? 'success' : 'info', $saved ? 'Denúncia encaminhada para análise.' : 'Você já denunciou este comentário ou ele não está disponível.');
        $this->redirect('content/show/' . (int) ($_POST['id_conteudo'] ?? 0)); // Volta pra publicação
    }

    // Essa função atualiza o texto de um comentário no banco (se o usuário for o autor ou admin)
    public function edit(string $id = ''): void
    {
        $user = $this->requireLogin(); // Garante que está logado e pega os dados do usuário
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        $this->checkCsrf(); // Confere o token de segurança

        $contentId = (int) ($_POST['id_conteudo'] ?? 0); // Pega o ID da publicação para saber pra onde voltar
        $text = trim((string) ($_POST['texto'] ?? '')); // Pega o novo texto editado

        // Checa o tamanho do texto e tenta atualizar no banco (verificando se é o dono ou admin)
        if ($text === '' || strlen($text) > 3000) {
            $this->flash('danger', 'O comentário deve ter entre 1 e 3.000 caracteres.');
        } elseif (!PortalComment::update((int) $id, (int) $user['id_usuario'], $text, $this->isAdmin())) {
            $this->flash('danger', 'Não foi possível editar este comentário.'); // Falha se não tiver permissão
        } else {
            $this->flash('success', 'Comentário atualizado.');
        }
        $this->redirect('content/show/' . $contentId); // Volta pra página da publicação
    }

    // Essa função apaga um comentário do banco de dados (se o usuário for o autor ou admin)
    public function delete(string $id = ''): void
    {
        $user = $this->requireLogin(); // Garante que está logado
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        $this->checkCsrf(); // Confere o token de segurança

        $contentId = (int) ($_POST['id_conteudo'] ?? 0); // ID da publicação para redirecionar depois

        // Tenta remover o comentário no banco (só apaga se for o dono do comentário ou admin)
        if (PortalComment::remove((int) $id, (int) $user['id_usuario'], $this->isAdmin())) {
            $this->flash('success', 'Comentário removido.');
        } else {
            $this->flash('danger', 'Não foi possível remover este comentário.');
        }
        $this->redirect('content/show/' . $contentId); // Volta pra publicação
    }

    // Essa função (exclusiva de admin) altera a visibilidade do comentário ou fixa ele no topo no banco
    public function moderate(string $id = ''): void
    {
        $this->requireAdmin(); // Garante que só administradores acessem
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        $this->checkCsrf(); // Confere o token de segurança

        $status = (string) ($_POST['status'] ?? 'visivel'); // Pega o status enviado (ex: visível ou oculto)
        $pinned = isset($_POST['fixado']) && $_POST['fixado'] === '1'; // Vê se marcou para fixar o comentário (true/false)

        PortalComment::moderate((int) $id, $status, $pinned); // Atualiza status e fixação desse comentário no banco
        $this->flash('success', 'Moderação do comentário atualizada.'); // Salva mensagem de sucesso
        $this->redirect('admin/index'); // Volta pro painel administrativo
    }
}