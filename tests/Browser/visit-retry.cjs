// Run from the repository root with Node.js, Playwright and PHP on PATH.
const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const {chromium} = require('playwright');
const strings = require('../../src/core/I18n/translations/page/pl/visit.json');

const html = execFileSync(process.env.PHP_BIN || 'php', ['-r', String.raw`
    require 'tests/bootstrap.php';
    $twig = new Twig\Environment(new Twig\Loader\FilesystemLoader('src/app/Views'));
    $twig->addExtension(new App\Consultant\core\Twig\AppExtension([]));
    echo $twig->render('visit/detail.twig', [
        'ROOT'=>'', 'csrf'=>'test',
        'translations'=>json_decode(file_get_contents('src/core/I18n/translations/page/pl/visit.json'), true),
        'visit'=>['id'=>8, 'status'=>'IN_PROGRESS', 'tasks'=>[[
            'id'=>4, 'name'=>'Colors', 'answer_type'=>'multi', 'is_mandatory'=>true,
            'answer_options'=>[['id'=>1,'label'=>'Red'], ['id'=>2,'label'=>'Blue']],
        ]]],
    ]);
`], {encoding:'utf8'});

(async () => {
    const browser = await chromium.launch({executablePath:process.env.CHROMIUM_BIN});
    try {
        const page = await browser.newPage({viewport:{width:375,height:720}, serviceWorkers:'block'});
        page.setDefaultTimeout(5000);
        const dialogs = [];
        const posts = [];
        let completed = false;
        page.on('dialog', async dialog => {
            dialogs.push(dialog.type());
            if (dialog.type() === 'beforeunload') await dialog.dismiss();
            else await dialog.accept();
        });
        await page.route('**/*', route => {
            const request = route.request();
            const url = new URL(request.url());
            if (url.host !== 'qa.test') return route.abort();
            if (request.method() === 'GET' && url.pathname === '/visits/8') {
                return route.fulfill({contentType:'text/html', body:completed ? '<p>Report</p>' : html});
            }
            if (request.method() !== 'POST') return route.abort();
            posts.push(request.postDataBuffer().toString());
            if (posts.length === 1) {
                return route.fulfill({status:422, json:{success:false, error:'ANSWER_REQUIRED'}});
            }
            completed = url.pathname.endsWith('/complete');
            return route.fulfill({json:{success:true, data:{id:8}}});
        });
        await page.goto('http://qa.test/visits/8');
        await page.locator('summary').click();
        const answer = page.locator('form[data-visit=answer]');
        await answer.locator('[name=note]').fill('retry me');
        await answer.locator('button').click();
        await answer.getByText(strings.validation.ANSWER_REQUIRED).waitFor();
        assert.equal(await answer.locator('[name=note]').inputValue(), 'retry me');
        await answer.getByLabel('Blue').check();
        await answer.locator('button').click();
        await page.locator('[data-answered="1"]').waitFor();
        await page.locator('[name=summary]').fill('My summary');
        await Promise.all([
            page.waitForEvent('dialog', dialog => dialog.type() === 'beforeunload'),
            page.getByRole('link', {name:strings.history}).click({noWaitAfter:true}),
        ]);
        assert.deepEqual(dialogs, ['beforeunload']);
        assert.equal(await page.locator('[name=summary]').inputValue(), 'My summary');
        await page.locator('form[data-visit=complete] button').click();
        await page.getByText('Report').waitFor();
        assert.deepEqual(dialogs, ['beforeunload', 'confirm']);
        assert.equal(posts.length, 3);
        assert.match(posts[2], /My summary/);
        console.log('Visit retry and summary protection: PASS');
    } finally {
        await browser.close();
    }
})();
