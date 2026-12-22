<?php

namespace CuteApi;

final class Export
{
    public function postman(string $title, array $rows): array
    {
        $groups = [];
        foreach ($rows as $row) {
            foreach ($row['methods'] as $method) {
                $headers = [];
                foreach ($row['headers'] as $name => $description) {
                    $headers[] = ['key' => $name, 'value' => strtolower($name) === 'accept' ? 'application/json' : '',
                        'description' => $description];
                }
                $url = '{{baseUrl}}/'.preg_replace('/\{(\w+)\??\}/', '{{$1}}', $row['uri']);
                $body = [];
                foreach ($row['fields'] as $field => $value) {
                    if (str_starts_with($field, 'request.')) {
                        $body[substr($field, 8)] = '';
                    }
                }
                $request = ['method' => $method, 'url' => $url, 'header' => $headers,
                    'description' => json_encode($row['fields'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)];
                if ($body && in_array($method, ['POST','PUT','PATCH','DELETE'])) {
                    $request['body'] = ['mode' => 'raw', 'raw' => json_encode($body, JSON_PRETTY_PRINT),
                        'options' => ['raw' => ['language' => 'json']]];
                }
                $groups[$row['group']][] = ['name' => $row['title'], 'request' => $request];
            }
        }
        $item = [];
        foreach ($groups as $name => $items) {
            $item[] = ['name' => (string) $name, 'item' => $items];
        }
        return ['info' => ['name' => $title, 'schema' => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json'],
            'variable' => [['key' => 'baseUrl', 'value' => request()->getSchemeAndHttpHost()]], 'item' => $item];
    }

    public function openapi(string $title, array $rows): array
    {
        $paths = [];
        foreach ($rows as $row) {
            $path = '/'.str_replace('?}', '}', $row['uri']);
            foreach ($row['methods'] as $method) {
                $verb = strtolower($method);
                if (isset($paths[$path][$verb])) {
                    abort(409, 'Duplicate path and method. Split domains into separate tabs.');
                }
                $params = [];
                preg_match_all('/\{(\w+)\}/', $path, $matches);
                foreach ($matches[1] as $name) {
                    $params[] = ['name' => $name, 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']];
                }
                foreach ($row['headers'] as $name => $description) {
                    if (!in_array(strtolower($name), ['accept','content-type','authorization'])) {
                        $params[] = ['name' => $name, 'in' => 'header', 'description' => $description,
                            'required' => in_array('required', explode('|', $description)), 'schema' => ['type' => 'string']];
                    }
                }
                $properties = $required = [];
                foreach ($row['fields'] as $field => $rules) {
                    if (!str_starts_with($field, 'request.')) {
                        continue;
                    }
                    $name = substr($field, 8);
                    $parts = explode('|', $rules);
                    $type = array_values(array_intersect(['integer','numeric','boolean','array','string'], $parts))[0] ?? 'string';
                    $schema = ['type' => $type === 'numeric' ? 'number' : $type, 'description' => $rules];
                    if ($type === 'array') {
                        $schema['items'] = (object) [];
                    }
                    $isRequired = in_array('required', $parts, true);
                    if (in_array($verb, ['get','head','options'])) {
                        $params[] = ['name' => $name, 'in' => 'query', 'required' => $isRequired, 'schema' => $schema];
                    } else {
                        $properties[$name] = $schema;
                        if ($isRequired) {
                            $required[] = $name;
                        }
                    }
                }
                $op = ['summary' => $row['title'], 'tags' => [$row['group']], 'parameters' => $params,
                    'x-cute-contract' => $row['fields'], 'responses' => ['default' => ['description' => 'API response']]];
                if ($properties) {
                    $body = ['type' => 'object', 'properties' => (object) $properties];
                    if ($required) {
                        $body['required'] = $required;
                    }
                    $op['requestBody'] = ['required' => (bool) $required, 'content' => ['application/json' => ['schema' => $body]]];
                }
                $paths[$path][$verb] = $op;
            }
        }
        return ['openapi' => '3.0.3', 'info' => ['title' => $title, 'version' => '1.0.0'], 'paths' => (object) $paths];
    }
}
