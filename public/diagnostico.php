<?php
declare(strict_types=1);

/*
 * Diagnóstico local do Conexão Consciente.
 * Exibe apenas informações técnicas necessárias para configurar o portal.
 * O acesso é bloqueado fora de localhost.
 */
$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$host = preg_replace('/:\\d+$/', '', $host);
$remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$localHosts = ['localhost', '127.0.0.1', '::1'];
$localIps = ['127.0.0.1', '::1'];

if (!in_array($host, $localHosts, true) && !in_array($remote, $localIps, true)) {
    http_response_code(403);
    exit('Diagnóstico disponível somente no computador local.');
}

$configPath = __DIR__ . '/../config/database.php';
$checks = [];
$connection = null;
$databaseName = '';
$databaseUser = '';
$connectionError = '';

$checks[] = ['PHP', PHP_VERSION, version_compare(PHP_VERSION, '8.0.0', '>=')];
$checks[] = ['Extensão PDO', extension_loaded('PDO') ? 'Ativa' : 'Não encontrada', extension_loaded('PDO')];
$checks[] = ['Driver pdo_mysql', extension_loaded('pdo_mysql') ? 'Ativo' : 'Não encontrado', extension_loaded('pdo_mysql')];
$checks[] = ['Extensão fileinfo', extension_loaded('fileinfo') ? 'Ativa' : 'Não encontrada', extension_loaded('fileinfo')];
$checks[] = ['Arquivo config/database.php', is_file($configPath) ? 'Encontrado' : 'Não encontrado', is_file($configPath)];

if (is_file($configPath)) {
    try {
        $config = require $configPath;
        $databaseName = (string) ($config['name'] ?? '');
        $databaseUser = (string) ($config['user'] ?? '');

        if (!extension_loaded('pdo_mysql')) {
            $connectionError = 'O PHP não carregou o driver pdo_mysql. Ative a extensão no php.ini e reinicie o Apache.';
        } else {
            $dsn = 'mysql:host=' . ($config['host'] ?? 'localhost')
                . ';dbname=' . $databaseName
                . ';charset=' . ($config['charset'] ?? 'utf8mb4');
            $connection = new PDO($dsn, $databaseUser, (string) ($config['pass'] ?? ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 5,
            ]);
            $connection->query('SELECT 1');
        }
    } catch (Throwable $exception) {
        $connectionError = get_class($exception) . ': ' . $exception->getMessage();
    }
}

$checks[] = ['Conexão MySQL', $connection instanceof PDO ? 'Conectado' : ($connectionError ?: 'Não testada'), $connection instanceof PDO];
$tables = [
    'usuario' => ['id_usuario', 'nome', 'email', 'senha', 'tipo_user', 'perfil_atuacao', 'foto_perfil', 'biografia', 'cargo', 'ativo', 'data_cadastro'],
    'categoria' => ['id_categoria', 'nome_categoria', 'descricao'],
    'conteudo' => ['id_conteudo', 'id_usuario', 'id_categoria', 'titulo', 'descricao', 'texto', 'foto_capa', 'status', 'quant_curtida', 'data_publicacao', 'data_atualizacao'],
    'arquivo' => ['id_arquivo', 'id_conteudo', 'nome_arquivo', 'caminho', 'formato', 'tamanho', 'data_upload'],
    'comentario' => ['id_comentario', 'id_conteudo', 'id_usuario', 'id_comentario_pai', 'texto', 'fixado', 'status', 'quant_denuncias', 'motivo_denuncia', 'data_hora'],
];
$migrationColumns = [
    'usuario' => ['especialista_verificado'],
    'conteudo' => ['tipo_conteudo', 'quant_denuncias', 'motivo_denuncia', 'status_moderacao', 'usuarios_curtiram', 'denuncias_detalhes'],
    'comentario' => ['denuncias_detalhes'],
];
$schemaResults = [];

if ($connection instanceof PDO) {
    $schemaResults['Banco selecionado'] = (string) $connection->query('SELECT DATABASE()')->fetchColumn();
    $schemaResults['Servidor MySQL/MariaDB'] = (string) $connection->query('SELECT VERSION()')->fetchColumn();

    foreach ($tables as $table => $expectedColumns) {
        $stmt = $connection->prepare(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $stmt->execute([$table]);
        $actualColumns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $missingBase = array_values(array_diff($expectedColumns, $actualColumns));
        $missingMigration = array_values(array_diff($migrationColumns[$table] ?? [], $actualColumns));
        $schemaResults[$table] = [
            'existe' => count($actualColumns) > 0,
            'faltam_colunas_originais' => $missingBase,
            'faltam_colunas_da_migracao' => $missingMigration,
        ];
    }
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Diagnóstico — Conexão Consciente</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f6f2fa;color:#30233f;margin:0;padding:28px}
        main{max-width:900px;margin:auto;background:#fff;border-radius:16px;padding:28px;box-shadow:0 8px 30px #30233f12}
        h1{color:#6741a4;margin-top:0} table{border-collapse:collapse;width:100%;margin:16px 0 26px}
        th,td{padding:11px;border-bottom:1px solid #e8dcf6;text-align:left;vertical-align:top}
        th{background:#f0e9f7} .ok{color:#16734b;font-weight:bold}.bad{color:#b42318;font-weight:bold}
        code{background:#f0e9f7;padding:2px 5px;border-radius:4px;overflow-wrap:anywhere}
        .notice{padding:14px;background:#fff5dd;border-radius:10px;margin:18px 0}
        ul{padding-left:22px} li{margin:8px 0}
    </style>
</head>
<body><main>
    <h1>Diagnóstico do Conexão Consciente</h1>
    <p>Esta página verifica o PHP, a conexão com o MySQL e as colunas exigidas pelo portal. Ela não altera o banco de dados.</p>

    <h2>Ambiente PHP</h2>
    <table><thead><tr><th>Verificação</th><th>Resultado</th><th>Situação</th></tr></thead><tbody>
    <?php foreach ($checks as [$label, $result, $ok]): ?>
        <tr><td><?= h((string) $label) ?></td><td><?= h((string) $result) ?></td><td class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? 'OK' : 'Verificar' ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>

    <h2>Configuração utilizada</h2>
    <p>Banco: <code><?= h($databaseName ?: '(não identificado)') ?></code> · Usuário: <code><?= h($databaseUser ?: '(não identificado)') ?></code></p>
    <?php if ($connectionError !== ''): ?>
        <div class="notice"><strong>Falha na conexão:</strong><br><?= h($connectionError) ?></div>
    <?php endif; ?>

    <?php if ($connection instanceof PDO): ?>
        <h2>Banco de dados</h2>
        <p>Banco selecionado: <code><?= h($schemaResults['Banco selecionado']) ?></code><br>
           Servidor: <code><?= h($schemaResults['Servidor MySQL/MariaDB']) ?></code></p>
        <table><thead><tr><th>Tabela</th><th>Colunas originais ausentes</th><th>Colunas da migração ausentes</th><th>Situação</th></tr></thead><tbody>
        <?php foreach ($tables as $table => $_): $result = $schemaResults[$table]; ?>
            <tr>
                <td><code><?= h($table) ?></code></td>
                <td><?= $result['faltam_colunas_originais'] ? h(implode(', ', $result['faltam_colunas_originais'])) : 'Nenhuma' ?></td>
                <td><?= $result['faltam_colunas_da_migracao'] ? h(implode(', ', $result['faltam_colunas_da_migracao'])) : 'Nenhuma' ?></td>
                <td class="<?= ($result['existe'] && !$result['faltam_colunas_originais'] && !$result['faltam_colunas_da_migracao']) ? 'ok' : 'bad' ?>">
                    <?= !$result['existe'] ? 'Tabela ausente' : ((!$result['faltam_colunas_originais'] && !$result['faltam_colunas_da_migracao']) ? 'OK' : 'Incompleta') ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody></table>
    <?php endif; ?>

    <h2>Próximo passo</h2>
    <ul>
        <li>Se a conexão falhar, confira host, nome do banco, usuário e senha em <code>config/database.php</code>.</li>
        <li>Se <code>pdo_mysql</code> não estiver ativo, habilite <code>extension=pdo_mysql</code> no <code>php.ini</code> usado pelo Apache e reinicie o Apache.</li>
        <li>Se faltarem colunas da migração, faça backup e execute <code>database/atualizacao_portal.sql</code> no banco indicado acima pelo phpMyAdmin.</li>
        <li>Se faltarem tabelas ou colunas originais, o banco selecionado não corresponde ao modelo do projeto; não importe arquivos <code>.ibd</code> diretamente pela aba SQL.</li>
    </ul>
    <p><a href="portal.php">Voltar ao portal</a></p>
</main></body></html>
