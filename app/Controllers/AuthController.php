<?php
namespace App\Controllers;

use App\Models\PortalAuth;

// Controlador que gerencia tudo de autenticação (entrar, sair, criar conta)
class AuthController extends PortalControllerBase
{
    // Essa função vê se o usuário já está logado; se não estiver, mostra a tela de login
    public function login(): void
    {
        if ($this->currentUser()) {
            $this->redirect('home/index'); // Se já estiver logado, manda direto pra página inicial
        }
        $this->render('auth/login', ['title' => 'Entrar'], true); // Carrega a tela de login
    }

    // Essa função busca o usuário no banco, verifica a senha e faz o login na sessão
    public function authenticate(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.'); 
        }
        $this->checkCsrf(); 
        $email = strtolower(trim((string) ($_POST['email'] ?? ''))); // Pega o e-mail, tira espaços e deixa tudo minúsculo
        $password = (string) ($_POST['senha'] ?? ''); // Pega a senha digitada

        // Busca o usuário no banco de dados pelo e-mail (se o formato do e-mail for válido)
        $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? PortalAuth::findByEmail($email) : null;

        // Vê se achou o usuário, se a conta está ativa (1) e se a senha digitada bate com a do banco
        if (!$user || (int) $user['ativo'] !== 1 || !password_verify($password, $user['senha'])) {
            $this->flash('danger', 'E-mail ou senha incorretos, ou conta desativada.'); // Salva mensagem de erro
            $this->redirect('auth/login'); // Volta pra tela de login
        }

        session_regenerate_id(true); 
        unset($user['senha']); 
        $_SESSION['cc_user'] = $user; 
        $_SESSION['cc_likes'] = []; 
        $this->flash('success', 'Bem-vindo(a), ' . $user['nome'] . '!'); 
        $this->redirect('home/index'); 
    }

    // Essa função vê se o usuário já está logado; se não estiver, mostra a tela de cadastro
    public function register(): void
    {
        if ($this->currentUser()) {
            $this->redirect('home/index'); // Se já estiver logado, manda pra home
        }
        $this->render('auth/register', ['title' => 'Criar conta'], true); // Carrega a tela de cadastro
    }

    // Essa função valida os dados, salva o novo usuário no banco de dados e já faz o login dele
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.'); // Só aceita envio via POST
        }
        $this->checkCsrf(); // Confere o token de segurança

        // Pega e limpa os dados enviados pelo formulário
        $name = trim((string) ($_POST['nome'] ?? '')); // Retira espaços desnecessários das extremidades
        $email = strtolower(trim((string) ($_POST['email'] ?? ''))); // Limpa espaços e deixa o e-mail em minúsculo
        $password = (string) ($_POST['senha'] ?? '');
        $confirm = (string) ($_POST['confirmar_senha'] ?? '');
        $profile = trim((string) ($_POST['perfil_atuacao'] ?? 'Responsável'));
        $allowedProfiles = ['Responsável', 'Educador(a)', 'Criança ou adolescente', 'Outro'];

        // Faz as validações dos campos (tamanho, formato de e-mail, senha igual, etc.)
        $errors = [];
        if ($name === '' || strlen($name) > 100) {
            $errors[] = 'Informe um nome com até 100 caracteres.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) { // Verifica se o e-mail possui formato válido
            $errors[] = 'Informe um e-mail válido.';
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors[] = 'A senha deve ter entre 8 e 72 caracteres.';
        }
        if ($password !== $confirm) {
            $errors[] = 'A confirmação da senha não corresponde.';
        }
        if (!in_array($profile, $allowedProfiles, true)) {
            $errors[] = 'Selecione um perfil de atuação válido.';
        }
        // Consulta no banco de dados se esse e-mail já está cadastrado
        if (!$errors && PortalAuth::emailExists($email)) {
            $errors[] = 'Este e-mail já está cadastrado.';
        }
        // Se deu algum erro, volta pro formulário mostrando os erros e mantendo o que já foi digitado
        if ($errors) {
            $this->render('auth/register', ['title' => 'Criar conta', 'errors' => $errors,
                'old' => ['nome' => $name, 'email' => $email, 'perfil_atuacao' => $profile]], true);
            return;
        }

        $id = PortalAuth::create($name, $email, $password, $profile); // Insere o novo usuário no banco e pega o ID gerado
        $user = PortalAuth::findById($id); // Busca no banco os dados completos do usuário recém-criado
        session_regenerate_id(true); // Gera um novo ID de sessão
        $_SESSION['cc_user'] = $user; // Salva o usuário na sessão (já deixa logado)
        $_SESSION['cc_likes'] = []; // Inicializa as curtidas na sessão
        $this->flash('success', 'Conta criada. Você já pode participar das discussões.');
        $this->redirect('home/index'); // Manda pra página inicial
    }

    // Essa função vê se já existe um admin no banco; se não existir, mostra a tela ou cria o primeiro admin
    public function bootstrap(): void
    {
        // Consulta no banco se já existe algum administrador cadastrado
        if (PortalAuth::adminExists()) {
            $this->flash('info', 'A configuração inicial já foi concluída. Entre com uma conta administrativa.');
            $this->redirect('auth/login'); // Se já existe admin, bloqueia e manda pro login
        }
        // Se for acesso normal (GET), só exibe a tela de configuração inicial
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $this->render('auth/bootstrap', ['title' => 'Configuração inicial'], true);
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        $this->checkCsrf(); // Confere o token de segurança

        // Confere novamente no banco antes de salvar (evita criar dois admins se enviarem ao mesmo tempo)
        if (PortalAuth::adminExists()) {
            $this->flash('info', 'A conta administrativa já foi criada.');
            $this->redirect('auth/login');
        }

        // Pega e valida os dados digitados pro administrador
        $name = trim((string) ($_POST['nome'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['senha'] ?? '');
        $confirm = (string) ($_POST['confirmar_senha'] ?? '');
        $errors = [];
        if ($name === '' || strlen($name) > 100) $errors[] = 'Informe um nome com até 100 caracteres.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $errors[] = 'Informe um e-mail válido.';
        if (strlen($password) < 8 || strlen($password) > 72) $errors[] = 'A senha deve ter entre 8 e 72 caracteres.';
        if ($password !== $confirm) $errors[] = 'A confirmação da senha não corresponde.';
        if (!$errors && PortalAuth::emailExists($email)) $errors[] = 'Este e-mail já está cadastrado.'; // Checa no banco se o e-mail já existe

        // Se tiver erro, volta pra tela mostrando os avisos
        if ($errors) {
            $this->render('auth/bootstrap', ['title' => 'Configuração inicial', 'errors' => $errors,
                'old' => ['nome' => $name, 'email' => $email]], true);
            return;
        }

        PortalAuth::createAdmin($name, $email, $password); // Grava o primeiro administrador no banco de dados
        $this->flash('success', 'Primeira conta administrativa criada. Entre para começar a configurar o portal.');
        $this->redirect('auth/login'); // Redireciona pro login
    }

    // Essa função apaga os dados da sessão, limpa o cookie e desloga o usuário
    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.'); // Só permite deslogar via POST
        }
        $this->checkCsrf(); // Confere o token de segurança
        $_SESSION = []; // Esvazia todas as variáveis da sessão

        // Se o PHP usa cookies pra sessão, apaga o cookie no navegador do usuário
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '',
                (bool) ($params['secure'] ?? false), (bool) ($params['httponly'] ?? true));
        }

        session_destroy(); // Destrói a sessão no servidor
        header('Location: ' . url('portal.php')); // Redireciona pra página principal do portal
        exit;
    }
}