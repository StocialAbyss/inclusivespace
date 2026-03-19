<?php
declare(strict_types=1);

require_once "../../inc/database.php";

header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "reply" => "This chatbot endpoint only accepts POST requests.",
        "suggested_rooms" => []
    ]);
    exit();
}

$rawBody = file_get_contents("php://input");
$payload = json_decode($rawBody ?: "{}", true);

if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode([
        "reply" => "I could not read that chat request.",
        "suggested_rooms" => []
    ]);
    exit();
}

$message = trim((string) ($payload["message"] ?? ""));
if ($message === "") {
    http_response_code(400);
    echo json_encode([
        "reply" => "Please enter a message before sending.",
        "suggested_rooms" => []
    ]);
    exit();
}

$history = $payload["history"] ?? [];
$history = is_array($history) ? array_slice($history, -6) : [];
$criteria = extractChatRoomCriteria($message);
$faqEntries = getChatFaqEntries();
$suggestedRooms = findSuggestedRoomsForMessage($message, $criteria);
$responseText = generateAssistantReply($message, $history, $faqEntries, $criteria, $suggestedRooms);

echo json_encode([
    "reply" => $responseText,
    "suggested_rooms" => $suggestedRooms
]);

function extractChatRoomCriteria(string $message): array
{
    $normalized = strtolower($message);
    $capacity = 0;

    if (preg_match("/(?:for|up to|capacity(?: of)?|room for)\s+(\d{1,3})\b/i", $message, $match)) {
        $capacity = (int) $match[1];
    } elseif (preg_match("/\b(\d{1,3})\s*(?:people|pax|persons|guests|users|attendees)\b/i", $message, $match)) {
        $capacity = (int) $match[1];
    }

    $equipmentTags = getEquipmentTags();
    $matchedEquipment = [];
    foreach ($equipmentTags as $tag) {
        if (str_contains($normalized, strtolower($tag))) {
            $matchedEquipment[] = $tag;
        }
    }

    $keywordMap = [
        "wheelchair" => "wheelchair",
        "accessible" => "wheelchair",
        "mobility" => "wheelchair",
        "quiet" => "sensory",
        "sensory" => "sensory",
        "braille" => "braille",
        "hearing" => "hearing",
        "projector" => "projector",
        "whiteboard" => "whiteboard",
        "video" => "video"
    ];

    foreach ($keywordMap as $keyword => $needle) {
        if (!str_contains($normalized, $keyword)) {
            continue;
        }

        foreach ($equipmentTags as $tag) {
            if (str_contains(strtolower($tag), $needle)) {
                $matchedEquipment[] = $tag;
            }
        }
    }

    $visibility = "available";
    if (preg_match("/\bmaintenance|offline|all rooms|including maintenance\b/i", $message)) {
        $visibility = "all";
    }

    return [
        "capacity" => $capacity,
        "equipment" => array_values(array_unique($matchedEquipment)),
        "visibility" => $visibility
    ];
}

function findSuggestedRoomsForMessage(string $message, array $criteria): array
{
    $normalized = strtolower($message);
    $isRoomSearch = preg_match("/\b(room|book|booking|available|availability|capacity|projector|wheelchair|quiet|sensory|equipment)\b/", $normalized) === 1;

    if (!$isRoomSearch) {
        return [];
    }

    $rooms = findRoomsForChat($criteria, 3);
    if (count($rooms) > 0) {
        return $rooms;
    }

    if (($criteria["capacity"] ?? 0) > 0 || count($criteria["equipment"] ?? []) > 0) {
        return [];
    }

    return findRoomsForChat(["capacity" => 0, "equipment" => [], "visibility" => "available"], 3);
}

function generateAssistantReply(string $message, array $history, array $faqEntries, array $criteria, array $suggestedRooms): string
{
    $apiKey = trim((string) getenv("OPENAI_API_KEY"));
    if ($apiKey === "") {
        return "The chatbot is almost ready, but the OpenAI API key is not configured on the server yet. Add OPENAI_API_KEY to enable real AI replies.";
    }

    if (!function_exists("curl_init")) {
        return "The chatbot needs PHP cURL enabled before it can contact the AI service.";
    }

    $model = trim((string) getenv("OPENAI_CHAT_MODEL"));
    if ($model === "") {
        $model = "gpt-5-mini";
    }

    $apiUrl = "https://api.openai.com/v1/responses";
    $messages = [];
    foreach ($history as $turn) {
        if (!is_array($turn)) {
            continue;
        }

        $role = ($turn["role"] ?? "") === "assistant" ? "assistant" : "user";
        $content = trim((string) ($turn["content"] ?? ""));
        if ($content === "") {
            continue;
        }

        $messages[] = [
            "role" => $role,
            "content" => $content
        ];
    }

    $groundingPayload = [
        "faq" => $faqEntries,
        "matched_criteria" => $criteria,
        "suggested_rooms" => $suggestedRooms
    ];

    $input = [
        [
            "role" => "system",
            "content" => [
                [
                    "type" => "input_text",
                    "text" => "You are the InclusiveSpace assistant for a school room-booking project. Answer booking and room questions using the provided FAQ and room data only. Do not invent rooms, policies, prices, features, or booking actions. Keep replies concise, helpful, and student-friendly. If room suggestions are provided, mention the best-fit rooms and tell the user they can open the booking link. If nothing matches, say that clearly and suggest changing capacity or equipment filters."
                ]
            ]
        ]
    ];

    foreach ($messages as $turn) {
        $input[] = [
            "role" => $turn["role"],
            "content" => [
                [
                    "type" => "input_text",
                    "text" => $turn["content"]
                ]
            ]
        ];
    }

    $input[] = [
        "role" => "user",
        "content" => [
            [
                "type" => "input_text",
                "text" => "User message: " . $message
            ],
            [
                "type" => "input_text",
                "text" => "Grounding data: " . json_encode($groundingPayload, JSON_UNESCAPED_SLASHES)
            ]
        ]
    ];

    $requestBody = [
        "model" => $model,
        "input" => $input,
        "max_output_tokens" => 220
    ];

    $curl = curl_init($apiUrl);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . $apiKey,
            "Content-Type: application/json"
        ],
        CURLOPT_POSTFIELDS => json_encode($requestBody),
        CURLOPT_TIMEOUT => 25
    ]);

    $rawResponse = curl_exec($curl);
    $statusCode = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);

    if ($rawResponse === false || $curlError !== "") {
        return "I could not reach the AI service just now. Please try again in a moment.";
    }

    $responseData = json_decode($rawResponse, true);
    if (!is_array($responseData) || $statusCode >= 400) {
        return "The AI service returned an unexpected response. Please try again later.";
    }

    $outputText = trim((string) ($responseData["output_text"] ?? ""));
    if ($outputText !== "") {
        return $outputText;
    }

    if (isset($responseData["output"]) && is_array($responseData["output"])) {
        foreach ($responseData["output"] as $item) {
            if (!is_array($item) || !isset($item["content"]) || !is_array($item["content"])) {
                continue;
            }

            foreach ($item["content"] as $contentItem) {
                if (($contentItem["type"] ?? "") === "output_text" && isset($contentItem["text"])) {
                    $outputText = trim((string) $contentItem["text"]);
                    if ($outputText !== "") {
                        return $outputText;
                    }
                }
            }
        }
    }

    return "I could not generate a reply right now, but you can still browse rooms from the Room Booking page.";
}
