<?php

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use CuteApi\Member;
use CuteApi\Account;
use Illuminate\Http\Request;
use CuteApi\Board;
use CuteApi\CuteApiServiceProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;

require $argv[1] ?? __DIR__.'/../vendor/autoload.php';
foreach (glob(__DIR__.'/../src/*.php') as $file) {
    require_once $file;
}

class OrderInput extends Illuminate\Foundation\Http\FormRequest
{
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1'],
            'locale' => 'nullable|string',
            'item' => [throw new LogicException('Do not execute dynamic rules')],
        ];
    }
}
class OrdersController
{
    public function store(OrderInput $request) {}
}

function verify(bool $ok, string $message): void
{
    if (!$ok) {
        throw new Exception($message);
    }
    echo "OK $message\n";
}

function rejects(int $status, callable $fn): void
{
    try {
        $fn();
    } catch (HttpException $ex) {
        verify($status === $ex->getStatusCode(), "HTTP $status");
        return;
    }
    throw new Exception("Expected $status");
}

$app = new Application(dirname(__DIR__));
Facade::setFacadeApplication($app);
$app->instance('env', $argv[2] ?? 'testing');
$app->instance('config', new Illuminate\Config\Repository([
    'database.default' => 'test',
    'database.connections' => ['test'=>['driver'=>'sqlite','database'=>':memory:']],
    'view.paths' => [], 'view.compiled' => sys_get_temp_dir(),
    'session' => ['driver'=>'array','cookie'=>'test_session','path'=>'/','domain'=>null,'secure'=>false],
    'app.key' => bin2hex(random_bytes(16)),
    'hashing' => ['driver'=>'bcrypt','bcrypt'=>['rounds'=>4]],
    'cache' => ['default'=>'array','stores'=>['array'=>['driver'=>'array']]],
]));
$app->instance('request', Request::create('/cute-api'));
foreach (['Filesystem\Filesystem','Database\Database','Auth\Auth','View\View','Session\Session','Hashing\Hash','Cookie\Cookie','Cache\Cache'] as $provider) {
    $app->register("Illuminate\\{$provider}ServiceProvider");
}
config(['cute-api'=>['enabled'=>true]]);
$app->register(CuteApiServiceProvider::class);
$app->boot();
Route::getRoutes()->refreshNameLookups();
$board = new Board;
if ($app->environment('production')) {
    verify(!Route::has('cute-api.index') && !Route::has('cute-api.login') && !Route::has('cute-api.register'), 'No production routes');
    rejects(404, fn () => $board->index(request()));
    exit;
}
foreach (glob(__DIR__.'/../migrations/*.php') as $file) {
    if (str_contains($file, '000003')) {
        $legacyId = hash('sha256', 'name:profile');
        Illuminate\Support\Facades\DB::table('cute_api_baselines')->insert(['id'=>$legacyId, 'snapshot'=>'{}']);
    }
    (require $file)->up();
}
$legacy = Illuminate\Support\Facades\DB::table('cute_api_baselines')->find($legacyId);
verify($legacy->snapshot === '{}' && $legacy->done_by === null && $legacy->done_at === null, 'Legacy baseline preserved');
$account = new Account;
function signUp(string $name, string $email, string $password)
{
    global $account;
    return $account->register(Request::create('/cute-api/register', 'POST', compact('name','email','password')));
}
function signIn(string $email, string $password)
{
    global $account;
    $request = Request::create('/cute-api/login', 'POST', compact('email', 'password'));
    return $account->login($request);
}
session()->start();
session()->put('host-marker', 'untouched');
verify($board->index(request())->getTargetUrl() === route('cute-api.login'), 'Guest redirected');
verify(str_contains($account->form()->getContent(), 'autocomplete="current-password"'), 'Login form');
rejects(401, fn () => $board->export(request(), 'postman'));
rejects(401, fn () => $board->done(request()));
rejects(401, fn () => $board->resolve(request()));
rejects(401, fn () => $board->feedback(request()));
$password = bin2hex(random_bytes(12));
verify(signUp(' ', 'a@example.test', $password)->status() === 422, 'Name required');
verify(signUp('Ada', 'bad', $password)->status() === 422, 'Invalid email');
verify(signUp('Ada', 'a@example.test', 'short')->status() === 422, 'Invalid password');
foreach (['Ada','Sam'] as $name) {
    $guestId = session()->getId();
    verify(signUp($name, "$name@example.test", $password)->isRedirect() && Member::current()->name === $name
        && session()->getId() !== $guestId, "Self-registration and automatic login for $name");
    $account->logout();
}
verify(signUp('Duplicate', 'ADA@example.test', $password)->status() === 422 && Member::count() === 2
    && Member::current() === null, 'Duplicate registration rejected');
verify(Hash::check($password, Member::first()->password), 'Password hashed');
for ($i=0; $i<5; $i++) {
    verify(signIn('unknown@example.test', $password)->status() === 422, 'Invalid credentials rejected');
}
verify(signIn('unknown@example.test', $password)->status() === 429, 'Login throttled');
verify(signIn('ada@example.test', 'incorrect')->status() === 422, 'Wrong password rejected');
$guestSession = session()->getId();
verify(signIn('ADA@example.test', $password)->isRedirect() && session()->getId() !== $guestSession, 'Login rotates session');
Auth::forgetGuards();
verify(Member::current()->name === 'Ada', 'Session restored');
Route::post('api/v1/customer/orders/{order}', [OrdersController::class, 'store'])->name('customer.orders.store');
Route::get('api/driver/login', fn()=>null)->name('driver.auth.login');
Route::get('api/profile', fn()=>null);
Route::get('internal', fn()=>null);
Route::getRoutes()->refreshNameLookups();
$key = 'customer.orders.store';
$doc = ['title'=>'Create order', 'headers'=>['X-Locale'=>'optional|string'], 'tabs'=>['customer','web']];
config(['cute-api.contracts'=>[$key=>$doc]]);

function page(string $tab): array
{
    global $board;
    $page = $board->index(Request::create('/', 'GET', compact('tab')));
    return $page->original->getData();
}
function state(string $tab, string $expected): Request
{
    $rows = page($tab)['rows'];
    $row = reset($rows);
    verify(count($rows) === 1 && $row['status'] === $expected, "$tab $expected");
    return Request::create('/', 'POST', ['tab'=>$tab,'id'=>array_key_first($rows),'version'=>$row['version']]);
}
verify(Route::has('cute-api.index'), 'Board registered');
verify($board->index(request())->original->getData()['tab'] === 'web', 'Start on first populated tab');
verify(page('dashboard')['counts'] === ['dashboard'=>0,'web'=>1,'customer'=>1,'driver'=>1,'general'=>1], 'Tab counts');
verify(array_values(page('driver')['rows'])[0]['group']==='Authentication', 'Auth group');
$row = array_values(page('customer')['rows'])[0];
verify($row['title']==='Create order' && $row['group']==='Orders', 'Title and group');
verify($row['fields']['request.quantity']==='required|integer|min:1' && $row['fields']['request.item']==='[dynamic]', 'FormRequest literals and dynamic marker');
$first = state('customer','New');
$board->done($first);
state('customer','Done');
$account->logout();
verify(Member::current() === null && session('host-marker') === 'untouched', 'Package-only logout');
signIn('sam@example.test', $password);
$board->done(state('customer','Done'));
$credit = array_values(page('customer')['rows'])[0];
verify($credit['doneBy'] === 'Ada' && $credit['doneAt'] !== null, 'Shared status, first credit preserved');
state('web','New');
config(['cute-api.contracts'=>[$key=>$doc+['request.address'=>'required|string','response.total'=>'numeric']]]);
rejects(409, fn () => $board->done($first));
$changed = state('customer','Updated');
$row = array_values(page('customer')['rows'])[0];
verify($row['breaking'] && !$row['changes']['response.total']['risk'], 'Breaking classification');
$board->feedback((clone $changed)->merge(['body'=>'Test comment','kind'=>'comment','author'=>'Wrong name']));
$board->feedback((clone $changed)->merge(['body'=>'Test bug','kind'=>'bug']));
$notes = page('customer')['feedback']->first();
verify(count($notes)===2 && page('web')['feedback']->isEmpty(), 'Feedback isolation');
verify($notes->first()->author==='Sam' && $notes->first()->author_id===Member::current()->id, 'Signed comment');
rejects(404, fn () => $board->resolve(state('web','New')->merge(['bug'=>$notes->last()->id])));
$board->resolve((clone $changed)->merge(['bug'=>$notes->last()->id]));
verify(page('customer')['feedback']->first()->last()->resolved_at !== null, 'Resolve bug');
$board->done($changed);
state('customer','Done');
verify(array_values(page('customer')['rows'])[0]['doneBy'] === 'Sam', 'Credit updated on changed contract');
$spec = $board->export($changed,'openapi')->getData(true);
$op = $spec['paths']['/api/v1/customer/orders/{order}']['post'];
verify($op['requestBody']['content']['application/json']['schema']['required']===['address','quantity'], 'OpenAPI required fields');
$postman = $board->export($changed,'postman')->getData(true);
verify($postman['item'][0]['item'][0]['request']['url']==='{{baseUrl}}/api/v1/customer/orders/{{order}}', 'Postman path');
rejects(422, fn () => $board->feedback((clone $changed)->merge(['body'=>' ','kind'=>'bug'])));
rejects(404, fn () => page('invalid'));
$account->logout();
require __DIR__.'/http.php';
Route::get('api/dashboard/orders', fn () => [])->name('dashboard.orders.index');
$original = state('dashboard', 'New');
$board->done($original);
$board->feedback((clone $original)->merge(['body'=>'Original discussion','kind'=>'comment']));
$testRoute = Route::get('api/dashboard/test', fn () => [])->name('dashboard.orders.index');
Route::get('api/dashboard/other', fn () => [])->name('dashboard.other');
$dashboard = Request::create('/', 'GET', ['tab'=>'dashboard']);
$response = $board->index($dashboard);
$conflicted = $response->original->getData()['rows'];
verify($response->status() === 200 && str_contains($response->getContent(), 'Duplicate route name')
    && str_contains($response->getContent(), 'dashboard.orders.index')
    && str_contains($response->getContent(), '/api/dashboard/test')
    && str_contains($response->getContent(), '/api/dashboard/orders'), 'Duplicate route warning with both paths');
verify(array_column($conflicted,'status') === ['Conflict','Conflict','New']
    && !str_contains($response->getContent(), 'Original discussion'), 'Ambiguous history is isolated');
foreach ($conflicted as $id => $row) {
    $post = Request::create('/', 'POST', ['tab'=>'dashboard','id'=>$id,'version'=>$row['version']]);
    if ($row['conflict']) {
        rejects(409, fn () => $board->done($post));
        rejects(409, fn () => $board->feedback($post));
    } else {
        $board->done($post);
    }
}
$testRoute->setAction(array_replace($testRoute->getAction(), ['as'=>'dashboard.test.index']));
Route::getRoutes()->refreshNameLookups();
$fixed = page('dashboard');
verify(!$fixed['conflicts'] && array_column($fixed['rows'],'status') === ['Done','New','Done']
    && $fixed['feedback']->get($original->input('id'))->first()->body === 'Original discussion',
    'Renaming the test route restores Done and feedback, showing the added route as New');
config(['cute-api.enabled'=>false]);
rejects(404, fn () => page('customer'));
rejects(404, fn () => $account->form());
rejects(404, fn () => $account->registrationForm());
foreach (array_reverse(glob(__DIR__.'/../migrations/*.php')) as $file) {
    (require $file)->down();
}
verify(!Illuminate\Support\Facades\Schema::hasTable('cute_api_users'), 'In-memory migration rollback');
