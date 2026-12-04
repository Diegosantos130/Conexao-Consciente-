<?php
namespace App\Controllers;

use App\Models\PortalAuth;
use App\Models\PortalProfile;

// Controlador que gerencia o perfil do usuário (visualizar, editar dados/foto e trocar senha)
class ProfileController extends PortalControllerBase
{
    // Essa função busca os dados de um usuário e as publicações dele no banco para exibir a página de perfil
    public function show(string $id = ''): void
    {
        // Se não passou ID na URL, usa o ID do próprio usuário que está logado
        $profileId = $id !== '' ? (int) $id : (int) ($this->currentUser()['id_usuario'] ?? 0);
        $profile = PortalAuth::findById($profileId); // Busca os dados do dono do perfil no banco
        
        // Se o usuário não existir no banco, mostra página 404
        if (!$profile) {
            http_response_code(404);
            $this->render('portal/not-found', ['title' => 'Perfil não encontrado']);
            return;
        }

        $viewer = $this->currentUser(); // Pega quem está visitando a página
        $isOwner = $viewer && (int) $viewer['id_usuario'] === $profileId; // Vê se o visitante é o próprio dono do perfil
        $isAdmin = $this->isAdmin(); // Vê se o visitante é administrador

        // Se for o dono do perfil ou admin, busca TODAS as publicações dele no banco (até rascunhos e ocultos)
        if ($isOwner || $isAdmin) {
            $statement = $this->database()->prepare(
                'SELECT id_conteudo, titulo, descricao, status, tipo_conteudo, data_publicacao
                 FROM conteudo WHERE id_usuario = ? ORDER BY data_atualizacao DESC LIMIT 20'
            );
        } else {
            // Se for outro visitante comum, busca no banco APENAS as publicações aprovadas e normais
            $statement = $this->database()->prepare(
                "SELECT id_conteudo, titulo, descricao, status, tipo_conteudo, data_publicacao
                 FROM conteudo WHERE id_usuario = ? AND status = 'publicado' AND status_moderacao = 'normal'
                 ORDER BY data_publicacao DESC LIMIT 20"
            );
        }
        $statement->execute([$profileId]); // Roda a consulta no banco passando o ID do usuário
        $contents = $statement->fetchAll(); // Pega a lista de publicações encontradas

        // Envia os dados do perfil e as publicações para montar a tela
        $this->render('profile/show', [
            'title' => 'Perfil de ' . $profile['nome'],
            'profile' => $profile,
            'contents' => $contents,
            'isOwner' => (bool) $isOwner,
        ]);
    }

    // Essa função busca os dados atuais do usuário logado no banco e abre o formulário de edição de perfil
    public function edit(): void
    {
        $user = $this->requireLogin(); // Garante que o usuário está logado
        $profile = PortalAuth::findById((int) $user['id_usuario']); // Busca os dados atualizados dele no banco
        $this->render('profile/edit', ['title' => 'Editar perfil', 'profile' => $profile, 'errors' => []]);
    }

    // Essa função valida os dados editados, salva a nova foto (se enviou) e atualiza o perfil no banco
    public function update(): void
    {
        $user = $this->requireLogin(); // Garante que está logado
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.'); // Só aceita envio via formulário (POST)
        }
        $this->checkCsrf(); // Confere o token de segurança

        // Pega e limpa os textos digitados
        $name = trim((string) ($_POST['nome'] ?? ''));
        $profileType = trim((string) ($_POST['perfil_atuacao'] ?? ''));
        $bio = trim((string) ($_POST['biografia'] ?? ''));

        // Valida o tamanho máximo do nome, perfil de atuação e biografia
        $errors = [];
        if ($name === '' || strlen($name) > 100) $errors[] = 'Informe um nome com até 100 caracteres.';
        if (strlen($profileType) > 50) $errors[] = 'O perfil de atuação deve ter até 50 caracteres.';
        if (strlen($bio) > 2000) $errors[] = 'A biografia deve ter até 2.000 caracteres.';

        // Se deu erro, volta pro formulário mostrando os avisos e mantendo o que foi digitado
        if ($errors) {
            $this->render('profile/edit', ['title' => 'Editar perfil', 'profile' => array_merge($user, $_POST), 'errors' => $errors]);
            return;
        }

        try {
            // Faz upload da nova foto de perfil para a pasta 'perfis' (se o usuário escolheu alguma)
            $photo = $this->uploadFile($_FILES['foto_perfil'] ?? [], 'perfis', ['image/jpeg', 'image/png', 'image/webp']);
            
            PortalProfile::update((int) $user['id_usuario'], $name, $profileType, $bio, $photo); // Atualiza os dados no banco
            if ($photo) $this->deleteStoredFile($user['foto_perfil'] ?? null); // Se subiu foto nova, apaga a antiga do servidor
            $_SESSION['cc_user'] = PortalAuth::findById((int) $user['id_usuario']); // Atualiza os dados do usuário na sessão
        } catch (\Throwable $exception) {
            $this->flash('danger', $exception->getMessage()); // Mostra mensagem de erro (ex: foto maior que 5 MB)
            $this->redirect('profile/edit');
        }

        $this->flash('success', 'Perfil atualizado.'); // Salva mensagem de sucesso
        $this->redirect('profile/show/' . (int) $user['id_usuario']); // Redireciona de volta pro perfil
    }

    // Essa função confere a senha atual no banco, valida a nova senha e salva a troca criptografada no banco
    public function changePassword(): void
    {
        $user = $this->requireLogin(); // Garante que está logado
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        $this->checkCsrf(); // Confere o token de segurança

        // Pega a senha atual, a nova e a confirmação
        $old = (string) ($_POST['senha_atual'] ?? '');
        $new = (string) ($_POST['senha_nova'] ?? '');
        $confirm = (string) ($_POST['confirmar_senha'] ?? '');

        $account = PortalAuth::findByEmail((string) $user['email']); // Busca os dados da conta (incluindo o hash da senha) no banco

        // Checa se a senha atual bate com a do banco, se a nova tem entre 8 e 72 caracteres e se a confirmação é igual
        if (!$account || !password_verify($old, $account['senha'])) {
            $this->flash('danger', 'A senha atual não confere.');
        } elseif (strlen($new) < 8 || strlen($new) > 72) {
            $this->flash('danger', 'A nova senha deve ter entre 8 e 72 caracteres.');
        } elseif ($new !== $confirm) {
            $this->flash('danger', 'A confirmação da nova senha não confere.');
        } else {
            // Gera o hash criptografado da nova senha e atualiza no banco de dados
            PortalProfile::changePassword((int) $user['id_usuario'], password_hash($new, PASSWORD_DEFAULT));
            $this->flash('success', 'Senha alterada com segurança.');
        }

        $this->redirect('profile/edit'); // Volta para a tela de edição de perfil
    }
}