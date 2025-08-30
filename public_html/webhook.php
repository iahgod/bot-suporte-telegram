<?php
// Log do webhook
require_once __DIR__ . '/../vendor/autoload.php';
use src\Constant;
use src\Config;
file_put_contents('telegram-debug.json', date('Y-m-d H:i:s') . " - " . file_get_contents('php://input') . PHP_EOL, FILE_APPEND);
http_response_code(200);

$input = file_get_contents('php://input');
$update = json_decode($input, true);

// Conectar banco (PDO)

$pdo = new PDO("mysql:host=".Config::DB_HOST.";dbname=".Config::DB_DATABASE."", Config::DB_USER, Config::DB_PASS);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Checa se é uma mensagem de tópico
if (isset($update['message']) && isset($update['message']['message_thread_id'])) {
    $thread_id = $update['message']['message_thread_id'];
    $chat_id = $update['message']['chat']['id'];
    $texto = trim($update['message']['text'] ?? '');

    // Se for comando /encerrar
    if (strtolower($texto) === '/encerrar') {
        EncerrarThreadTelegram($chat_id, $thread_id, $pdo);
        exit;
    }

    //Pode criar mais comandos...

    // Define tipo: equipe ou usuário
    $tipo = 'equipe';

    // Salvar mensagem no banco
    $stmt = $pdo->prepare("INSERT INTO mensagens (thread_id, tipo, texto, data) VALUES (:thread_id, :tipo, :texto, NOW())");
    $stmt->execute([
        ':thread_id' => $thread_id,
        ':tipo' => $tipo,
        ':texto' => $texto
    ]);
}

/**
 * Função para encerrar thread
 */
function EncerrarThreadTelegram($chat_id, $thread_id, $pdo) {
    $token = Constant::TELEGRAM_TOKEN;

    // 1. Encerrar no Telegram
    $data = [
        "chat_id" => $chat_id,
        "message_thread_id" => $thread_id
    ];

    $ch = curl_init("https://api.telegram.org/bot$token/closeForumTopic");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
    curl_exec($ch);
    curl_close($ch);

    // 2. Atualizar status no banco
    $stmt = $pdo->prepare("UPDATE threads SET status = 'encerrado' WHERE thread_id = :thread_id");
    $stmt->execute([':thread_id' => $thread_id]);
    
    // 3. Inserir mensagem automática
    $stmt = $pdo->prepare("INSERT INTO mensagens (thread_id, tipo, texto, data) VALUES (:thread_id, 'sistema', :texto, NOW())");
    $stmt->execute([
        ':thread_id' => $thread_id,
        ':texto' => '⚠️ Este tópico foi encerrado.'
    ]);
}
?>
