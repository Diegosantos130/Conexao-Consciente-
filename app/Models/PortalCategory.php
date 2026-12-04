<?php
namespace App\Models;

// Model responsável por buscar informações da tabela 'categoria' no banco de dados
class PortalCategory
{
    // Essa função busca todas as categorias cadastradas no banco em ordem alfabética pelo nome
    public static function all(): array
    {
        return Database::connect()->query(
            'SELECT id_categoria, nome_categoria, descricao FROM categoria ORDER BY nome_categoria'
        )->fetchAll(); // Roda a consulta e devolve a lista completa em formato de array
    }

    // Essa função busca uma única categoria no banco a partir do ID dela
    public static function find(int $id): ?array
    {
        $statement = Database::connect()->prepare(
            'SELECT id_categoria, nome_categoria, descricao FROM categoria WHERE id_categoria = ?'
        );
        $statement->execute([$id]); // Executa o SELECT trocando o '?' pelo ID passado
        return $statement->fetch() ?: null; // Retorna os dados da categoria ou null se não existir
    }

    // Essa função busca uma única categoria no banco pelo nome exato dela (ex: 'Relatos e experiências')
    public static function findByName(string $name): ?array
    {
        $statement = Database::connect()->prepare(
            'SELECT id_categoria, nome_categoria, descricao FROM categoria WHERE nome_categoria = ? LIMIT 1'
        );
        $statement->execute([$name]); // Executa o SELECT trocando o '?' pelo nome da categoria
        return $statement->fetch() ?: null; // Retorna os dados da categoria ou null se não encontrar
    }
}