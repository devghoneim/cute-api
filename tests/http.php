<?php

// Exercise the package routes with session cookies and Laravel's CSRF middleware.
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

$app->instance('env', 'local');
$app->instance('encrypter', new Illuminate\Encryption\Encrypter(random_bytes(32), 'AES-256-CBC'));
config(['session.lifetime'=>60, 'session.lottery'=>[0,100], 'session.expire_on_close'=>true]);
Route::middlewareGroup('web', [
    Illuminate\Cookie\Middleware\EncryptCookies::class,
    Illuminate\Session\Middleware\StartSession::class,
    class_exists(Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)
        ? Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class
        : Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
]);
$cookies = [];
$visit = function (string $url, string $method = 'GET', array $fields = []) use (&$cookies, $app) {
    session()->flush();
    Auth::forgetGuards();
    $req = Request::create($url, $method, $fields, $cookies);
    $app->instance('request', $req);
    $response = Route::dispatch($req);
    foreach ($response->headers->getCookies() as $cookie) {
        $cookies[$cookie->getName()] = $cookie->getValue();
    }
    return $response;
};
verify($visit('/cute-api?tab=customer')->isRedirect(route('cute-api.login')), 'HTTP guest to login');
$login = $visit('/cute-api/login');
preg_match('/name="_token" value="([^"]+)"/', $login->getContent(), $matches);
verify(!empty($matches[1]), 'Login form CSRF token');
$credentials = ['email'=>'sam@example.test','password'=>$password];
try {
    $visit('/cute-api/login', 'POST', $credentials);
    throw new Exception('Missing CSRF accepted');
} catch (Illuminate\Session\TokenMismatchException) {
    verify(true, 'Rejected login without CSRF');
}
$signedIn = $visit('/cute-api/login', 'POST', $credentials + ['_token'=>$matches[1]]);
verify($signedIn->isRedirect(route('cute-api.index',['tab'=>'customer'])), 'Login returns to requested tab');
$html = $visit('/cute-api?tab=customer')->getContent();
verify(str_contains($html, 'Done by') && str_contains($html, '<bdi>Sam</bdi>'), 'HTTP shared credit');
preg_match('/name="_token" value="([^"]+)"/', $html, $matches);
verify($visit('/cute-api/logout', 'POST', ['_token'=>$matches[1]])->isRedirect(route('cute-api.login')), 'HTTP sign out');
verify($visit('/cute-api')->isRedirect(route('cute-api.login')), 'HTTP session revoked');
$signup = $visit('/cute-api/register')->getContent();
preg_match('/name="_token" value="([^"]+)"/', $signup, $matches);
verify(str_contains($signup, 'autocomplete="new-password"') && !empty($matches[1]), 'Registration form');
$created = $visit('/cute-api/register', 'POST', [
    '_token'=>$matches[1], 'email'=>'dev@example.test', 'name'=>'محمد', 'password'=>$password,
]);
verify($created->isRedirect(route('cute-api.index')), 'Register directly from the browser');
$html = $visit('/cute-api?tab=customer')->getContent();
verify(str_contains($html, '<bdi>محمد</bdi>') && str_contains($html, 'Done by') && str_contains($html, 'Test comment')
    && str_contains($html, 'Test bug') && substr_count($html, '<bdi>Sam</bdi>') === 3,
    'New developer sees shared Done, comments and reports');
verify(!str_contains($html, '@example.test') && !str_contains($html, '<small>'.$notes->first()->created_at.'</small>'),
    'Feedback shows display names without email or timestamp');
