<?php
namespace App\Controllers;

use App\Models\Database;

// Classe base que reúne funções prontas e compartilhadas por todos os outros controladores
abstract class PortalControllerBase
{
    // Essa função vê se existe um usuário logado na sessão e retorna os dados dele (ou null se não tiver)
    protected function currentUser(): ?array
    {
        return isset($_SESSION['cc_user']) && is_array($_SESSION['cc_user'])
            ? $_SESSION['cc_user']
            : null;
    }

    // Essa função checa se o usuário logado atualmente é um administrador (retorna true ou false)
    protected function isAdmin(): bool
    {
        return ($this->currentUser()['tipo_user'] ?? '') === 'admin';
    }

    // Essa função vê se o usuário logado pode publicar conteúdo educativo direto (se é admin OU especialista verificado)
    protected function isPublisher(): bool
    {
        $user = $this->currentUser();
        return $user !== null && (
            ($user['tipo_user'] ?? '') === 'admin'
            || (int) ($user['especialista_verificado'] ?? 0) === 1
        );
    }

    // Essa função exige que o usuário esteja logado; se não estiver, manda para a tela de login
    protected function requireLogin(): array
    {
        $user = $this->currentUser();
        if (!$user) {
            $this->flash('info', 'Entre na sua conta para continuar.'); // Guarda aviso na sessão
            $this->redirect('auth/login'); // Redireciona para o login
        }
        return $user; // Retorna os dados do usuário logado
    }

    // Essa função exige que o usuário esteja logado E seja administrador (senão bloqueia com erro 403)
    protected function requireAdmin(): array
    {
        $user = $this->requireLogin(); // Primeiro garante que está logado
        if (($user['tipo_user'] ?? '') !== 'admin') {
            http_response_code(403);
            exit('Acesso restrito à administração.'); // Bloqueia quem não for admin
        }
        return $user;
    }

    // Essa função exige que o usuário seja administrador ou especialista verificado para acessar a ação
    protected function requirePublisher(): array
    {
        $user = $this->requireLogin(); // Primeiro garante que está logado
        if (($user['tipo_user'] ?? '') !== 'admin'
            && (int) ($user['especialista_verificado'] ?? 0) !== 1) {
            http_response_code(403);
            exit('A publicação de conteúdos educativos é permitida a especialistas verificados e administradores.');
        }
        return $user;
    }

    // Essa função gera um código secreto (token CSRF) e guarda na sessão para proteger os formulários
    protected function csrfToken(): string
    {
        return $_SESSION['cc_csrf'] ??= bin2hex(random_bytes(32)); // Se ainda não existe, cria 64 caracteres aleatórios
    }

    // Essa função compara o token enviado pelo formulário com o token salvo na sessão para evitar ataques
    protected function checkCsrf(): void
    {
        $sent = (string) ($_POST['csrf'] ?? ''); // Pega o token que veio escondido no formulário
        $known = (string) ($_SESSION['cc_csrf'] ?? ''); // Pega o token verdadeiro guardado na sessão
        if ($known === '' || !hash_equals($known, $sent)) {
            http_response_code(403);
            exit('Token de segurança inválido. Atualize a página e tente novamente.'); // Bloqueia se não baterem
        }
    }

    // Essa função guarda mensagens temporárias na sessão (ex: "Salvo com sucesso") para exibir na próxima tela
    protected function flash(string $type, string $message): void
    {
        $_SESSION['cc_flash'][] = ['type' => $type, 'message' => $message];
    }

    // Essa função lê todas as mensagens temporárias guardadas na sessão e já apaga elas para não repetir depois
    protected function pullFlashes(): array
    {
        $messages = $_SESSION['cc_flash'] ?? [];
        unset($_SESSION['cc_flash']); // Limpa da sessão após pegar
        return is_array($messages) ? $messages : [];
    }

    // Essa função redireciona o navegador do usuário para outra rota/página do portal e encerra o código
    protected function redirect(string $route = 'home/index'): never
    {
        header('Location: ' . url('portal.php?r=' . rawurlencode($route)));
        exit;
    }

    // Essa função carrega o arquivo HTML da tela (view), injeta os dados e encaixa dentro do layout padrão
    protected function render(string $view, array $data = [], bool $authLayout = false): void
    {
        $base = __DIR__ . '/../Views/'; // Caminho da pasta de telas (Views)
        $file = $base . $view . '.php'; // Caminho completo do arquivo da tela pedida
        if (!is_file($file)) {
            throw new \RuntimeException('Visualização não encontrada: ' . $view);
        }

        // Função interna que transforma chaves do array em variáveis e captura o HTML gerado pela view
        $renderFile = static function (string $path, array $vars): string {
            extract($vars, EXTR_SKIP); // Transforma ['titulo' => 'Oi'] na variável $titulo
            ob_start(); // Inicia a captura do HTML na memória
            require $path; // Executa o arquivo PHP da tela
            return (string) ob_get_clean(); // Devolve o HTML pronto como texto
        };

        // Envia automaticamente o token CSRF, o usuário logado e as mensagens flash para qualquer tela
        $data['csrf'] ??= $this->csrfToken();
        $data['currentUser'] ??= $this->currentUser();
        $data['flashes'] ??= $this->pullFlashes();

        $content = $renderFile($file, $data); // Renderiza o miolo da página
        $layout = $authLayout ? 'layouts/auth.php' : 'layouts/portal.php'; // Escolhe o layout (tela de login ou portal)
        echo $renderFile($base . $layout, $data + ['content' => $content]); // Joga o miolo dentro do layout e imprime na tela
    }

    // Essa função abre e retorna a conexão PDO com o banco de dados
    protected function database(): \PDO
    {
        return Database::connect();
    }

    // Essa função limpa espaços das pontas e corta um texto para não passar do limite máximo de caracteres
    protected function text(string $value, int $max = 10000): string
    {
        $value = trim($value);
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $max, 'UTF-8'); // Corta respeitando acentos (UTF-8)
        }
        return substr($value, 0, $max);
    }

    // Essa função valida o arquivo enviado (tamanho, tipo real), gera um nome aleatório e salva na pasta uploads
    protected function uploadFile(array $file, string $folder, array $allowedMime, int $maxBytes = 5242880): ?string
    {
        // Se nenhum arquivo foi selecionado no formulário, retorna null sem erro
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        // Verifica se ocorreu algum erro durante o envio do arquivo
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('O envio do arquivo não foi concluído.');
        }
        // Confere por segurança se o arquivo realmente veio via upload HTTP
        if (!is_uploaded_file($file['tmp_name'] ?? '')) {
            throw new \RuntimeException('Arquivo enviado inválido.');
        }
        // Verifica se o arquivo não está vazio e se não passa do limite (padrão 5 MB)
        if ((int) ($file['size'] ?? 0) <= 0 || (int) $file['size'] > $maxBytes) {
            throw new \RuntimeException('O arquivo deve ter tamanho máximo de 5 MB.');
        }

        // Lê o conteúdo real do arquivo (MIME type) para impedir que alguém renomeie um vírus para .jpg
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $extensionByMime = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ];
        // Bloqueia se o formato não estiver na lista de permitidos
        if (!in_array($mime, $allowedMime, true) || !isset($extensionByMime[$mime])) {
            throw new \RuntimeException('Formato não permitido. Use JPG, PNG, WEBP ou PDF, conforme o campo.');
        }

        // Cria a pasta de destino dentro de public/uploads caso ela ainda não exista
        $directory = __DIR__ . '/../../public/uploads/' . trim($folder, '/');
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('Não foi possível preparar a pasta de arquivos.');
        }

        // Gera um nome único aleatório para não sobrescrever arquivos existentes e move para a pasta final
        $filename = bin2hex(random_bytes(16)) . '.' . $extensionByMime[$mime];
        if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
            throw new \RuntimeException('Não foi possível salvar o arquivo enviado.');
        }

        // Retorna o caminho relativo do arquivo salvo (ex: 'uploads/conteudos/abc123.jpg')
        return 'uploads/' . trim($folder, '/') . '/' . $filename;
    }

    // Essa função apaga um arquivo físico da pasta public/uploads (usada ao editar capa ou excluir publicação)
    protected function deleteStoredFile(?string $relativePath): void
    {
        // Bloqueia se o caminho estiver vazio ou tentar voltar pastas usando '..' (segurança)
        if (!$relativePath || str_contains($relativePath, '..')) {
            return;
        }
        $full = __DIR__ . '/../../public/' . ltrim($relativePath, '/'); // Monta o caminho completo no servidor
        if (is_file($full)) {
            @unlink($full); // Apaga o arquivo do disco
        }
    }
}