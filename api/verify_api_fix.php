<?php

/**
 * Direct verification that HTTP 400 errors are fixed
 */

require_once 'config.php';

// Load clinic data
$clinicData = json_decode(file_get_contents('data.json'), true);

// Test the callGeminiAPI function directly
function testGeminiAPI($message, $clinicData)
{
    $ch = curl_init();

    // Minimal system prompt
    $systemPrompt = "You are a medical assistant for Reborn Skin & Hair Clinics - India's leading aesthetic clinic chain.

CORE SERVICES & PRICING:
• Acne Treatment: Laser ₹3,500-₹10,000/session, Chemical Peels ₹2,000-₹6,500/session
• Hair Transplant: ₹50,000-₹2,00,000 (based on grafts), PRP ₹4,000-₹7,000/session
• Skin Treatments: Pigmentation ₹3,000-₹8,000/session, Anti-aging facials ₹2,500-₹7,000/session
• Body Contouring: Tummy Tuck ₹80,000-₹3,00,000, Liposuction ₹30,000-₹1,00,000
• IV Therapy: Glutathione ₹5,000-₹10,000/session, Detox ₹2,000-₹4,000/session

LOCATIONS: Pune (Baner, Karve Road, Koregaon Park), Mumbai, Hyderabad, Jaipur
CONTACT: 9970702000 | www.rebornclinics.in | 10 AM-7 PM

RESPONSE RULES:
1. For greetings: Welcome message with services overview
2. For treatments: Include pricing, sessions, benefits, doctor recommendation
3. For pricing questions: Reference last discussed treatment if applicable
4. Always end with booking info: 9970702000
5. Use professional medical tone with clear formatting
6. Include EMI options and current offers when relevant";

    // Minimal context
    $context = "";
    if (isset($clinicData['clinic_info'])) {
        $info = $clinicData['clinic_info'];
        $context = "Contact: " . $info['contact_phone'] . " | Locations: " . implode(', ', $info['locations']) . "\n";
    }

    // Simple prompt
    $fullPrompt = $systemPrompt . "\n" . $context . "\nUser: " . $message . "\nAssistant:";

    $data = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $fullPrompt]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'topK' => 40,
            'topP' => 0.95,
            'maxOutputTokens' => 1024,
        ]
    ];

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . GEMINI_MODEL . ':generateContent?key=' . GEMINI_API_KEY;

    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'User-Agent: RebornClinics-Chatbot/1.0'
        ],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_CONNECTTIMEOUT => 20,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_errno($ch);

    curl_close($ch);

    return [
        'http_code' => $httpCode,
        'curl_error' => $curlError,
        'response' => $response
    ];
}

echo "🔍 Direct API Verification Test\n";
echo "=" . str_repeat("=", 40) . "\n\n";

$testMessages = [
    'hi',
    'services you offer',
    'acne treatment pricing'
];

foreach ($testMessages as $index => $message) {
    echo ($index + 1) . ". Testing: '$message'\n";

    $result = testGeminiAPI($message, $clinicData);

    if ($result['curl_error'] === 0 && $result['http_code'] === 200) {
        $apiResponse = json_decode($result['response'], true);
        if (isset($apiResponse['candidates'][0]['content']['parts'][0]['text'])) {
            echo "   ✅ SUCCESS: HTTP 200, Valid response\n";
            echo "   📝 Preview: " . substr($apiResponse['candidates'][0]['content']['parts'][0]['text'], 0, 80) . "...\n";
        } else {
            echo "   ⚠️  HTTP 200 but unexpected response structure\n";
        }
    } else {
        echo "   ❌ FAILED: HTTP " . $result['http_code'] . ", cURL error: " . $result['curl_error'] . "\n";
        if ($result['http_code'] === 400) {
            echo "   🚨 HTTP 400 ERROR STILL PRESENT!\n";
        }
    }
    echo "\n";
}

echo "🎯 Verification complete.\n";
