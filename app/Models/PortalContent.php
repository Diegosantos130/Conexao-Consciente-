<?php
namespace App\Models;

// Model responsável por falar com as tabelas 'conteudo' e 'arquivo' no banco (buscar, criar, editar, curtir, denunciar, moderar e apagar)
class PortalContent
{
    // Consulta SQL padrão reaproveitada nas buscas, juntando conteúdo com os dados do autor (usuario) e o nome da categoria
    private const SELECT = "SELECT c.id_conteudo, c.id_usuario, c.id_categoria, c.titulo,
        c.descricao, c.texto, c.foto_capa, c.status, c.quant_curtida,
        c.data_publicacao, c.data_atualizacao, c.tipo_conteudo, c.quant_denuncias,
        c.motivo_denuncia, c.status_moderacao, c.usuarios_curtiram, c.denuncias_detalhes,
        u.nome AS autor_nome, u.foto_perfil AS autor_foto, u.tipo_user AS autor_tipo,
        u.especialista_verificado, cat.nome_categoria
        FROM conteudo c
        INNER JOIN usuario u ON u.id_usuario = c.id_usuario
        INNER JOIN categoria cat ON cat.id_categoria = c.id_categoria";

    // Essa função busca no banco as publicações mais recentes que já estão aprovadas e visíveis ao público
    public static function latest(int $limit = 6): array
    {
        $limit = max(1, min($limit, 24)); // Limita entre 1 e 24 resultados
        return Database::connect()->query(
            self::SELECT . " WHERE c.status = 'publicado' AND c.status_moderacao = 'normal'
             ORDER BY c.data_publicacao DESC, c.id_conteudo DESC LIMIT " . $limit
        )->fetchAll();
    }

    // Essa função busca publicações no banco filtrando por palavra-chave (título, descrição ou texto) e/ou categoria
    public static function search(string $term = '', int $categoryId = 0, int $limit = 50): array
    {
        $sql = self::SELECT . " WHERE c.status = 'publicado' AND c.status_moderacao = 'normal'";
        $params = [];

        // Se digitou algo na busca, filtra com LIKE em título, descrição e texto
        if ($term !== '') {
            $sql .= ' AND (c.titulo LIKE ? OR c.descricao LIKE ? OR c.texto LIKE ?)';
            $like = '%' . $term . '%';
            array_push($params, $like, $like, $like);
        }
        // Se escolheu uma categoria, adiciona o filtro por categoria
        if ($categoryId > 0) {
            $sql .= ' AND c.id_categoria = ?';
            $params[] = $categoryId;
        }
        $sql .= ' ORDER BY c.data_publicacao DESC, c.id_conteudo DESC LIMIT ' . max(1, min($limit, 100));
        $statement = Database::connect()->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    // Essa função busca uma publicação específica pelo ID e só devolve se for pública ou se quem está vendo for o autor ou admin
    public static function find(int $id, ?int $viewerId = null, bool $admin = false): ?array
    {
        $sql = self::SELECT . ' WHERE c.id_conteudo = ?';
        $statement = Database::connect()->prepare($sql);
        $statement->execute([$id]);
        $content = $statement->fetch();
        if (!$content) {
            return null;
        }
        $isPublic = $content['status'] === 'publicado' && $content['status_moderacao'] !== 'oculto';
        $isAuthor = $viewerId !== null && (int) $content['id_usuario'] === $viewerId;
        return ($isPublic || $isAuthor || $admin) ? $content : null; // Bloqueia rascunhos/ocultos para visitantes comuns
    }

    // Essa função busca no banco as publicações pendentes (rascunhos aguardando aprovação ou conteúdos denunciados/ocultos) para o painel admin
    public static function pending(int $limit = 20): array
    {
        $limit = max(1, min($limit, 100));
        return Database::connect()->query(
            self::SELECT . " WHERE c.status = 'rascunho' OR c.status_moderacao IN ('em_analise', 'oculto')
             ORDER BY c.quant_denuncias DESC, c.data_atualizacao DESC LIMIT " . $limit
        )->fetchAll();
    }

    // Essa função insere uma nova publicação na tabela 'conteudo' e devolve o ID gerado
    public static function create(array $data): int
    {
        $pdo = Database::connect();
        $statement = $pdo->prepare(
            'INSERT INTO conteudo
             (id_usuario, id_categoria, titulo, descricao, texto, foto_capa, status,
              quant_curtida, data_publicacao, data_atualizacao, tipo_conteudo,
              quant_denuncias, motivo_denuncia, status_moderacao)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, NOW(), ?, 0, NULL, \'normal\')'
        );
        // Só grava a data de publicação agora se já sair publicado; se for rascunho, fica null até o admin aprovar
        $publishedAt = $data['status'] === 'publicado' ? date('Y-m-d H:i:s') : null;
        $statement->execute([
            $data['id_usuario'], $data['id_categoria'], $data['titulo'], $data['descricao'],
            $data['texto'], $data['foto_capa'], $data['status'], $publishedAt, $data['tipo_conteudo'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    // Essa função atualiza os dados de uma publicação no banco (mantendo a foto antiga se nenhuma nova foi enviada)
    public static function update(int $id, array $data): void
    {
        $statement = Database::connect()->prepare(
            'UPDATE conteudo SET id_categoria = ?, titulo = ?, descricao = ?, texto = ?,
             foto_capa = COALESCE(?, foto_capa), data_atualizacao = NOW()
             WHERE id_conteudo = ?'
        );
        $statement->execute([
            $data['id_categoria'], $data['titulo'], $data['descricao'], $data['texto'],
            $data['foto_capa'], $id,
        ]);
    }

    // Essa função aprova uma publicação pendente no banco, mudando para 'publicado' e preenchendo a data de publicação
    public static function publish(int $id): void
    {
        $statement = Database::connect()->prepare(
            "UPDATE conteudo SET status = 'publicado', status_moderacao = 'normal',
             data_publicacao = COALESCE(data_publicacao, NOW()), data_atualizacao = NOW()
             WHERE id_conteudo = ?"
        );
        $statement->execute([$id]);
    }

    // Essa função registra uma denúncia na publicação, impede denúncia repetida do mesmo usuário e coloca em análise
    public static function report(int $id, int $userId, string $reason): bool
    {
        $pdo = Database::connect();
        $pdo->beginTransaction(); // Inicia transação para evitar conflito se dois usuários denunciarem ao mesmo tempo
        try {
            $select = $pdo->prepare("SELECT denuncias_detalhes FROM conteudo WHERE id_conteudo = ? AND status = 'publicado' AND status_moderacao <> 'oculto' FOR UPDATE");
            $select->execute([$id]);
            $raw = $select->fetchColumn();
            if ($raw === false) {
                $pdo->commit();
                return false;
            }
            $reports = json_decode((string) $raw, true); // Lê o JSON de denúncias anteriores
            if (!is_array($reports)) $reports = [];

            // Se o usuário já denunciou essa publicação antes, cancela e retorna false
            foreach ($reports as $report) {
                if ((int) ($report['id_usuario'] ?? 0) === $userId) {
                    $pdo->commit();
                    return false;
                }
            }

            // Adiciona a denúncia na lista, soma o contador e muda status_moderacao para 'em_analise' no banco
            $reports[] = ['id_usuario' => $userId, 'motivo' => $reason, 'data_hora' => date('Y-m-d H:i:s')];
            $update = $pdo->prepare("UPDATE conteudo SET quant_denuncias = ?, motivo_denuncia = ?,
                denuncias_detalhes = ?, status_moderacao = 'em_analise', data_atualizacao = NOW() WHERE id_conteudo = ?");
            $update->execute([count($reports), $reason, json_encode($reports, JSON_UNESCAPED_UNICODE), $id]);
            $pdo->commit();
            return true;
        } catch (\Throwable $exception) {
            $pdo->rollBack(); // Desfaz tudo se der erro
            throw $exception;
        }
    }

    // Essa função (usada pelo admin) muda o status de moderação da publicação no banco ('normal' ou 'oculto')
    public static function moderate(int $id, string $status): void
    {
        if (!in_array($status, ['normal', 'oculto'], true)) {
            throw new \InvalidArgumentException('Situação de moderação inválida.');
        }
        $statement = Database::connect()->prepare(
            'UPDATE conteudo SET status_moderacao = ?, data_atualizacao = NOW() WHERE id_conteudo = ?'
        );
        $statement->execute([$status, $id]);
    }

    // Essa função verifica no banco se um usuário específico já curtiu essa publicação (lendo o JSON usuarios_curtiram)
    public static function isLiked(int $id, int $userId): bool
    {
        $statement = Database::connect()->prepare('SELECT usuarios_curtiram FROM conteudo WHERE id_conteudo = ?');
        $statement->execute([$id]);
        $raw = $statement->fetchColumn();
        $users = json_decode((string) $raw, true);
        return is_array($users) && in_array($userId, array_map('intval', $users), true);
    }

    // Essa função registra a curtida do usuário no banco, soma +1 em quant_curtida e salva o ID dele no JSON
    public static function like(int $id, int $userId): bool
    {
        $pdo = Database::connect();
        $pdo->beginTransaction(); // Inicia transação para manter a contagem exata
        try {
            $select = $pdo->prepare("SELECT usuarios_curtiram FROM conteudo WHERE id_conteudo = ? AND status = 'publicado' AND status_moderacao = 'normal' FOR UPDATE");
            $select->execute([$id]);
            $raw = $select->fetchColumn();
            if ($raw === false) { $pdo->commit(); return false; }

            $users = json_decode((string) $raw, true);
            if (!is_array($users)) $users = [];
            $users = array_values(array_unique(array_map('intval', $users)));

            // Se o usuário já curtiu antes, não deixa curtir de novo
            if (in_array($userId, $users, true)) { $pdo->commit(); return false; }

            $users[] = $userId; // Adiciona o ID do usuário na lista de quem curtiu
            $update = $pdo->prepare('UPDATE conteudo SET quant_curtida = quant_curtida + 1, usuarios_curtiram = ? WHERE id_conteudo = ?');
            $update->execute([json_encode($users), $id]);
            $pdo->commit();
            return true;
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    // Essa função busca no banco todos os arquivos anexados a uma publicação específica
    public static function attachments(int $id): array
    {
        $statement = Database::connect()->prepare(
            'SELECT id_arquivo, id_conteudo, nome_arquivo, caminho, formato, tamanho, data_upload
             FROM arquivo WHERE id_conteudo = ? ORDER BY data_upload'
        );
        $statement->execute([$id]);
        return $statement->fetchAll();
    }

    // Essa função salva o registro de um arquivo anexo na tabela 'arquivo' do banco de dados
    public static function addAttachment(int $id, string $name, string $path, string $format, float $size): void
    {
        $statement = Database::connect()->prepare(
            'INSERT INTO arquivo (id_conteudo, nome_arquivo, caminho, formato, tamanho, data_upload)
             VALUES (?, ?, ?, ?, ?, NOW())'
        );
        $statement->execute([$id, $name, $path, $format, $size]);
    }

    // Essa função apaga do banco a publicação, seus comentários e anexos, e devolve os caminhos dos arquivos para deletar do servidor
    public static function delete(int $id): array
    {
        $pdo = Database::connect();
        $pdo->beginTransaction(); // Inicia transação: ou apaga tudo com sucesso, ou desfaz tudo se der erro
        try {
            // Pega os caminhos dos anexos e da foto de capa antes de apagar os registros do banco
            $files = $pdo->prepare('SELECT caminho FROM arquivo WHERE id_conteudo = ?');
            $files->execute([$id]);
            $paths = $files->fetchAll(\PDO::FETCH_COLUMN);

            $cover = $pdo->prepare('SELECT foto_capa FROM conteudo WHERE id_conteudo = ?');
            $cover->execute([$id]);
            $coverPath = $cover->fetchColumn();

            // Exclui primeiro as respostas (IDs mais recentes), evitando conflito
            // com a chave estrangeira autorrelacionada de comentario.
            $commentIds = $pdo->prepare('SELECT id_comentario FROM comentario WHERE id_conteudo = ? ORDER BY id_comentario DESC');
            $commentIds->execute([$id]);
            $removeOneComment = $pdo->prepare('DELETE FROM comentario WHERE id_comentario = ?');
            foreach ($commentIds->fetchAll(\PDO::FETCH_COLUMN) as $commentId) {
                $removeOneComment->execute([(int) $commentId]);
            }

            // Apaga os registros da tabela 'arquivo' e por fim o registro da tabela 'conteudo'
            $removeFiles = $pdo->prepare('DELETE FROM arquivo WHERE id_conteudo = ?');
            $removeFiles->execute([$id]);
            $removeContent = $pdo->prepare('DELETE FROM conteudo WHERE id_conteudo = ?');
            $removeContent->execute([$id]);

            $pdo->commit(); // Confirma todas as exclusões no banco
            return array_merge($paths, $coverPath ? [$coverPath] : []); // Devolve lista de arquivos físicos para o Controller apagar
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }
}