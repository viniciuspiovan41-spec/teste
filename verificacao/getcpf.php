<?php
// Define o tipo de resposta como JSON
header('Content-Type: application/json');

// Recebe os dados enviados via POST (JSON)
$input = json_decode(file_get_contents('php://input'), true);

// Valida o CPF
if (!isset($input['cpf']) || !preg_match('/^\d{11}$/', $input['cpf'])) {
    http_response_code(400);
    echo json_encode(['error' => 'CPF inválido ou ausente']);
    exit;
}

$cpf = $input['cpf'];
$token = '182803965eISMyXqapN330047016'; // ✅ Seu token
$ignore_db = '1'; // Faz a busca direto na fonte de dados, ignorando cache

// Monta a URL da API com XML como resposta
$url = "https://ws.hubdodesenvolvedor.com.br/v2/cadastropf/?cpf={$cpf}&token={$token}&ignore_db={$ignore_db}&xml";

// Inicializa o cURL
$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30,
]);

$response = curl_exec($curl);
$http_status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
$curl_error = curl_error($curl);
curl_close($curl);

// Verifica erro de conexão
if ($curl_error || !$response) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao conectar à API: ' . $curl_error]);
    exit;
}

// Tenta interpretar o XML
$xml = simplexml_load_string($response);
if (!$xml) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao interpretar XML retornado']);
    exit;
}

// Verifica se o retorno foi positivo (return = OK)
if ((string)$xml->return !== 'OK') {
    echo json_encode([
        'error' => (string)$xml->message ?: 'Consulta não retornou resultado',
        'status' => (string)$xml->return
    ]);
    exit;
}

// Monta os dados do usuário
$dados = [
    'cpf' => (string)$xml->cpf,
    'nome' => (string)$xml->nome,
    'nascimento' => (string)$xml->data_nascimento,
    'sexo' => (string)$xml->sexo,
    'nome_mae' => (string)$xml->mae
];

// Retorna JSON para o frontend
echo json_encode($dados);
