<?php
namespace App\Models;

// Model responsável por falar diretamente com a tabela 'comentario' no banco de dados (listar, criar, denunciar, editar, apagar e moderar)
class PortalComment
{
    // Essa função busca no banco todos os comentários visíveis de uma publicação, trazendo junto os dados do autor (nome, foto, se é especialista)
    public static function byContent(int $contentId): array
    {
        $statement = Database::connect()->prepare(
            "SELECT cm.id_comentario, cm.id_conteudo, cm.id_usuario, cm.id_comentario_pai,
                    cm.texto, cm.fixado, cm.status, cm.quant_denuncias, cm.motivo_denuncia,
                    cm.data_hora, cm.denuncias_detalhes, u.nome AS autor_nome, u.foto_perfil AS autor_foto,
                    u.tipo_user AS autor_tipo, u.especialista_verificado
             FROM comentario cm INNER JOIN usuario u ON u.id_usuario = cm.id_usuario
             WHERE cm.id_conteudo = ? AND cm.status <> 'removido'
             ORDER BY cm.fixado DESC, cm.data_hora ASC"
        );
        $statement->execute([$contentId]); // Roda o SELECT filtrando pelo ID da publicação (deixando os fixados no topo)
        return $statement->fetchAll(); // Devolve a lista de comentários encontrados
    }

    // Essa função salva um novo comentário (ou resposta a outro comentário) na tabela 'comentario'
    public static function create(int $contentId, int $userId, string $text, ?int $parentId = null): void
    {
        $pdo = Database::connect(); // Abre a conexão com o banco

        // Se for uma resposta, confere primeiro no banco se o comentário pai realmente existe e não foi removido
        if ($parentId !== null) {
            $check = $pdo->prepare('SELECT 1 FROM comentario WHERE id_comentario = ? AND id_conteudo = ? AND status <> \'removido\'');
            $check->execute([$parentId, $contentId]);
            if (!$check->fetchColumn()) {
                throw new \InvalidArgumentException('O comentário respondido não existe.');
            }
        }

        // Grava o comentário no banco com status 'visivel', 0 denúncias e a data/hora atual (NOW())
        $statement = $pdo->prepare(
            'INSERT INTO comentario (id_conteudo, id_usuario, id_comentario_pai, texto, fixado, status, quant_denuncias, data_hora)
             VALUES (?, ?, ?, ?, 0, \'visivel\', 0, NOW())'
        );
        $statement->execute([$contentId, $userId, $parentId, $text]);
    }

    // Essa função registra uma denúncia no comentário, evita que o mesmo usuário denuncie duas vezes e muda o status para 'denunciado'
    public static function report(int $id, int $userId, string $reason): bool
    {
        $pdo = Database::connect();
        $pdo->beginTransaction(); // Inicia uma transação para garantir que duas denúncias simultâneas não se atropelam
        try {
            // Busca e trava a linha do comentário no banco (FOR UPDATE) para ler o JSON de denúncias anteriores
            $select = $pdo->prepare("SELECT denuncias_detalhes FROM comentario WHERE id_comentario = ? AND status <> 'removido' FOR UPDATE");
            $select->execute([$id]);
            $raw = $select->fetchColumn();
            if ($raw === false) { $pdo->commit(); return false; } // Se o comentário não existir, cancela

            $reports = json_decode((string) $raw, true); // Converte o JSON do banco em array PHP
            if (!is_array($reports)) $reports = [];

            // Percorre as denúncias já feitas; se esse usuário já denunciou antes, cancela e retorna false
            foreach ($reports as $report) {
                if ((int) ($report['id_usuario'] ?? 0) === $userId) { $pdo->commit(); return false; }
            }

            // Adiciona a nova denúncia na lista e atualiza a contagem, o motivo, o JSON e o status no banco
            $reports[] = ['id_usuario' => $userId, 'motivo' => $reason, 'data_hora' => date('Y-m-d H:i:s')];
            $update = $pdo->prepare("UPDATE comentario SET quant_denuncias = ?, motivo_denuncia = ?,
                denuncias_detalhes = ?, status = 'denunciado' WHERE id_comentario = ?");
            $update->execute([count($reports), $reason, json_encode($reports, JSON_UNESCAPED_UNICODE), $id]);
            
            $pdo->commit(); // Confirma e salva as alterações no banco
            return true;
        } catch (\Throwable $exception) {
            $pdo->rollBack(); // Se der algum erro no meio, desfaz tudo o que foi feito
            throw $exception;
        }
    }

    // Essa função altera o texto de um comentário no banco (conferindo se é o dono do comentário ou admin)
    public static function update(int $id, int $userId, string $text, bool $admin = false): bool
    {
        $sql = 'UPDATE comentario SET texto = ? WHERE id_comentario = ?';
        $params = [$text, $id];

        // Se não for admin, exige no SQL que o comentário pertença ao usuário logado e esteja visível
        if (!$admin) {
            $sql .= ' AND id_usuario = ? AND status = \'visivel\'';
            $params[] = $userId;
        }
        $statement = Database::connect()->prepare($sql);
        $statement->execute($params);
        return $statement->rowCount() > 0; // Retorna true se conseguiu alterar alguma linha no banco
    }

    // Essa função faz a exclusão lógica (soft delete) no banco, mudando o status do comentário para 'removido'
    public static function remove(int $id, int $userId, bool $admin = false): bool
    {
        $sql = "UPDATE comentario SET status = 'removido' WHERE id_comentario = ?";
        $params = [$id];

        // Se não for admin, só deixa apagar se o comentário for do próprio usuário
        if (!$admin) {
            $sql .= ' AND id_usuario = ?';
            $params[] = $userId;
        }
        $statement = Database::connect()->prepare($sql);
        $statement->execute($params);
        return $statement->rowCount() > 0; // Retorna true se marcou como removido no banco
    }

    // Essa função (usada pelo admin) atualiza o status do comentário e se ele fica fixado no topo no banco
    public static function moderate(int $id, string $status, bool $pinned = false): void
    {
        // Valida se o status enviado é um dos permitidos
        if (!in_array($status, ['visivel', 'denunciado', 'removido'], true)) {
            throw new \InvalidArgumentException('Situação de comentário inválida.');
        }
        $statement = Database::connect()->prepare(
            'UPDATE comentario SET status = ?, fixado = ? WHERE id_comentario = ?'
        );
        $statement->execute([$status, $pinned ? 1 : 0, $id]); // Salva o novo status e o fixado (1 ou 0) no banco
    }

    // Essa função busca no banco os comentários com status 'denunciado' (com nome do autor e título do post) para o painel admin
    public static function reported(int $limit = 50): array
    {
        $limit = max(1, min($limit, 100)); // Garante que o limite fique entre 1 e 100 resultados
        return Database::connect()->query(
            "SELECT cm.id_comentario, cm.id_conteudo, cm.texto, cm.status,
                    cm.quant_denuncias, cm.motivo_denuncia, cm.data_hora, cm.denuncias_detalhes,
                    u.nome AS autor_nome, c.titulo AS conteudo_titulo
             FROM comentario cm
             INNER JOIN usuario u ON u.id_usuario = cm.id_usuario
             INNER JOIN conteudo c ON c.id_conteudo = cm.id_conteudo
             WHERE cm.status = 'denunciado'
             ORDER BY cm.quant_denuncias DESC, cm.data_hora DESC LIMIT " . $limit
        )->fetchAll(); // Ordena pelos que têm mais denúncias primeiro e devolve a lista
    }
}