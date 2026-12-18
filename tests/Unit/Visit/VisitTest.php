<?php
namespace Tests\Unit\Visit;

use App\Consultant\app\Http\Controllers\Visit\VisitController;
use App\Consultant\core\Http\ApiClient;
use App\Consultant\core\Twig\AppExtension;
use RuntimeException;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class VisitTest
{
    private static function check(bool $ok, string $reason): void
    {
        if (!$ok) throw new RuntimeException($reason);
    }

    public static function run(): void
    {
        $root = dirname(__DIR__, 3);
        $api = new class extends ApiClient {
            public array $calls = [];
            public ?string $failure = null;
            public function __construct() {}
            public function post(string $endpoint, array $data): array
            {
                $this->calls[] = [$endpoint, $data];
                return ['success'=>true, 'data'=>['id'=>8]];
            }
            public function postMultipart(string $endpoint, array $fields, array $files = []): array
            {
                if ($this->failure !== null) {
                    return ['success'=>false, 'description'=>$this->failure, 'code'=>422];
                }
                return $this->post($endpoint, $fields);
            }
        };
        $controller = new VisitController($api);
        $_POST = [];
        self::check($controller->create()->getStatusCode() === 403 && !$api->calls, 'Missing CSRF accepted');
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $_SESSION['visit_csrf'] = 'test';
        $_POST = ['_csrf'=>'test','shop_id'=>'2','checklist_id'=>'3'];
        $controller->create();
        $controller->transition(8, 'start');
        $_POST['answer_value'] = ['1','2'];
        $controller->answer(8, 4);
        $controller->transition(8, 'complete');
        self::check($api->calls[0] === ['/consultant/visits', ['shop_id'=>2, 'checklist_id'=>3]], 'Wrong visit context');
        self::check($api->calls[1][0] === '/consultant/visits/8/start', 'Start');
        self::check($api->calls[2][0] === '/consultant/tasks/4/mark-as-done' && $api->calls[2][1]['visit_id'] === 8 &&
            $api->calls[2][1]['answer_value'] === '["1","2"]', 'Multi payload');
        self::check($api->calls[3][0] === '/consultant/visits/8/complete', 'Complete');
        unset($_POST['answer_value']);
        $api->failure = 'ANSWER_REQUIRED';
        $error = $controller->answer(8, 4);
        self::check($error->getStatusCode() === 422 &&
            json_decode($error->getContent(), true)['error'] === 'ANSWER_REQUIRED', 'Missing answer hint');
        $api->failure = 'private server details';
        self::check(!str_contains($controller->answer(8, 4)->getContent(), $api->failure), 'Internal details exposed');
        $_POST = [];

        $twig = new Environment(new FilesystemLoader($root . '/src/app/Views'));
        $twig->addExtension(new AppExtension([]));
        $tasks = [];
        foreach (['number'=>25,'percent'=>50,'yes_no'=>false,'state'=>'NA','rating'=>4,'choice'=>1,'multi'=>[1,2],'text'=>'<unsafe>','none'=>null] as $kind=>$value) {
            $tasks[] = [
                'id'=>count($tasks)+1, 'name'=>$kind, 'answer_type'=>$kind, 'photo_mode'=>'optional',
                'answer_options'=>[['id'=>1,'label'=>'Red'],['id'=>2,'label'=>'Black']],
                'answer_min'=>15,'answer_max'=>20,'completion'=>['answer_value'=>$value],
            ];
        }
        foreach (['pl','fr','nl','it','en'] as $lang) {
            $page = "$root/src/core/I18n/translations/page/$lang";
            $strings = json_decode(file_get_contents("$page/visit.json"), true, flags: JSON_THROW_ON_ERROR);
            self::check(!empty($strings['validation']['ANSWER_REQUIRED']), "Missing answer hint for $lang");
            $ctx = ['ROOT'=>'', 'csrf'=>'test', 'translations'=>$strings, 'visit'=>['id'=>8, 'tasks'=>$tasks, 'status'=>'IN_PROGRESS']];
            $twig->render('visit/index.twig', $ctx);
            $html = $twig->render('visit/detail.twig', $ctx);
            self::check(str_contains($html, 'name="answer_value[]"') && str_contains($html, 'value="25"') && str_contains($html, 'name="photo"'), 'Missing controls');
            $ctx['visit']['status'] = 'COMPLETED';
            $html = $twig->render('visit/detail.twig', $ctx);
            self::check(!str_contains($html, 'name="answer_value') && str_contains($html, 'Black') && !str_contains($html, '<unsafe>'), 'Read only report');
        }
    }
}
