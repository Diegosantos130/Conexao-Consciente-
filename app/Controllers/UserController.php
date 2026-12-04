<?php
namespace App\Controllers;

use App\Models\User;
use App\Validators\UserValidator;

// Controlador que gerencia a listagem, visualização e cadastro de usuários
class UserController
{
    // Essa função busca todos os usuários no banco de dados e mostra a tela de listagem
    public function index(): void
    {
        $this->render('users/index', [
            'title' => 'Usuários',
            'users' => User::all(), // Busca a lista completa de usuários no banco
        ]);
    }

    // Essa função busca um único usuário pelo ID no banco e exibe na tela de listagem
    public function show(string $id = ''): void
    {
        $user = User::find((int) $id); // Busca no banco o usuário com esse ID
        if (!$user) {
            http_response_code(404);
            exit('Usuário não encontrado'); // Para tudo se não achar o usuário
        }
        $this->render('users/index', [
            'title' => 'Usuário',
            'users' => [$user], // Manda o usuário dentro de um array para reaproveitar a tela de listagem
        ]);
    }

    // Essa função gera o token de segurança e abre o formulário de cadastro de novo usuário
    public function create(): void
    {
        $this->render('users/form', [
            'title'  => 'Novo usuário',
            'errors' => [],
            'old'    => [],
            'csrf'   => $this->csrfToken(), // Cria e envia o token de segurança para o formulário
        ]);
    }

    // Essa função valida os dados enviados e salva o novo usuário no banco de dados
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido'); // Bloqueia se não vier de um envio de formulário (POST)
        }
        $this->checkCsrf(); // Confere o token de segurança do formulário

        // Pega os dados do formulário e limpa espaços das pontas do nome e e-mail
        $input = [
            'nome'  => trim($_POST['nome'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'senha' => $_POST['senha'] ?? '', // Senha não leva trim para não alterar o que o usuário digitou
        ];

        // Usa a classe UserValidator para validar nome, e-mail e senha
        $errors = (new UserValidator())->validate($input);
        
        // Se passou nas validações iniciais, consulta no banco se o e-mail já existe
        if (!$errors && User::emailExists($input['email'])) {
            $errors['email'] = 'Este e-mail já está cadastrado.';
        }

        // Se deu erro, volta pro formulário com código 422 mostrando os avisos e mantendo nome/e-mail
        if ($errors) {
            http_response_code(422);
            $this->render('users/form', [
                'title'  => 'Novo usuário',
                'errors' => $errors,
                // A senha nunca volta para o formulário por segurança
                'old'    => ['nome' => $input['nome'], 'email' => $input['email']],
                'csrf'   => $this->csrfToken(),
            ]);
            return;
        }

        User::create($input['nome'], $input['email'], $input['senha']); // Grava o novo usuário no banco de dados
        header('Location: ' . url('user/index')); // Redireciona para a lista de usuários
        exit;
    }

    // Essa função inicia a sessão (se precisar) e gera/retorna o token de segurança CSRF
    private function csrfToken(): string
    {
        session_status() === PHP_SESSION_NONE && session_start();
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    // Essa função compara o token enviado pelo formulário com o token salvo na sessão
    private function checkCsrf(): void
    {
        session_status() === PHP_SESSION_NONE && session_start();
        if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
            http_response_code(403);
            exit('Token inválido'); // Bloqueia o envio se os tokens não forem iguais
        }
    }

    // Essa função carrega o arquivo HTML da tela (view), injeta as variáveis e encaixa no layout principal
    private function render(string $view, array $data = []): void
    {
        $base = __DIR__ . '/../Views/'; // Caminho da pasta de telas

        // Função interna que transforma chaves do array em variáveis e captura o HTML gerado
        $renderFile = static function (string $__file, array $__data): string {
            extract($__data, EXTR_SKIP); // Transforma ['title' => 'Oi'] na variável $title
            ob_start(); // Começa a guardar o HTML na memória
            require $__file; // Executa o arquivo da tela
            return ob_get_clean(); // Devolve o HTML pronto como texto
        };

        $content = $renderFile($base . $view . '.php', $data); // Monta o miolo da tela
        $vars = $data + ['content' => $content]; // Junta os dados com o HTML do miolo
        echo $renderFile($base . 'layouts/main.php', $vars); // Encaixa no layout principal e imprime na página
    }
}