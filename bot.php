<?php
$BOT_TOKEN = getenv('BOT_TOKEN');
$GROQ_API_KEY = getenv('GROQ_API_KEY');

if (!$BOT_TOKEN || !$GROQ_API_KEY) {
    die("Faltan variables de entorno");
}

$contenido = file_get_contents('php://input');
$update = json_decode($contenido, true);

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['health'])) {
    echo "Bot PanIA funcionando";
    exit;
}

if (isset($update['message'])) {
    $mensaje = $update['message'];
    $chat_id = $mensaje['chat']['id'];
    $texto = trim($mensaje['text'] ?? '');
    $nombre = $mensaje['from']['first_name'] ?? 'Usuario';
    $respuesta = '';

    if ($texto == '/start') {
        $respuesta = "🍞 *¡Hola $nombre!* Soy PanIA. Escribe /help para ayuda.";
    } elseif ($texto == '/help') {
        $respuesta = "📖 *Comandos:*\n/start - Inicio\n/help - Ayuda\n/chiste - Un chiste\n/info - Info";
    } elseif ($texto == '/chiste') {
        $respuesta = "- ¿Qué le dice un semáforo a otro?\n- No me mires que me estoy cambiando.";
    } elseif ($texto == '/info') {
        $respuesta = "🤖 *PanIA*\nModelo: Groq Llama 3.3\nSiempre disponible!";
    } elseif (!empty($texto)) {
        $respuesta = obtenerRespuestaIA($texto, $nombre, $GROQ_API_KEY);
    } else {
        $respuesta = "Comando no reconocido. Usá /help";
    }

    if ($respuesta) {
        sendMessage($chat_id, $respuesta, $BOT_TOKEN);
    }
}

function obtenerRespuestaIA($mensaje, $nombre, $api_key) {
    $url = 'https://api.groq.com/openai/v1/chat/completions';
    $data = [
        'model' => 'llama-3.3-70b-versatile',
        'messages' => [
            ['role' => 'system', 'content' => "Eres PanIA, asistente amigable. Hablas español. El usuario se llama $nombre."],
            ['role' => 'user', 'content' => $mensaje]
        ],
        'temperature' => 0.7,
        'max_tokens' => 500
    ];
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $respuesta = curl_exec($ch);
    curl_close($ch);
    $json = json_decode($respuesta, true);
    return $json['choices'][0]['message']['content'] ?? "Lo siento, no pude procesar tu mensaje.";
}

function sendMessage($chat_id, $texto, $token) {
    $url = "https://api.telegram.org/bot$token/sendMessage";
    $data = ['chat_id' => $chat_id, 'text' => $texto, 'parse_mode' => 'Markdown'];
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_exec($ch);
    curl_close($ch);
}
?>