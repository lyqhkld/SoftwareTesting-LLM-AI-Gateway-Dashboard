<?php
// Shared by model.php and cart.php: session, model list, settings and helpers.
session_start();

const SST_RATE = 0.06;  // Sales and Service Tax 6%
const BATCH_DISCOUNT = 0.50;  // 50% off when the batch API is used
const MAX_QTY = 350;   // maximum months per model

// Eight demonstration model plans.
// Prices are fixed project prices in RM per month.
$MODELS = [
    1 => [
        'name' => 'GPT-6 Astra',
        'provider' => 'OpenAI',
        'desc' => 'An everyday AI assistant for writing, questions, and ideas.',
        'price' => 20.00,
        'image' => 'assets/gpt_astra.jpeg',
    ],

    2 => [
        'name' => 'GPT 6.1 Sol',
        'provider' => 'OpenAI',
        'desc' => 'A helpful companion for coding, learning, and problem-solving.',
        'price' => 24.00,
        'image' => 'assets/gpt_sol.jpeg',
    ],

    3 => [
        'name' => 'Claude Opus 5.5',
        'provider' => 'Anthropic',
        'desc' => 'A thoughtful assistant for detailed writing and complex tasks.',
        'price' => 30.00,
        'image' => 'assets/claude_opus.jpg',
    ],

    4 => [
        'name' => 'Claude Sonnet 5.5',
        'provider' => 'Anthropic',
        'desc' => 'A versatile assistant for documents, code, and daily work.',
        'price' => 36.00,
        'image' => 'assets/claude_sonnet.jpeg',
    ],

    5 => [
        'name' => 'DeepSeek-V4-Pro',
        'provider' => 'DeepSeek',
        'desc' => 'A practical assistant for technical questions and coding tasks.',
        'price' => 18.00,
        'image' => 'assets/deepseek_pro.jpeg',
    ],

    6 => [
        'name' => 'Grok 4.7',
        'provider' => 'SpaceXAI',
        'desc' => 'A conversational assistant for exploring questions and fresh ideas.',
        'price' => 22.00,
        'image' => 'assets/grok.jpeg',
    ],

    7 => [
        'name' => 'Kimi K3.1 Pro',
        'provider' => 'Moonshot AI',
        'desc' => 'A study companion for reading, summaries, and organized notes.',
        'price' => 15.00,
        'image' => 'assets/kimi.jpeg',
    ],

    8 => [
        'name' => 'Gemini 4 Neon',
        'provider' => 'Google DeepMind',
        'desc' => 'A flexible assistant for learning, planning, and creative work.',
        'price' => 28.00,
        'image' => 'assets/gemini.jpeg',
    ],
];

// Escape text for safe output in HTML
function h($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// Format an amount in sen as a plain number, e.g. 2000 -> "20.00"
function num(int $sen): string {
    return number_format($sen / 100, 2, '.', '');
}

// Work out the cart lines and totals. All money is handled in sen (integers)
// and the discount and SST are rounded to the nearest sen.
function cart_totals(array $models, array $cart, bool $batch): array {
    $lines = [];
    $subtotal = 0;
    foreach ($cart as $id => $qty) {
        if (!isset($models[$id]) || $qty < 1) {
            continue;
        }
        $price  = (int) round($models[$id]['price'] * 100);
        $amount = $price * $qty;
        $subtotal += $amount;
        $lines[] = ['name' => $models[$id]['name'], 'price' => $price, 'qty' => $qty, 'amount' => $amount];
    }
    $discount = $batch ? (int) round($subtotal * BATCH_DISCOUNT) : 0;
    $net = $subtotal - $discount;
    $sst = (int) round($net * SST_RATE);
    return [
        'lines' => $lines,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'sst' => $sst,
        'total' => $net + $sst,
    ];
}