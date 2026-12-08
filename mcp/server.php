<?php
// mcp/server.php — Syncora MCP server (PRD 5.13: Dynamic Form Generator).
//
// Speaks the Model Context Protocol over stdio (one JSON-RPC message per line), with no
// extra packages. An AI assistant (Claude Desktop, Claude Code, …) starts it like this:
//
//   command: C:\xampp\php\php.exe
//   args:    C:\xampp\htdocs\Syncora\mcp\server.php
//   env:     SYNCORA_MCP_TOKEN=<token from Syncora → Profile → AI Assistant (MCP)>
//
// Security: the token identifies one Syncora user and is re-checked on every tool call, so a
// revoked token or a suspended account stops working at once. Every tool goes through the
// same models and validation as the web pages (FormTemplate, FormSchema), so the assistant can
// never see or change more than that user could in the browser. Forms it creates are drafts;
// only the freelancer can publish them, on the web.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

ini_set('display_errors', 'stderr'); // stdout carries protocol messages only
error_reporting(E_ALL);

define('ROOT', dirname(__DIR__));
require ROOT . '/app/config/env.php';
require ROOT . '/app/config/Database.php';
require ROOT . '/app/models/User.php';
require ROOT . '/app/models/FormTemplate.php'; // also loads FormSchema and Notification

const MCP_PROTOCOLS = ['2025-06-18', '2025-03-26', '2024-11-05'];

$fieldSchema = [
    'type' => 'object',
    'properties' => [
        'label'    => ['type' => 'string', 'description' => 'Question shown to the client (max 150 chars).'],
        'type'     => ['type' => 'string', 'enum' => FormSchema::TYPES],
        'required' => ['type' => 'boolean', 'description' => 'Must the client answer it? Default false.'],
        'help'     => ['type' => 'string', 'description' => 'Optional hint under the field (max 300 chars).'],
        'options'  => ['type' => 'array', 'items' => ['type' => 'string'],
                       'description' => 'Choices. Required for dropdown (2-30). For checkbox: give options for a multi-choice list, or none for a single yes/no tick.'],
    ],
    'required' => ['label', 'type'],
];

$TOOLS = [
    'create_form_template' => [
        'roles' => ['freelancer', 'admin'],
        'description' => 'Create a client onboarding form or project requirement survey in Syncora. '
            . 'It is saved as a DRAFT; the freelancer reviews and publishes it in Syncora under Forms. '
            . 'Field types: ' . implode(', ', FormSchema::TYPES) . '. Max ' . FormSchema::MAX_FIELDS . ' fields.',
        'inputSchema' => [
            'type' => 'object',
            'properties' => [
                'title'       => ['type' => 'string', 'description' => 'Form title (max 200 chars).'],
                'description' => ['type' => 'string', 'description' => 'Optional intro text for the client.'],
                'fields'      => ['type' => 'array', 'items' => $fieldSchema, 'minItems' => 1, 'maxItems' => FormSchema::MAX_FIELDS],
            ],
            'required' => ['title', 'fields'],
        ],
    ],
    'list_form_templates' => [
        'roles' => ['freelancer', 'admin', 'client', 'customer'],
        'description' => 'List forms. Freelancers see their own forms (draft, published, archived) with response counts; '
            . 'clients see published forms from their freelancer and whether they already answered.',
        'inputSchema' => ['type' => 'object', 'properties' => new stdClass()],
    ],
    'get_form_template' => [
        'roles' => ['freelancer', 'admin', 'client', 'customer'],
        'description' => 'Get one form with its fields. Each field has a "key"; use those keys as the answer names in submit_form_response.',
        'inputSchema' => [
            'type' => 'object',
            'properties' => ['id' => ['type' => 'integer', 'description' => 'Form id from list_form_templates.']],
            'required' => ['id'],
        ],
    ],
    'submit_form_response' => [
        'roles' => ['client', 'customer'],
        'description' => 'Submit the signed-in client\'s answers to a published form (once per form). '
            . 'answers is an object keyed by field key: text/email/textarea/dropdown → string, number → number, '
            . 'checkbox with options → array of chosen options, checkbox without options → true/false.',
        'inputSchema' => [
            'type' => 'object',
            'properties' => [
                'id'      => ['type' => 'integer', 'description' => 'Form id.'],
                'answers' => ['type' => 'object', 'description' => 'Answers keyed by field key.'],
            ],
            'required' => ['id', 'answers'],
        ],
    ],
];

/** The user behind SYNCORA_MCP_TOKEN, re-read each time (revocation and suspension apply at once). */
function mcpUser(): array|false {
    $token = trim((string)getenv('SYNCORA_MCP_TOKEN'));
    return $token === '' ? false : (new User())->findByMcpToken($token);
}

function toolResult(mixed $data, bool $isError = false): array {
    $text = is_string($data) ? $data : json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return ['content' => [['type' => 'text', 'text' => $text]], 'isError' => $isError];
}

function formUrl(int $id): string {
    $base = getenv('APP_URL');
    return ($base ? rtrim($base, '/') . '/' : '') . 'forms/view?id=' . $id;
}

function callTool(string $name, array $args, array $tools): array {
    if (!isset($tools[$name])) {
        return toolResult("Unknown tool: $name", true);
    }
    $user = mcpUser();
    if (!$user) {
        return toolResult('Not authorized. Set SYNCORA_MCP_TOKEN to a token from Syncora → Profile → AI Assistant (MCP). '
            . 'Revoked tokens and suspended accounts are refused.', true);
    }
    $uid  = (int)$user['id'];
    $role = $user['role'];
    if (!in_array($role, $tools[$name]['roles'], true)) {
        return toolResult("Your Syncora role ($role) cannot use $name.", true);
    }
    $forms = new FormTemplate();

    switch ($name) {
        case 'create_form_template':
            [$def, $errors] = FormSchema::definition($args['title'] ?? null, $args['description'] ?? '', $args['fields'] ?? null);
            if ($errors) {
                return toolResult(['error' => 'The form definition is invalid. Nothing was saved.', 'problems' => $errors], true);
            }
            $id = $forms->create($uid, $def);
            return toolResult([
                'id' => $id, 'status' => 'draft', 'title' => $def['title'],
                'fields' => array_map(fn($f) => ['key' => $f['key'], 'label' => $f['label'], 'type' => $f['type']], $def['fields']),
                'review_url' => formUrl($id),
                'next_step' => 'Saved as a draft. Review it in Syncora under Forms and click Publish to share it with your clients.',
            ]);

        case 'list_form_templates':
            $isClient = FormTemplate::isClientRole($role);
            return toolResult(['forms' => array_map(fn($f) => array_filter([
                'id' => (int)$f['id'], 'title' => $f['title'], 'status' => $f['status'],
                'from' => $isClient ? $f['owner_name'] : null,
                'responses' => $isClient ? null : (int)$f['responses'],
                'already_answered' => $isClient ? (bool)$f['submitted'] : null,
                'created_at' => $f['created_at'],
            ], fn($v) => $v !== null), $forms->listFor($uid, $role))]);

        case 'get_form_template':
            $form = $forms->findFor((int)($args['id'] ?? 0), $uid, $role);
            if (!$form) {
                return toolResult('Form not found or you do not have access to it.', true);
            }
            $out = ['id' => (int)$form['id'], 'title' => $form['title'], 'description' => (string)$form['description'],
                    'status' => $form['status'], 'from' => $form['owner_name'], 'fields' => $form['fields']];
            if (FormTemplate::isClientRole($role)) {
                $out['already_answered'] = (bool)$form['submitted'];
            } else {
                $out['responses'] = count($forms->submissions((int)$form['id']));
                $out['review_url'] = formUrl((int)$form['id']);
            }
            return toolResult($out);

        case 'submit_form_response':
            $form = $forms->findFor((int)($args['id'] ?? 0), $uid, $role);
            if (!$form) {
                return toolResult('Form not found, not published, or not from your freelancer.', true);
            }
            if ($form['submitted']) {
                return toolResult('You have already answered this form.', true);
            }
            [$answers, $errors] = FormSchema::answers($form['fields'], $args['answers'] ?? null);
            if ($errors) {
                return toolResult(['error' => 'Some answers are invalid. Nothing was sent.', 'problems' => $errors], true);
            }
            if (!$forms->submit($form, $answers, $user['name'])) {
                return toolResult('You have already answered this form.', true);
            }
            return toolResult(['submitted' => true, 'form' => $form['title'], 'sent_to' => $form['owner_name']]);
    }
    return toolResult("Unknown tool: $name", true);
}

/** One JSON-RPC message in → response array, or null for notifications. */
function handle(array $msg, array $tools): ?array {
    $isRequest = array_key_exists('id', $msg);
    $id     = $msg['id'] ?? null;
    $method = is_string($msg['method'] ?? null) ? $msg['method'] : '';
    $params = is_array($msg['params'] ?? null) ? $msg['params'] : [];
    if (!$isRequest) {
        return null; // notifications/initialized, notifications/cancelled, …
    }
    $ok  = fn(array|object $result) => ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
    $err = fn(int $code, string $message) => ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];

    switch ($method) {
        case 'initialize':
            $asked = $params['protocolVersion'] ?? '';
            return $ok([
                'protocolVersion' => in_array($asked, MCP_PROTOCOLS, true) ? $asked : MCP_PROTOCOLS[0],
                'capabilities'    => ['tools' => ['listChanged' => false]],
                'serverInfo'      => ['name' => 'syncora', 'version' => '1.0.0'],
                'instructions'    => 'Syncora form tools. Freelancers: create client onboarding forms and project surveys '
                    . '(saved as drafts to review and publish in Syncora). Clients: list and answer published forms.',
            ]);
        case 'ping':
            return $ok(new stdClass());
        case 'tools/list':
            $user = mcpUser();
            $list = [];
            foreach ($tools as $name => $t) {
                if (!$user || in_array($user['role'], $t['roles'], true)) {
                    $list[] = ['name' => $name, 'description' => $t['description'], 'inputSchema' => $t['inputSchema']];
                }
            }
            return $ok(['tools' => $list]);
        case 'tools/call':
            $name = is_string($params['name'] ?? null) ? $params['name'] : '';
            $args = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];
            try {
                $result = callTool($name, $args, $tools);
            } catch (Throwable $e) {
                fwrite(STDERR, '[syncora-mcp] ' . $e->getMessage() . "\n");
                $result = toolResult('Syncora hit an internal error. Please try again.', true);
            }
            Notification::flushEmails(); // this process lives long; do not wait for shutdown
            return $ok($result);
        default:
            return $err(-32601, "Method not found: $method");
    }
}

while (($line = fgets(STDIN)) !== false) {
    $line = trim($line);
    if ($line === '') {
        continue;
    }
    $msg = json_decode($line, true);
    if (!is_array($msg) || array_is_list($msg)) {
        $reply = ['jsonrpc' => '2.0', 'id' => null, 'error' => is_array($msg)
            ? ['code' => -32600, 'message' => 'Invalid request (batches are not supported).']
            : ['code' => -32700, 'message' => 'Parse error.']];
    } else {
        $reply = handle($msg, $TOOLS);
    }
    if ($reply !== null) {
        fwrite(STDOUT, json_encode($reply, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
        fflush(STDOUT);
    }
}
