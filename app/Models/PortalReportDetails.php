<?php
namespace App\Models;

// Model auxiliar que pega o JSON das denúncias, busca os nomes dos usuários no banco e junta tudo
class PortalReportDetails
{
    // Essa função transforma o JSON de denúncias em array, busca no banco os nomes de quem denunciou e devolve a lista completa
    public static function enrich(?string $json): array
    {
        $reports = json_decode((string) $json, true); // Converte o texto JSON vindo do banco em um array PHP
        if (!is_array($reports) || $reports === []) {
            return []; // Se não tiver nenhuma denúncia válida, devolve uma lista vazia
        }

        // Percorre as denúncias para juntar todos os IDs únicos de usuários que denunciaram
        $ids = [];
        foreach ($reports as $report) {
            $id = (int) ($report['id_usuario'] ?? 0);
            if ($id > 0) $ids[$id] = $id;
        }

        // Busca no banco de uma vez só (usando IN) o nome de todos esses usuários
        $names = [];
        if ($ids) {
            $placeholders = implode(',', array_fill(0, count($ids), '?')); // Cria os '?, ?, ?' conforme a quantidade de IDs
            $statement = Database::connect()->prepare(
                "SELECT id_usuario, nome FROM usuario WHERE id_usuario IN ($placeholders)"
            );
            $statement->execute(array_values($ids)); // Roda a busca no banco passando os IDs
            foreach ($statement->fetchAll() as $user) {
                $names[(int) $user['id_usuario']] = $user['nome']; // Guarda o nome indexado pelo ID do usuário
            }
        }

        // Adiciona o campo 'nome_usuario' em cada denúncia (se o usuário não existir mais, mostra 'Usuário #ID')
        foreach ($reports as &$report) {
            $id = (int) ($report['id_usuario'] ?? 0);
            $report['nome_usuario'] = $names[$id] ?? ('Usuário #' . $id);
        }
        unset($report); // Limpa a referência do loop por segurança
        return $reports; // Devolve as denúncias já enriquecidas com os nomes para o painel admin
    }
}