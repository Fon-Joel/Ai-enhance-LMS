<?php
$apiKey = "Fcr0Yv8OIn4uCNzVw9figZdl8Qs4p9sm7sLt62DbusqicgYIcaKgJQQJ99BCACHYHv6XJ3w3AAAAACOG1Q9h";  // Replace with your actual key
$endpoint = "https://fjoel-m8pttcaj-eastus2.cognitiveservices.azure.com/openai/deployments/gpt-4o/chat/completions?api-version=2025-01-01-preview";

$data = [
    "model" => "gpt-4o",  // Specify model name
    "messages" => [
        [
            "role" => "user",
            "content" => "I am going to Paris, what should I see?"
        ]
    ],
    "temperature" => 0.7,
    "max_tokens" => 200
];

$ch = curl_init($endpoint);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer $apiKey",  // Correct header
    "Content-Type: application/json"
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

$response = curl_exec($ch);
curl_close($ch);

// Decode and display response
$responseData = json_decode($response, true);
if (isset($responseData["choices"][0]["message"]["content"])) {
    echo $responseData["choices"][0]["message"]["content"];
} else {
    echo "Error: " . $response;
}
?>
