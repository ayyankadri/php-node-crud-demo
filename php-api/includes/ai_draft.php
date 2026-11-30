<?php
/**
 * AI task drafting from natural language: "create a task by describing it".
 * Turns free text like "fix the urgent checkout bug by friday" into a
 * structured, editable draft {title, description, priority, due_date,
 * status}. Never creates the task itself — the caller always reviews the
 * draft in the UI before an explicit, separate create request.
 *
 * Same pattern as the other AI features: tries Claude if a key is
 * configured, otherwise a deterministic text-parsing heuristic, so the
 * flow always returns a real, usable draft.
 */
function ai_draft_task(string $text): array
{
    $apiKey = getenv('ANTHROPIC_API_KEY');
    if ($apiKey) {
        $result = ai_draft_via_claude($text, $apiKey);
        if ($result !== null) {
            return $result;
        }
    }

    return ai_draft_via_heuristic($text);
}

function ai_draft_via_claude(string $text, string $apiKey): ?array
{
    $today = date('Y-m-d');
    $prompt = <<<PROMPT
You turn a short natural-language request into a structured task draft for a
task tracker. Today's date is {$today}.

Request: "{$text}"

Respond with ONLY a JSON object, no prose, in exactly this shape:
{"title": "<short imperative title, <=80 chars>", "description": "<1-2 sentences, or empty string>", "priority": "low"|"medium"|"high", "due_date": "YYYY-MM-DD"|null, "rationale": "<one short sentence explaining the priority/date choice>"}

Never invent a due date that isn't implied by the request; use null if none is implied.
PROMPT;

    $payload = json_encode([
        'model' => 'claude-haiku-4-5',
        'max_tokens' => 250,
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
    $rawText = $decoded['content'][0]['text'] ?? null;
    if (!$rawText) {
        return null;
    }

    $parsed = json_decode($rawText, true);
    if (!is_array($parsed) || !isset($parsed['title'])) {
        return null;
    }

    return [
        'title' => mb_substr((string) $parsed['title'], 0, 80),
        'description' => (string) ($parsed['description'] ?? ''),
        'priority' => in_array($parsed['priority'] ?? '', ['low', 'medium', 'high'], true) ? $parsed['priority'] : 'medium',
        'due_date' => ai_valid_date($parsed['due_date'] ?? null),
        'status' => 'todo',
        'rationale' => $parsed['rationale'] ?? 'Drafted by Claude.',
        'source' => 'claude',
    ];
}

function ai_draft_via_heuristic(string $text): array
{
    $trimmed = trim($text);
    $lower = strtolower($trimmed);

    // Title: the sentence itself, capitalized, trimmed to a sane length —
    // this is a draft the user reviews and edits, not a final value.
    $title = trim(preg_replace('/\s+/', ' ', $trimmed));
    $title = mb_strtoupper(mb_substr($title, 0, 1)) . mb_substr($title, 1);
    $title = mb_substr($title, 0, 80);

    $highSignals = ['urgent', 'asap', 'critical', 'blocker', 'production', 'security', 'outage', 'bug', 'crash', 'fail'];
    $lowSignals = ['someday', 'nice to have', 'minor', 'typo', 'cleanup', 'docs', 'polish'];

    $priority = 'medium';
    $reason = 'No strong urgency signal found; defaulting to medium.';
    foreach ($highSignals as $word) {
        if (str_contains($lower, $word)) {
            $priority = 'high';
            $reason = "Mentions \"{$word}\", which usually signals urgency.";
            break;
        }
    }
    if ($priority === 'medium') {
        foreach ($lowSignals as $word) {
            if (str_contains($lower, $word)) {
                $priority = 'low';
                $reason = "Mentions \"{$word}\", which usually signals low urgency.";
                break;
            }
        }
    }

    $dueDate = ai_extract_due_date($lower);
    if ($dueDate) {
        $reason .= ' Due date parsed from the text.';
    }

    return [
        'title' => $title,
        'description' => '',
        'priority' => $priority,
        'due_date' => $dueDate,
        'status' => 'todo',
        'rationale' => $reason,
        'source' => 'heuristic',
    ];
}

/**
 * Very small, explicit date phrase parser — intentionally limited (today,
 * tomorrow, an explicit YYYY-MM-DD, or "next <weekday>"/"<weekday>") rather
 * than a full NLP date parser, since a wrong guess here is worse than no
 * guess: the field is always shown to the user to confirm or edit.
 */
function ai_extract_due_date(string $lowerText): ?string
{
    if (preg_match('/\b(\d{4}-\d{2}-\d{2})\b/', $lowerText, $m)) {
        return ai_valid_date($m[1]);
    }
    if (str_contains($lowerText, 'today')) {
        return date('Y-m-d');
    }
    if (str_contains($lowerText, 'tomorrow')) {
        return date('Y-m-d', strtotime('+1 day'));
    }

    $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
    foreach ($days as $day) {
        if (str_contains($lowerText, $day)) {
            $when = str_contains($lowerText, 'next ' . $day) ? "next {$day}" : "this {$day}";
            $timestamp = strtotime($when);
            return $timestamp ? date('Y-m-d', $timestamp) : null;
        }
    }

    return null;
}

function ai_valid_date(?string $value): ?string
{
    if (!$value) {
        return null;
    }
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return ($d && $d->format('Y-m-d') === $value) ? $value : null;
}
