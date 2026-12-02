<?php

namespace App\Controllers;

use App\Services\GeminiClient;
use App\Utils\Response;
use App\Utils\Validator;
use RuntimeException;

class AiController
{
    private const RESPONSE_SCHEMA = [
        'type' => 'OBJECT',
        'properties' => [
            'task_title' => ['type' => 'STRING'],
            'task_description' => ['type' => 'STRING'],
            'priority' => ['type' => 'STRING', 'enum' => ['low', 'medium', 'high']],
            'due_date' => ['type' => 'STRING', 'nullable' => true],
            'status' => ['type' => 'STRING', 'enum' => ['todo', 'in-progress', 'done']],
        ],
        'required' => ['task_title', 'task_description', 'priority', 'status'],
    ];

    public function parseTask(array $authUser): void
    {
        $data = self::body();

        $v = new Validator($data, [
            'description' => 'required|max:1000',
        ]);

        if ($v->fails()) {
            Response::validationError($v->errors());
        }

        $today = date('Y-m-d');
        $prompt = <<<PROMPT
            You convert a short, informal description of a task into structured
            fields for a task-management app. Today's date is {$today}.

            Extract:
            - task_title: a concise title, at most 200 characters.
            - task_description: always write 1-2 full sentences expanding on the
              task — restate what needs to be done in clearer, complete-sentence
              form even if the input was short. Never leave this empty; if the
              input truly has no extra detail beyond the title, restate the title
              as a complete sentence instead of returning an empty string.
            - priority: "low", "medium", or "high" — infer urgency from language
              like "urgent"/"asap"/"whenever", exclamation marks, or an imminent
              deadline. Default to "medium" if unclear.
            - due_date: an ISO date (YYYY-MM-DD) if the text states or implies one
              (e.g. "tomorrow", "next Friday", "by the 5th"), resolved against
              today's date. Use null if no date is implied.
            - status: always "todo" unless the text explicitly says the work is
              already in progress or already done.

            Task description from the user: "{$data['description']}"
            PROMPT;

        try {
            $client = new GeminiClient();
            $result = $client->generateJson($prompt, self::RESPONSE_SCHEMA);
        } catch (RuntimeException $e) {
            Response::error('AI suggestion is unavailable right now: ' . $e->getMessage(), 502);
            return;
        }

        Response::success(self::sanitize($result), 'Task suggestion generated');
    }

 
    private static function sanitize(array $result): array
    {
        $title = trim((string) ($result['task_title'] ?? ''));
        $description = trim((string) ($result['task_description'] ?? ''));
        $priority = $result['priority'] ?? 'medium';
        $status = $result['status'] ?? 'todo';
        $dueDate = $result['due_date'] ?? null;

        if (!in_array($priority, ['low', 'medium', 'high'], true)) {
            $priority = 'medium';
        }

        if (!in_array($status, ['todo', 'in-progress', 'done'], true)) {
            $status = 'todo';
        }

        if (!is_string($dueDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
            $dueDate = null;
        } else {
            $d = \DateTime::createFromFormat('Y-m-d', $dueDate);
            if (!$d || $d->format('Y-m-d') !== $dueDate) {
                $dueDate = null;
            }
        }

        return [
            'task_title' => mb_substr($title, 0, 200),
            'task_description' => mb_substr($description, 0, 5000),
            'priority' => $priority,
            'status' => $status,
            'due_date' => $dueDate,
        ];
    }

    private static function body(): array
    {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
