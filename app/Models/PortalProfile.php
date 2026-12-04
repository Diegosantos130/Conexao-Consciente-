<?php
namespace App\Models;

// Model responsável por atualizar dados do perfil, trocar senha, listar usuários e gerenciar especialistas no banco
class PortalProfile
{
    // Essa função atualiza nome, perfil de atuação, biografia e foto de perfil do usuário no banco (mantendo a foto antiga se nenhuma nova foi enviada)
    public static function update(int $id, string $name, string $profile, string $bio, ?string $photo): void
    {
        $statement = Database::connect()->prepare(
            'UPDATE usuario SET nome = ?, perfil_atuacao = ?, biografia = ?,
             foto_perfil = COALESCE(?, foto_perfil) WHERE id_usuario = ?'
        );
        $statement->execute([$name, $profile, $bio, $photo, $id]); // Executa o UPDATE na tabela 'usuario'
    }

    // Essa função grava o novo hash de senha do usuário na tabela 'usuario'
    public static function changePassword(int $id, string $hash): void
    {
        $statement = Database::connect()->prepare('UPDATE usuario SET senha = ? WHERE id_usuario = ?');
        $statement->execute([$hash, $id]); // Atualiza apenas a coluna 'senha' daquele ID
    }

    // Essa função busca no banco a lista de usuários cadastrados (do mais recente para o mais antigo) para exibir no painel admin
    public static function users(int $limit = 100): array
    {
        $limit = max(1, min($limit, 200)); // Garante que o limite fique entre 1 e 200 usuários
        return Database::connect()->query(
            'SELECT id_usuario, nome, email, tipo_user, perfil_atuacao, cargo,
                    especialista_verificado, ativo, data_cadastro
             FROM usuario ORDER BY data_cadastro DESC LIMIT ' . $limit
        )->fetchAll(); // Roda a consulta e devolve a lista de usuários
    }

    // Essa função marca (1) ou desmarca (0) um usuário comum como especialista verificado no banco
    public static function setSpecialist(int $id, bool $verified): void
    {
        $statement = Database::connect()->prepare(
            'UPDATE usuario SET especialista_verificado = ? WHERE id_usuario = ? AND tipo_user = \'final\''
        );
        $statement->execute([$verified ? 1 : 0, $id]); // Atualiza apenas se o usuário for do tipo 'final' (não altera admins)
    }
}