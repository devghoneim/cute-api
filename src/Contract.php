<?php

namespace CuteApi;

use Illuminate\Routing\Route;
use Illuminate\Support\Str;

final class Contract
{
    public function __construct(private ValidationReader $reader = new ValidationReader) {}

    public function describe(Route $route): ?array
    {
        $uri = $route->uri();
        $prefix = trim(config('cute-api.prefix'), '/');
        if (in_array($route->getControllerClass(), [Board::class, Account::class], true) ||
            ($prefix !== '' && $uri !== $prefix && !str_starts_with($uri, $prefix.'/'))) {
            return null;
        }
        $name = $route->getName();
        if ($name && str_starts_with($name, 'generated::')) {
            $name = null;
        }
        $methods = array_values(array_diff($route->methods(), ['HEAD'])) ?: ['HEAD'];
        $domain = $route->getDomain();
        $label = implode('|', $methods).' '.$domain.'/'.$uri;
        $key = $name ?: $label;
        $identity = ($name ? 'name:' : 'route:').$key;
        $doc = config('cute-api.contracts', [])[$key] ?? [];
        $path = $prefix === '' ? $uri : ltrim(substr($uri, strlen($prefix)), '/');
        $segments = array_values(array_filter(explode('/', $path), fn ($s) =>
            $s !== '' && !preg_match('/^(v\d+|\{.*\})$/i', $s)));
        $tabs = $doc['tabs'] ?? [];
        $nameParts = explode('.', $name ?? '');
        foreach (config('cute-api.tabs') as $slug => $tab) {
            if (in_array($segments[0] ?? '', $tab['match'], true)) {
                $tabs = $tabs ?: [$slug];
                array_shift($segments);
                break;
            }
        }
        if (!$tabs) {
            foreach (config('cute-api.tabs') as $slug => $tab) {
                if (array_intersect($tab['match'], $nameParts)) {
                    $tabs = [$slug];
                    break;
                }
            }
        }
        $tabs = $tabs ?: ['general'];
        $resource = $segments[0] ?? 'general';
        $auth = array_intersect(['auth','authentication','login','logout','register','password','forgot-password','reset-password','otp'], [$resource, ...$nameParts]);
        $group = $doc['group'] ?? ($auth ? 'Authentication' : Str::headline($resource));
        $title = $doc['title'] ?? ($name ? Str::headline(str_replace('.', ' ', $name)) : $label);
        $middleware = $route->middleware();
        $headers = array_replace(config('cute-api.headers', []), $doc['headers'] ?? []);
        [$fields, $source] = $this->reader->read($route);
        foreach ($headers as $header => $value) {
            $fields['header.'.$header] = $value;
        }
        foreach (['title','group','tabs','headers'] as $option) {
            unset($doc[$option]);
        }
        $fields = ['Endpoint' => $label, 'Middleware' => implode(', ', $middleware)] + $doc + $fields;
        ksort($fields);
        $snapshot = json_encode($fields, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $version = hash('sha256', $snapshot);
        return compact('key','identity','label','fields','source','version','snapshot','group','title','tabs','methods','uri','domain','headers');
    }

    public static function compare(array $fields, ?string $baseline): array
    {
        if ($baseline === null) {
            return ['New', [], false];
        }
        $old = json_decode($baseline, true, 512, JSON_THROW_ON_ERROR);
        $changes = [];
        $breaking = false;
        foreach (array_keys($fields + $old) as $field) {
            $before = $old[$field] ?? null;
            $after = $fields[$field] ?? null;
            if ($before === $after) {
                continue;
            }
            // Flag possible incompatibilities conservatively, including changed constraints.
            $risk = $field !== 'note' && ($before !== null ||
                (!str_starts_with($field, 'response.') &&
                 preg_match('/(^|\|)(required|present|accepted|filled|\[dynamic\])/', $after)));
            $breaking = $breaking || $risk;
            $changes[$field] = compact('before','after','risk');
        }
        return [$changes ? 'Updated' : 'Done', $changes, $breaking];
    }
}
