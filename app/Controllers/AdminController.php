<?php
namespace App\Controllers;

use App\Models\PortalAuth;
use App\Models\PortalComment;
use App\Models\PortalContent;
use App\Models\PortalProfile;
use App\Models\PortalReportDetails;

// Controlador que gerencia o painel administrativo (moderação, denúncias, usuários e admins)
class AdminController extends PortalControllerBase
{
    // Essa função busca conteúdos pendentes, comentários denunciados e usuários no banco para montar o painel admin
    public function index(): void
    {
        $this->requireAdmin(); // Garante que só administradores logados acessem essa página

        $pendingContents = PortalContent::pending(50); // Busca no banco até 50 conteúdos pendentes/denunciados
        foreach ($pendingContents as &$item) {
            // Organiza e formata os detalhes das denúncias de cada conteúdo
            $item['relatorios'] = PortalReportDetails::enrich($item['denuncias_detalhes'] ?? null);
        }
        unset($item); // Limpa a referência do loop por segurança

        $reportedComments = PortalComment::reported(50); // Busca no banco até 50 comentários denunciados
        foreach ($reportedComments as &$comment) {
            // Organiza e formata os detalhes das denúncias de cada comentário
            $comment['relatorios'] = PortalReportDetails::enrich($comment['denuncias_detalhes'] ?? null);
        }
        unset($comment); // Limpa a referência do loop

        // Renderiza a tela do painel enviando os conteúdos, comentários e até 100 usuários buscados no banco
        $this->render('admin/index', [
            'title' => 'Painel administrativo',
            'pendingContents' => $pendingContents,
            'reportedComments' => $reportedComments,
            'users' => PortalProfile::users(100),
        ]);
    }

    // Essa função abre a tela de cadastro de admin ou valida e salva um novo administrador no banco
    public function createAdmin(): void
    {
        $this->requireAdmin(); // Só admin pode acessar

        // Se for acesso normal (GET), só exibe o formulário de cadastro
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $this->render('admin/create-admin', ['title' => 'Cadastrar administrador', 'errors' => []]);
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.'); // Bloqueia se não vier via envio de formulário (POST)
        }
        $this->checkCsrf(); // Verifica o token de segurança do formulário

        // Pega e limpa os dados digitados
        $name = trim((string) ($_POST['nome'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['senha'] ?? '');

        // Valida tamanho do nome, formato do e-mail e tamanho da senha
        $errors = [];
        if ($name === '' || strlen($name) > 100) $errors[] = 'Informe um nome com até 100 caracteres.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $errors[] = 'Informe um e-mail válido.';
        if (strlen($password) < 8 || strlen($password) > 72) $errors[] = 'A senha deve ter entre 8 e 72 caracteres.';
        if (!$errors && PortalAuth::emailExists($email)) $errors[] = 'Este e-mail já está cadastrado.'; // Checa no banco se o e-mail já existe

        // Se tiver erro, volta pro formulário mostrando os avisos e mantendo nome/e-mail
        if ($errors) {
            $this->render('admin/create-admin', ['title' => 'Cadastrar administrador', 'errors' => $errors,
                'old' => ['nome' => $name, 'email' => $email]]);
            return;
        }

        PortalAuth::createAdmin($name, $email, $password); // Grava o novo administrador no banco de dados
        $this->flash('success', 'Administrador autorizado cadastrado.'); // Salva mensagem de sucesso
        $this->redirect('admin/index'); // Volta pro painel admin
    }

    // Essa função marca ou desmarca um usuário como especialista verificado no banco de dados
    public function verifySpecialist(string $id = ''): void
    {
        $this->requireAdmin(); // Só admin pode acessar
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        $this->checkCsrf(); // Confere o token de segurança

        $verified = (($_POST['verificado'] ?? '0') === '1'); // Vê se o formulário pediu pra marcar (1) ou desmarcar (0)
        PortalProfile::setSpecialist((int) $id, $verified); // Atualiza o status de especialista desse usuário no banco

        // Salva a mensagem correspondente e volta pro painel
        $this->flash('success', $verified
            ? 'Perfil marcado como especialista verificado. Confirme os dados profissionais antes de conceder essa permissão.'
            : 'Verificação de especialista removida.');
        $this->redirect('admin/index');
    }

    // Essa função altera o status de moderação de um conteúdo no banco (oculta ou libera pro público)
    public function moderateContent(string $id = ''): void
    {
        $this->requireAdmin(); // Só admin pode acessar
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        $this->checkCsrf(); // Confere o token de segurança

        $status = (string) ($_POST['status_moderacao'] ?? 'normal'); // Pega o novo status enviado ('oculto' ou 'normal')
        PortalContent::moderate((int) $id, $status); // Atualiza o status desse conteúdo no banco de dados

        $this->flash('success', $status === 'oculto' ? 'Conteúdo ocultado da área pública.' : 'Conteúdo liberado.');
        $this->redirect('admin/index'); // Volta pro painel admin
    }

    // Essa função ativa ou desativa a conta de um usuário comum direto no banco de dados
    public function activateUser(string $id = ''): void
    {
        $this->requireAdmin(); // Só admin pode acessar
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        $this->checkCsrf(); // Confere o token de segurança

        $active = (($_POST['ativo'] ?? '1') === '1') ? 1 : 0; // Define 1 pra ativar ou 0 pra desativar

        // Prepara e executa o UPDATE no banco mudando o campo 'ativo' (só afeta usuários do tipo 'final', não admins)
        $statement = $this->database()->prepare("UPDATE usuario SET ativo = ? WHERE id_usuario = ? AND tipo_user = 'final'");
        $statement->execute([$active, (int) $id]);

        $this->flash('success', $active ? 'Conta reativada.' : 'Conta desativada.'); // Salva mensagem de confirmação
        $this->redirect('admin/index'); // Volta pro painel admin
    }
}