<?php
namespace App\Models;

use PDO;

// Classe responsável por abrir e manter a conexão com o banco de dados MySQL
class Database
{
    // Guarda a conexão PDO na memória para reaproveitar durante toda a página (padrão Singleton)
    private static ?PDO $pdo = null;

    // Essa função lê as configurações do banco e abre a conexão PDO (se ainda não estiver aberta)
    public static function connect(): PDO
    {
        // Carrega o arquivo de configuração que tem host, nome do banco, usuário e senha
        $db = require __DIR__ . '/../../config/database.php';

        // Se já existir uma conexão aberta em $pdo, devolve ela; senão, cria uma nova conexão agora
        return self::$pdo ??= new PDO(
            "mysql:host={$db['host']};dbname={$db['name']};charset={$db['charset']}",
            $db['user'],
            $db['pass'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Faz o PHP mostrar erros detalhados se algum SQL falhar
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Faz as buscas do banco virem como array associativo (ex: $user['nome'])
            ]
        );
    }
}