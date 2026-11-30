<?php
/**
 * AI-assisted priority/status suggestion for a task, from its title + description.
 *
 * If ANTHROPIC_API_KEY is set, calls the Claude Messages API with a small
 * prompt asking for a strict JSON classification. Otherwise falls back to a
 * deterministic keyword heuristic, so the feature still works offline/in a
 * demo without a key configured.
 */
function ai_suggest_task(string $title, string $description): array
{
    $apiKey = getenv('ANTHROPIC_API_KEY');
    if ($apiKey) {
        $result = ai_suggest_via_claude($title, $description, $apiKey);
        if ($result !== null) {
            return $result;
        }
        // Fall through to the heuristic if the API call failed for any reason
        // (network, rate limit, bad response) — never break the UI.
    }

    return ai_suggest_via_heuristic($title, $description);
}

function ai_suggest_via_claude(string $title, string $description, string $apiKey): ?array
{
    $prompt = <<<PROMPT
You triage software tasks for a small team. Given a task's title and description,
decide its priority and whether it looks already complete.

Title: {$title}
Description: {$description}

Respond with ONLY a JSON object, no prose, in exactly this shape:
{"priority": "low"|"medium"|"high", "looks_done": true|false, "rationale": "<one short sentence>"}
PROMPT;

    $payload = json_encode([
        'model' => 'claude-haiku-4-5',
        'max_tokens' => 200,
        'messages' => [['role' => 'user', 'content' => $prompt]],
    ]);

    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'x-api-key: ' . $apiKey,
        'anthropic-version: 2023-06-01',
    ]);

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $status !== 200) {
        return null;
    }

    $decoded = json_decode($response, true);
    $text = $decoded['content'][0]['text'] ?? null;
    if (!$text) {
        return null;
    }

    $parsed = json_decode($text, true);
    if (!is_array($parsed) || !isset($parsed['priority'])) {
        return null;
    }

    return [
        'priority' => in_array($parsed['priority'], ['low', 'medium', 'high'], true) ? $parsed['priority'] : 'medium',
        'suggested_status' => !empty($parsed['looks_done']) ? 'done' : 'todo',
        'rationale' => $parsed['rationale'] ?? 'Suggested by Claude.',
        'source' => 'claude',
    ];
}

function ai_suggest_via_heuristic(string $title, string $description): array
{
    $text = strtolower($title . ' ' . $description);

    $highSignals = ['urgent', 'asap', 'critical', 'blocker', 'production', 'security', 'outage', 'bug', 'crash', 'fail'];
    $lowSignals = ['someday', 'nice to have', 'minor', 'typo', 'cleanup', 'docs', 'polish'];
    $doneSignals = ['done', 'completed', 'finished', 'merged', 'shipped', 'closed'];

    $priority = 'medium';
    $matchedHigh = array_filter($highSignals, fn($w) => str_contains($text, $w));
    $matchedLow = array_filter($lowSignals, fn($w) => str_contains($text, $w));

    if (!empty($matchedHigh)) {
        $priority = 'high';
        $reason = 'Mentions "' . reset($matchedHigh) . '", which usually signals urgency.';
    } elseif (!empty($matchedLow)) {
        $priority = 'low';
        $reason = 'Mentions "' . reset($matchedLow) . '", which usually signals low urgency.';
    } else {
        $reason = 'No strong urgency signal found; defaulting to medium.';
    }

    $looksDone = false;
    foreach ($doneSignals as $word) {
        if (str_contains($text, $word)) {
            $looksDone = true;
            break;
        }
    }

    return [
        'priority' => $priority,
        'suggested_status' => $looksDone ? 'done' : 'todo',
        'rationale' => $reason,
        'source' => 'heuristic',
    ];
}
