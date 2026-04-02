<?php
declare(strict_types=1);

require_once "../../inc/database.php";
require_once "../../inc/auth.php";

header("Content-Type: application/json");

const CHAT_BOOKING_SLOTS = [
    "09:00 - 10:00",
    "10:00 - 11:00",
    "11:00 - 12:00",
    "14:00 - 15:00",
    "15:00 - 16:00",
    "16:00 - 17:00"
];

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "reply" => "This chatbot endpoint only accepts POST requests.",
        "suggested_rooms" => [],
        "booking_items" => []
    ]);
    exit();
}

$rawBody = file_get_contents("php://input");
$payload = json_decode($rawBody ?: "{}", true);

if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode([
        "reply" => "I could not read that chat request.",
        "suggested_rooms" => [],
        "booking_items" => []
    ]);
    exit();
}

$message = trim((string) ($payload["message"] ?? ""));
if ($message === "") {
    http_response_code(400);
    echo json_encode([
        "reply" => "Please enter a message before sending.",
        "suggested_rooms" => [],
        "booking_items" => []
    ]);
    exit();
}

$history = $payload["history"] ?? [];
$history = is_array($history) ? array_slice($history, -6) : [];
$criteria = extractChatRoomCriteria($message);
$faqEntries = getChatFaqEntries();
$searchContext = buildRoomSearchContext($message, $criteria);

if ($searchContext["is_room_search"]) {
    $responseText = buildRoomSearchReply($searchContext);
    echo json_encode([
        "reply" => $responseText,
        "suggested_rooms" => $searchContext["rooms"],
        "booking_items" => []
    ]);
    exit();
}

$bookingContext = buildUserBookingsContext($message);
if ($bookingContext["is_booking_request"]) {
    echo json_encode([
        "reply" => $bookingContext["reply"],
        "suggested_rooms" => [],
        "booking_items" => $bookingContext["items"]
    ]);
    exit();
}

$responseText = generateAssistantReply($message, $history, $faqEntries, $criteria);
echo json_encode([
    "reply" => $responseText,
    "suggested_rooms" => [],
    "booking_items" => []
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
        "quiet" => "quiet",
        "sensory" => "sensory",
        "braille" => "braille",
        "hearing" => "hearing",
        "projector" => "projector",
        "whiteboard" => "whiteboard",
        "video" => "video",
        "guide dog" => "guide dog"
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

    $dateInfo = extractRequestedDate($message);
    $slotInfo = extractRequestedSlot($message);

    return [
        "capacity" => $capacity,
        "equipment" => array_values(array_unique($matchedEquipment)),
        "visibility" => $visibility,
        "requested_date" => $dateInfo["date"],
        "requested_date_label" => $dateInfo["label"],
        "requested_slot" => $slotInfo["slot"],
        "requested_slot_label" => $slotInfo["label"],
        "slot_supported" => $slotInfo["supported"],
        "requested_time_raw" => $slotInfo["requested_time_raw"]
    ];
}

function buildRoomSearchContext(string $message, array $criteria): array
{
    $normalized = strtolower($message);
    $specificRoom = findRoomMentionedInMessage($message);
    $isSpecificAvailabilityRequest = is_array($specificRoom)
        && (string) ($criteria["requested_date"] ?? "") !== ""
        && (string) ($criteria["requested_slot"] ?? "") !== ""
        && preg_match("/\b(available|availability|free|vacant|booked|taken|occupied|can i book|book)\b/i", $message) === 1;

    if ($isSpecificAvailabilityRequest) {
        $slotSupported = (bool) ($criteria["slot_supported"] ?? false);
        $requestedDate = (string) ($criteria["requested_date"] ?? "");
        $requestedSlot = (string) ($criteria["requested_slot"] ?? "");

        if (!$slotSupported) {
            return [
                "is_room_search" => true,
                "verified_slot" => false,
                "criteria" => $criteria,
                "rooms" => [],
                "specific_room_requested" => true,
                "specific_room_name" => (string) ($specificRoom["name"] ?? "Selected room"),
                "specific_room_available" => false
            ];
        }

        $bookedSlots = getBookedSlotsForRoomDate((int) ($specificRoom["id"] ?? 0), $requestedDate);
        $isAvailable = !in_array($requestedSlot, $bookedSlots, true);
        $rooms = [];
        if ($isAvailable) {
            $specificRoom["availability_note"] = "Available for " . ($criteria["requested_date_label"] ?? $requestedDate) . " at " . ($criteria["requested_slot_label"] ?? formatSlotLabel($requestedSlot)) . ".";
            $rooms[] = $specificRoom;
        }

        return [
            "is_room_search" => true,
            "verified_slot" => true,
            "criteria" => $criteria,
            "rooms" => $rooms,
            "specific_room_requested" => true,
            "specific_room_name" => (string) ($specificRoom["name"] ?? "Selected room"),
            "specific_room_available" => $isAvailable
        ];
    }

    $isFaqRequest = isFaqStylePrompt($normalized);
    $hasSearchIntent = preg_match("/\b(room|book|booking|available|availability|capacity|projector|wheelchair|quiet|sensory|equipment|slot|time)\b/", $normalized) === 1;
    $hasStructuredCriteria = (int) ($criteria["capacity"] ?? 0) > 0
        || count($criteria["equipment"] ?? []) > 0
        || (string) ($criteria["requested_date"] ?? "") !== ""
        || (string) ($criteria["requested_slot"] ?? "") !== ""
        || (string) ($criteria["requested_time_raw"] ?? "") !== "";

    $isRoomSearch = !$isFaqRequest && ($hasSearchIntent || $hasStructuredCriteria);
    $rooms = [];
    $verifiedSlot = false;

    if ($isRoomSearch) {
        if (($criteria["requested_time_raw"] ?? "") !== "" && !($criteria["slot_supported"] ?? false)) {
            return [
                "is_room_search" => true,
                "verified_slot" => false,
                "criteria" => $criteria,
                "rooms" => [],
                "specific_room_requested" => false,
                "specific_room_name" => "",
                "specific_room_available" => false
            ];
        }

        $rooms = findRoomsForChat($criteria, 6);

        if (($criteria["requested_date"] ?? "") !== "" && ($criteria["requested_slot"] ?? "") !== "" && ($criteria["slot_supported"] ?? false)) {
            $verifiedSlot = true;
            $rooms = filterRoomsBySlotAvailability($rooms, (string) $criteria["requested_date"], (string) $criteria["requested_slot"]);
        }

        if (count($rooms) === 0 && !$hasStructuredCriteria) {
            $rooms = findRoomsForChat(["capacity" => 0, "equipment" => [], "visibility" => "available"], 3);
        }

        $rooms = array_slice($rooms, 0, 3);
        $rooms = array_map(static function ($room) use ($criteria, $verifiedSlot) {
            $room["availability_note"] = buildRoomAvailabilityNote($room, $criteria, $verifiedSlot);
            return $room;
        }, $rooms);
    }

    return [
        "is_room_search" => $isRoomSearch,
        "verified_slot" => $verifiedSlot,
        "criteria" => $criteria,
        "rooms" => $rooms,
        "specific_room_requested" => false,
        "specific_room_name" => "",
        "specific_room_available" => false
    ];
}

function buildRoomSearchReply(array $searchContext): string
{
    $criteria = $searchContext["criteria"];
    $rooms = $searchContext["rooms"];
    $dateLabel = (string) ($criteria["requested_date_label"] ?? "");
    $slotLabel = (string) ($criteria["requested_slot_label"] ?? "");
    $requestedTimeRaw = (string) ($criteria["requested_time_raw"] ?? "");
    $slotSupported = (bool) ($criteria["slot_supported"] ?? false);
    $verifiedSlot = (bool) ($searchContext["verified_slot"] ?? false);
    $specificRoomRequested = (bool) ($searchContext["specific_room_requested"] ?? false);
    $specificRoomName = (string) ($searchContext["specific_room_name"] ?? "Selected room");
    $specificRoomAvailable = (bool) ($searchContext["specific_room_available"] ?? false);

    if ($requestedTimeRaw !== "" && !$slotSupported) {
        return "I could not verify " . $requestedTimeRaw . " because InclusiveSpace currently supports these booking slots: " . implode(", ", CHAT_BOOKING_SLOTS) . ". Try one of those slots instead, then I can suggest matching rooms.";
    }

    if ($specificRoomRequested) {
        if ($specificRoomAvailable) {
            return "Yes, " . $specificRoomName . " is available for " . $dateLabel . " at " . $slotLabel . ". I have listed the room below so you can continue with booking.";
        }

        return "No, " . $specificRoomName . " is not available for " . $dateLabel . " at " . $slotLabel . ". Please choose a different slot or room.";
    }

    $requestBits = [];
    if ((int) ($criteria["capacity"] ?? 0) > 0) {
        $requestBits[] = "for " . (int) $criteria["capacity"] . " people";
    }
    if (count($criteria["equipment"] ?? []) > 0) {
        $requestBits[] = "with " . implode(", ", $criteria["equipment"]);
    }

    $summary = count($requestBits) > 0
        ? "I found rooms " . implode(" ", $requestBits) . "."
        : "I found rooms that match your request.";

    if ($dateLabel !== "" && $slotLabel !== "" && $verifiedSlot) {
        $summary = "I found rooms available for " . $dateLabel . " at " . $slotLabel . ".";
    } elseif ($dateLabel !== "" && $slotLabel === "" && $requestedTimeRaw === "") {
        $summary = "I found rooms that match your needs for " . $dateLabel . ".";
    }

    if (count($rooms) === 0) {
        if ($dateLabel !== "" && $slotLabel !== "" && $verifiedSlot) {
            return "I could not find any rooms available for " . $dateLabel . " at " . $slotLabel . ". Try a different slot or reduce the equipment filters.";
        }

        return "I could not find a matching room right now. Try lowering the capacity, changing the equipment filters, or browsing the Room Booking page.";
    }

    if (!$verifiedSlot) {
        return $summary . "\n\nI have listed the matching rooms below. Click a booking link below to confirm the date and time slot before checkout.";
    }

    return $summary . "\n\nI have listed the matching rooms below. Click a booking link below to continue with the verified slot.";
}

function buildUserBookingsContext(string $message): array
{
    $normalized = strtolower($message);
    $isBookingIntent = preg_match("/\b(my bookings|my booking|show my bookings|show my booking|upcoming bookings|past bookings|current bookings|do i have any bookings|what are my bookings)\b/", $normalized) === 1;

    if (!$isBookingIntent) {
        return [
            "is_booking_request" => false,
            "reply" => "",
            "items" => []
        ];
    }

    if (!isLoggedIn()) {
        return [
            "is_booking_request" => true,
            "reply" => "Please log in first so I can show your bookings.",
            "items" => []
        ];
    }

    $userId = (int) ($_SESSION["user_id"] ?? 0);
    $showPast = preg_match("/\b(past|previous|history)\b/", $normalized) === 1;
    $bookings = getUserBookings($userId, $showPast, "asc");
    $bookings = array_slice($bookings, 0, 5);

    if (count($bookings) === 0) {
        return [
            "is_booking_request" => true,
            "reply" => $showPast
                ? "You do not have any past bookings to show right now."
                : "You do not have any upcoming bookings right now.",
            "items" => []
        ];
    }

    $items = array_map(static function ($booking) {
        $startTime = strtotime((string) $booking["start_time"]);
        $endTime = strtotime((string) $booking["end_time"]);

        return [
            "id" => (int) ($booking["id"] ?? 0),
            "title" => (string) ($booking["room_name"] ?? "Booking"),
            "subtitle" => date("j M Y", $startTime) . " | " . date("g:i A", $startTime) . " - " . date("g:i A", $endTime),
            "status" => ucfirst((string) ($booking["status"] ?? "pending")),
            "link_url" => "booking_details.php?id=" . (int) ($booking["id"] ?? 0)
        ];
    }, $bookings);

    return [
        "is_booking_request" => true,
        "reply" => $showPast
            ? "I found your recent past bookings below. Click a booking to view the full details."
            : "I found your upcoming bookings below. Click a booking to view the full details.",
        "items" => $items
    ];
}

function generateAssistantReply(string $message, array $history, array $faqEntries, array $criteria): string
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
        "matched_criteria" => $criteria
    ];

    $input = [
        [
            "role" => "system",
            "content" => [
                [
                    "type" => "input_text",
                    "text" => "You are the InclusiveSpace assistant for a school room-booking project. Answer booking and room questions using the provided FAQ and criteria only. Do not invent rooms, policies, prices, features, or booking actions. Keep replies concise, helpful, and student-friendly."
                ]
            ]
        ]
    ];

    foreach ($messages as $turn) {
        $contentType = $turn["role"] === "assistant" ? "output_text" : "input_text";
        $input[] = [
            "role" => $turn["role"],
            "content" => [
                [
                    "type" => $contentType,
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
        "reasoning" => [
            "effort" => "low"
        ],
        "text" => [
            "verbosity" => "low"
        ],
        "max_output_tokens" => 600
    ];

    $curl = curl_init("https://api.openai.com/v1/responses");
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . $apiKey,
            "Accept: application/json",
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
        error_log("OpenAI chat cURL error: " . $curlError);
        return "I could not reach the AI service just now. Please try again in a moment.";
    }

    $responseData = json_decode($rawResponse, true);
    if (!is_array($responseData)) {
        error_log("OpenAI chat invalid JSON: " . $rawResponse);
        return "The AI service returned an unreadable response. Please try again later.";
    }

    if ($statusCode >= 400) {
        error_log("OpenAI chat error. HTTP " . $statusCode . ". Body: " . $rawResponse);
        return "The AI service returned an unexpected response. Please try again later.";
    }

    if (($responseData["status"] ?? "") === "incomplete") {
        error_log("OpenAI chat incomplete response: " . $rawResponse);
        return "The AI response was incomplete. Please try a shorter question.";
    }

    $outputText = extractResponseText($responseData);
    if ($outputText !== "") {
        return $outputText;
    }

    error_log("OpenAI chat response had no extractable text. Body: " . $rawResponse);
    return "I could not generate a reply right now, but you can still browse rooms from the Room Booking page.";
}

function extractRequestedDate(string $message): array
{
    $normalized = strtolower($message);
    $now = new DateTimeImmutable("today");

    if (str_contains($normalized, "today")) {
        return [
            "date" => $now->format("Y-m-d"),
            "label" => "today"
        ];
    }

    if (str_contains($normalized, "tomorrow")) {
        $tomorrow = $now->modify("+1 day");
        return [
            "date" => $tomorrow->format("Y-m-d"),
            "label" => "tomorrow"
        ];
    }

    if (preg_match("/\b(\d{1,2})\s+([a-z]+)(?:\s+(\d{4}))?\b/i", $message, $match)) {
        $day = str_pad((string) (int) $match[1], 2, "0", STR_PAD_LEFT);
        $month = ucfirst(strtolower($match[2]));
        $year = isset($match[3]) ? (int) $match[3] : (int) $now->format("Y");
        $candidate = DateTimeImmutable::createFromFormat("!d F Y", $day . " " . $month . " " . $year);

        if ($candidate instanceof DateTimeImmutable) {
            if (!isset($match[3]) && $candidate < $now) {
                $candidate = $candidate->modify("+1 year");
            }

            return [
                "date" => $candidate->format("Y-m-d"),
                "label" => $candidate->format("j F Y")
            ];
        }
    }

    return [
        "date" => "",
        "label" => ""
    ];
}

function extractRequestedSlot(string $message): array
{
    if (preg_match("/\b(\d{1,2})(?::(\d{2}))?\s*(am|pm)\b/i", $message, $match)) {
        $hour = (int) $match[1];
        $minutes = isset($match[2]) && $match[2] !== "" ? $match[2] : "00";
        $meridiem = strtolower($match[3]);

        if ($meridiem === "pm" && $hour < 12) {
            $hour += 12;
        }
        if ($meridiem === "am" && $hour === 12) {
            $hour = 0;
        }

        $time24 = str_pad((string) $hour, 2, "0", STR_PAD_LEFT) . ":" . $minutes;
        foreach (CHAT_BOOKING_SLOTS as $slot) {
            [$start] = explode(" - ", $slot);
            if ($start === $time24) {
                return [
                    "slot" => $slot,
                    "label" => formatSlotLabel($slot),
                    "supported" => true,
                    "requested_time_raw" => date("g:i A", strtotime($time24))
                ];
            }
        }

        return [
            "slot" => "",
            "label" => "",
            "supported" => false,
            "requested_time_raw" => date("g:i A", strtotime($time24))
        ];
    }

    if (preg_match("/\b(\d{2}:\d{2}\s*(?:-|–|—|to)\s*\d{2}:\d{2})\b/i", $message, $match)) {
        $candidate = preg_replace("/\s+/", "", $match[1]);
        foreach (CHAT_BOOKING_SLOTS as $slot) {
            if (preg_replace("/\s+/", "", $slot) === $candidate) {
                return [
                    "slot" => $slot,
                    "label" => formatSlotLabel($slot),
                    "supported" => true,
                    "requested_time_raw" => formatSlotLabel($slot)
                ];
            }
        }
    }

    return [
        "slot" => "",
        "label" => "",
        "supported" => true,
        "requested_time_raw" => ""
    ];
}

function filterRoomsBySlotAvailability(array $rooms, string $requestedDate, string $requestedSlot): array
{
    return array_values(array_filter($rooms, static function ($room) use ($requestedDate, $requestedSlot) {
        $bookedSlots = getBookedSlotsForRoomDate((int) ($room["id"] ?? 0), $requestedDate);
        return !in_array($requestedSlot, $bookedSlots, true);
    }));
}

function buildRoomAvailabilityNote(array $room, array $criteria, bool $verifiedSlot): string
{
    if ($verifiedSlot && ($criteria["requested_date_label"] ?? "") !== "" && ($criteria["requested_slot_label"] ?? "") !== "") {
        return "Available for " . $criteria["requested_date_label"] . " at " . $criteria["requested_slot_label"] . ".";
    }

    if (($criteria["requested_time_raw"] ?? "") !== "" && !($criteria["slot_supported"] ?? false)) {
        return "Matching room, but the requested time is outside the current booking slots.";
    }

    return "Open the booking page to confirm your preferred date and time slot.";
}

function formatSlotLabel(string $slot): string
{
    [$start, $end] = explode(" - ", $slot);
    return date("g:i A", strtotime($start)) . " - " . date("g:i A", strtotime($end));
}


function normalizeChatText(string $text): string
{
    $text = strtolower($text);
    $text = preg_replace("/[^a-z0-9]+/", " ", $text) ?? $text;
    return trim(preg_replace("/\s+/", " ", $text) ?? $text);
}

function findRoomMentionedInMessage(string $message): ?array
{
    $normalizedMessage = normalizeChatText($message);
    if ($normalizedMessage === "") {
        return null;
    }

    $rooms = findRoomsForChat(["visibility" => "all"], 100);
    foreach ($rooms as $room) {
        $candidate = normalizeChatText((string) ($room["name"] ?? ""));
        if ($candidate !== "" && str_contains($normalizedMessage, $candidate)) {
            return $room;
        }
    }

    return null;
}
function extractResponseText(array $responseData): string
{
    $directText = trim((string) ($responseData["output_text"] ?? ""));
    if ($directText !== "") {
        return $directText;
    }

    if (!isset($responseData["output"]) || !is_array($responseData["output"])) {
        return "";
    }

    $chunks = [];
    foreach ($responseData["output"] as $item) {
        if (!is_array($item) || !isset($item["content"]) || !is_array($item["content"])) {
            continue;
        }

        foreach ($item["content"] as $contentItem) {
            if (!is_array($contentItem)) {
                continue;
            }

            $type = (string) ($contentItem["type"] ?? "");
            if (($type === "output_text" || $type === "text") && isset($contentItem["text"])) {
                $text = trim((string) $contentItem["text"]);
                if ($text !== "") {
                    $chunks[] = $text;
                }
            }
        }
    }

    return trim(implode("\n\n", $chunks));
}

function isFaqStylePrompt(string $normalizedMessage): bool
{
    if (preg_match("/^(how|what|when|where|why|can i|do i|is there|are there)\b/", $normalizedMessage) !== 1) {
        return false;
    }

    return preg_match("/\b(book|booking|cancel|cancellation|policy|accessible|accessibility|feature|features|rules|payment)\b/", $normalizedMessage) === 1;
}
?>
