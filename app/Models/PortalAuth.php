<?php
namespace App\Models;

// Model responsável por falar diretamente com a tabela 'usuario' no banco de dados (buscar e criar contas)
class PortalAuth
{
    // Essa função busca no banco os dados de um usuário (incluindo o hash da senha) a partir do e-mail
    public static function findByEmail(string $email): ?array
    {
        $statement = Database::connect()->prepare(
            'SELECT id_usuario, nome, email, senha, tipo_user, perfil_atuacao,
                    foto_perfil, biografia, cargo, ativo, especialista_verificado, data_cadastro
             FROM usuario WHERE email = ? LIMIT 1'
        );
        $statement->execute([$email]); // Roda o SELECT trocando o '?' pelo e-mail
        return $statement->fetch() ?: null; // Retorna o array com os dados do usuário ou null se não achar
    }

    // Essa função busca no banco os dados de um usuário (sem a senha) a partir do ID dele
    public static function findById(int $id): ?array
    {
        $statement = Database::connect()->prepare(
            'SELECT id_usuario, nome, email, tipo_user, perfil_atuacao,
                    foto_perfil, biografia, cargo, ativo, especialista_verificado, data_cadastro
             FROM usuario WHERE id_usuario = ? LIMIT 1'
        );
        $statement->execute([$id]); // Roda o SELECT trocando o '?' pelo ID
        return $statement->fetch() ?: null; // Retorna os dados do perfil ou null se não existir
    }

    // Essa função conta quantos administradores existem no banco e retorna true se já houver pelo menos um
    public static function adminExists(): bool
    {
        return (int) Database::connect()->query("SELECT COUNT(*) FROM usuario WHERE tipo_user = 'admin'")->fetchColumn() > 0;
    }

    // Essa função checa no banco se um e-mail já está cadastrado (retorna true se existir, false se estiver livre)
    public static function emailExists(string $email): bool
    {
        $statement = Database::connect()->prepare('SELECT 1 FROM usuario WHERE email = ? LIMIT 1');
        $statement->execute([$email]);
        return (bool) $statement->fetchColumn();
    }

    // Essa função insere um novo usuário comum ('final') no banco com a senha criptografada e devolve o ID gerado
    public static function create(string $nome, string $email, string $senha, string $perfil): int
    {
        $pdo = Database::connect(); // Pega a conexão com o banco
        $statement = $pdo->prepare(
            "INSERT INTO usuario (nome, email, senha, tipo_user, perfil_atuacao, ativo, especialista_verificado)
             VALUES (?, ?, ?, 'final', ?, 1, 0)"
        );
        // Executa o INSERT salvando a senha como hash seguro (password_hash)
        $statement->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $perfil]);
        return (int) $pdo->lastInsertId(); // Retorna o ID do usuário que acabou de ser criado no banco
    }

    // Essa função insere uma nova conta de administrador ('admin') no banco de dados e devolve o ID gerado
    public static function createAdmin(string $nome, string $email, string $senha): int
    {
        $pdo = Database::connect(); // Pega a conexão com o banco
        $statement = $pdo->prepare(
            "INSERT INTO usuario (nome, email, senha, tipo_user, perfil_atuacao, cargo, ativo, especialista_verificado)
             VALUES (?, ?, ?, 'admin', 'Administrador', 'Administração', 1, 0)"
        );
        // Executa o INSERT já definindo tipo_user como 'admin' e criptografando a senha
        $statement->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);
        return (int) $pdo->lastInsertId(); // Retorna o ID do novo administrador criado
    }
}