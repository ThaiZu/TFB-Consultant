<?php

namespace Tests\Unit\Visit;

use App\Consultant\app\Http\Controllers\Task\TaskController;
use App\Consultant\app\Repositories\Task\TodoTaskRepository;
use App\Consultant\app\Services\Task\TaskService;
use App\Consultant\core\Twig\AppExtension;
use RuntimeException;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class TaskAnswerTest
{
    private static function check(bool $ok, string $reason): void
    {
        if (!$ok) throw new RuntimeException($reason);
    }

    public static function run(): void
    {
        $root = dirname(__DIR__, 3);
        $twig = new Environment(new FilesystemLoader($root . '/src/app/Views'));
        $twig->addExtension(new AppExtension([]));
        $options = [['id'=>1,'label'=>'Red'], ['id'=>2,'label'=>'<Black>']];
        $service = new class extends TaskService {
            public array $task;
            public array $sent = [];
            public function __construct() {}
            public function getConsultantTasks(): array { return ['tasks'=>[$this->task]]; }
            public function markAsDone(int $taskId, array $data, array $files = []): array
            {
                $this->sent = $data;
                return ['success'=>false, 'description'=>'INVALID_ANSWER_VALUE'];
            }
        };
        $controller = new class($service, new class extends TodoTaskRepository {
            public function getTasks(): array { return []; }
        }) extends TaskController {
            public array $data;
            public function view(string $name, array $data = []): void
            {
                $this->data = $data + ['errors'=>$this->errors];
            }
        };

        foreach (['pl','fr','nl','it','en'] as $lang) {
            $page = "$root/src/core/I18n/translations/page/$lang";
            $strings = json_decode(file_get_contents("$page/task.json"), true, flags: JSON_THROW_ON_ERROR);
            $ctx = ['ROOT'=>'', 'translations'=>$strings];
            foreach ([
                ['multi', [1,2,99], ['Red', '&lt;Black&gt;', '#99']],
                ['choice', 2, ['&lt;Black&gt;']],
                ['number', 0, ['>0<', '°C']],
                ['percent', 35, ['>35<', '%']],
                ['yes_no', false, ['>'.$strings['no'].'<']],
                ['state', 'NA', ['>'.$strings['NA'].'<']],
                ['rating', 3, ['3 / 5']],
                ['text', '<unsafe>', ['&lt;unsafe&gt;']],
                ['none', null, []],
            ] as [$type, $value, $expected]) {
                $completion = ['answer_type'=>$type, 'answer_value'=>$value, 'answer_options'=>$options,
                    'answer_unit'=>$type === 'number' ? '°C' : null];
                $html = $twig->render('task/task_overview_done.twig', $ctx + ['task_completion'=>$completion]);
                foreach ($expected as $label) {
                    self::check(str_contains($html, $label), "$lang $type missing $label");
                }
                self::check(!str_contains($html, 'name="answer_value') && !str_contains($html, '<unsafe>'), 'Read only');
                self::check($type !== 'none' || !str_contains($html, '<fieldset'), 'Empty answer section');
            }

            foreach ([
                ['multi', ['2'], 'value="2" checked'],
                ['yes_no', '0', 'value="0" selected'],
                ['number', '0', 'value="0"'],
                ['text', '<retry>', '&lt;retry&gt;'],
            ] as [$type, $value, $expected]) {
                $service->task = ['id'=>4, 'answer_type'=>$type, 'answer_options'=>$options, 'answer_value'=>[1]];
                $_POST = ['answer_value'=>$value, 'visit_id'=>'3'];
                $controller->markAsDoneTask(4);
                $html = $twig->render('task/task_overview.twig', $ctx + $controller->data);
                self::check(str_contains($html, $expected) && !str_contains($html, 'value="1" checked'), "$lang $type retry");
                self::check(str_contains($html, htmlspecialchars($strings['validation']['INVALID_ANSWER_VALUE'])), "$lang error");
                self::check(!isset($service->sent['visit_id']) && $service->sent['answer_value'] ===
                    (is_array($value) ? json_encode($value) : $value), 'Incorrect retry payload');
            }
            $service->task['requires_photo'] = true;
            $_POST = ['answer_value'=>'retry photo'];
            $controller->markAsDoneTask(4);
            self::check($controller->data['task']['answer_value'] === 'retry photo', 'Photo error lost answer');
        }
        $_POST = [];
    }
}
