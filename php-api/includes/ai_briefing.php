<?php
/**
 * AI "daily briefing" — a short natural-language summary of a user's (or, for
 * an admin, the whole sprint's) current task state: overdue items, what's in
 * progress, what's blocking completion. Same pattern as ai_suggest.php: tries
 * Claude if ANTHROPIC_API_KEY is set, otherwise a deterministic template, so
 * the feature always returns something real, never a fake "AI" label on
 * static text.
 */
function ai_generate_briefing(array $stats): array
{
    $apiKey = getenv('ANTHROPIC_API_KEY');
    if ($apiKey) {
        $result = ai_briefing_via_claude($stats, $apiKey);
        if ($result !== null) {
            return $result;
        }
    }

    return ai_briefing_via_template($stats);
}

function ai_briefing_via_claude(array $stats, string $apiKey): ?array
{
    $statsJson = json_encode($stats);
    $prompt = <<<PROMPT
You are a concise work-status assistant. Given this JSON of a person's current
tasks (counts only, no task content), write a 2-3 sentence daily briefing:
what to focus on first, and one encouraging or cautionary note if overdue
items exist. Plain text only, no markdown, no JSON in your reply.

Stats: {$statsJson}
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

    return ['text' => trim($text), 'source' => 'claude'];
}

function ai_briefing_via_template(array $stats): array
{
    $overdue = $stats['overdue'] ?? 0;
    $dueToday = $stats['due_today'] ?? 0;
    $inProgress = $stats['in_progress'] ?? 0;
    $todo = $stats['todo'] ?? 0;
    $done = $stats['done'] ?? 0;
    $total = $stats['total'] ?? ($todo + $inProgress + $done);

    $sentences = [];

    if ($overdue > 0) {
        $sentences[] = $overdue === 1
            ? 'You have 1 task that is overdue — worth tackling first.'
            : "You have {$overdue} tasks that are overdue — worth tackling first.";
    } elseif ($dueToday > 0) {
        $sentences[] = $dueToday === 1
            ? 'You have 1 task due today.'
            : "You have {$dueToday} tasks due today.";
    } else {
        $sentences[] = 'Nothing is overdue right now — good position to start the day from.';
    }

    if ($inProgress > 0) {
        $sentences[] = $inProgress === 1
            ? 'There is 1 task already in progress — consider finishing that before starting something new.'
            : "There are {$inProgress} tasks already in progress — consider finishing those before starting something new.";
    } elseif ($todo > 0) {
        $sentences[] = "Nothing is in progress yet; {$todo} task" . ($todo === 1 ? ' is' : 's are') . ' waiting in the backlog.';
    }

    if ($total > 0) {
        $pct = round(($done / $total) * 100);
        $sentences[] = "Overall, {$done} of {$total} tasks are done ({$pct}%).";
    } else {
        $sentences[] = 'No tasks tracked yet.';
    }

    return ['text' => implode(' ', $sentences), 'source' => 'heuristic'];
}
