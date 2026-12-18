<?php

namespace App\Consultant\app\Http\Controllers\Visit;

use App\Consultant\app\Http\Controllers\Controller;
use App\Consultant\core\Http\ApiClient;
use Symfony\Component\HttpFoundation\JsonResponse;

final class VisitController extends Controller
{
    private const API = '/consultant/visits';

    public function __construct(private ApiClient $api) {}

    private function token(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return $_SESSION['visit_csrf'] ??= bin2hex(random_bytes(32));
    }

    private function permitted(): bool
    {
        return is_string($_POST['_csrf'] ?? null) && hash_equals($this->token(), $_POST['_csrf']);
    }

    public function index(): void
    {
        $options = $this->api->get(self::API . '/options');
        $history = $this->api->get(self::API);
        $this->view('visit/index', [
            'csrf' => $this->token(),
            'options' => $options['data'],
            'history' => $history['data'],
            'loadFailed' => !$options['success'] || !$history['success'],
        ]);
    }

    public function details(int $id): void
    {
        $result = $this->api->get(self::API . "/$id");
        $this->view('visit/detail', [
            'csrf' => $this->token(),
            'visit' => $result['success'] ? $result['data'] : null,
        ]);
    }

    private function result(array $response): JsonResponse
    {
        if (!$response['success']) {
            // Only pass known validation codes through to the translated UI.
            $code = $response['response']['code'] ?? $response['description'] ?? null;
            $error = match ($code) {
                'ANSWER_REQUIRED', 'INVALID_ANSWER_VALUE', 'PHOTO_REQUIRED', 'INVALID_VISIT_PHOTO',
                'INVALID_VISIT_TEXT', 'MANDATORY_TASK_INCOMPLETE' => $code,
                default => null,
            };
            return new JsonResponse(['success' => false, 'error' => $error], 422);
        }
        return new JsonResponse(['success' => true, 'data' => $response['data']]);
    }

    public function create(): JsonResponse
    {
        if (!$this->permitted()) {
            return new JsonResponse([], 403);
        }
        return $this->result($this->api->post(self::API, [
            'shop_id' => (int)($_POST['shop_id'] ?? 0),
            'checklist_id' => (int)($_POST['checklist_id'] ?? 0),
        ]));
    }

    public function transition(int $id, string $action): JsonResponse
    {
        if (!$this->permitted()) {
            return new JsonResponse([], 403);
        }
        $payload = $action === 'complete' ? ['summary' => trim($_POST['summary'] ?? '')] : [];
        return $this->result($this->api->post(self::API . "/$id/$action", $payload));
    }

    public function answer(int $id, int $taskId): JsonResponse
    {
        if (!$this->permitted()) {
            return new JsonResponse([], 403);
        }
        $data = ['visit_id' => $id, 'status' => 'DONE', 'note' => trim($_POST['note'] ?? '')];
        if (isset($_POST['answer_value'])) {
            $answer = $_POST['answer_value'];
            $data['answer_value'] = is_array($answer)
                ? json_encode(array_values($answer), JSON_THROW_ON_ERROR)
                : $answer;
        }

        $photo = $_FILES['photo'] ?? [];
        $files = [];
        if (($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($photo['error'] !== UPLOAD_ERR_OK || $photo['size'] > 10485760 || !is_uploaded_file($photo['tmp_name'])) {
                return new JsonResponse(['success' => false, 'error' => 'INVALID_VISIT_PHOTO'], 422);
            }
            $files['photo'] = $photo;
        }
        return $this->result($this->api->postMultipart("/consultant/tasks/$taskId/mark-as-done", $data, $files));
    }
}
