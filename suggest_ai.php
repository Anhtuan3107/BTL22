<?php
require_once "config.php";

header("Content-Type: application/json");

$conn = getConnection();
$query = isset($_GET['q']) ? trim($_GET['q']) : "";

if ($query === "") {
    echo json_encode([]);
    exit;
}

// Lấy danh sách tên sách từ DB
$sql = "SELECT ma_sach, ten_sach, gia, link_sach FROM sach";
$result = $conn->query($sql);

$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

// Gọi OpenAI API để lọc/gợi ý sản phẩm
$prompt = "
Danh sách sản phẩm dạng JSON:
" . json_encode($products) . "

Người dùng đang gõ từ khóa: '$query'.
Hãy trả về 10 sản phẩm phù hợp nhất, JSON dạng:
[{\"ma_sach\":..., \"ten_sach\":..., \"gia\":..., \"link_sach\":...}]
Chỉ trả JSON, không giải thích.
";

$api_key = "YOUR_OPENAI_API_KEY";

$ch = curl_init("https://api.openai.com/v1/chat/completions");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "Authorization: Bearer $api_key"
    ],
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode([
        "model" => "gpt-4o-mini",
        "messages" => [
            ["role" => "user", "content" => $prompt]
        ],
        "max_tokens" => 300
    ])
]);

$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);
$json = $data["choices"][0]["message"]["content"] ?? "[]";

echo $json;
