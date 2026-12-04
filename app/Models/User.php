<?php
namespace App\Models;

// Model simples responsável por listar, buscar, validar e cadastrar usuários básicos na tabela 'usuario'
class User
{
    // Essa função busca no banco todos os usuários ativos (ativo = 1) ordenados pelo nome em ordem alfabética
    public static function all(): array
    {
        return Database::connect()
            ->query('SELECT id_usuario, nome, email
                     FROM usuario
                     WHERE ativo = 1
                     ORDER BY nome')
            ->fetchAll(); // Roda a consulta e devolve a lista de usuários
    }

    // Essa função busca no banco um único usuário ativo pelo ID dele
    public static function find(int $id): ?array
    {
        $stmt = Database::connect()->prepare(
            'SELECT id_usuario, nome, email
             FROM usuario
             WHERE id_usuario = ? AND ativo = 1'
        );
        $stmt->execute([$id]); // Executa o SELECT trocando o '?' pelo ID informado
        return $stmt->fetch() ?: null; // Retorna os dados do usuário ou null se não achar
    }

    // Essa função verifica no banco se o e-mail informado já está cadastrado (retorna true se existir)
    public static function emailExists(string $email): bool
    {
        $stmt = Database::connect()->prepare(
            'SELECT 1 FROM usuario WHERE email = ?'
        );
        $stmt->execute([$email]);
        return (bool) $stmt->fetchColumn();
    }

    // Essa função criptografa a senha, grava o novo usuário comum ('final') no banco e devolve o ID gerado
    public static function create(string $nome, string $email, string $senha): int
    {
        $hash = password_hash($senha, PASSWORD_DEFAULT); // Gera o hash criptografado da senha

        $pdo  = Database::connect(); // Pega a conexão com o banco
        $stmt = $pdo->prepare(
            "INSERT INTO usuario (nome, email, senha, tipo_user)
             VALUES (?, ?, ?, 'final')"
        );
        $stmt->execute([$nome, $email, $hash]); // Insere o registro na tabela 'usuario'
        return (int) $pdo->lastInsertId(); // Retorna o ID do usuário recém-criado
    }
}