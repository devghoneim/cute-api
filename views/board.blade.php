<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $tabs[$tab]['title'] }} · Cute API</title>
@include('cute-api::style')
</head>
<body>
<header><div class="wrap bar"><strong><i>{ }</i> Cute API</strong><small>Developer workspace</small>
<span class="grow"></span><span class="env">{{ app()->environment() }}</span>
<span class="account"><bdi>{{ $member->name }}</bdi></span>
<form method="post" action="{{ route('cute-api.logout') }}">@csrf
<button class="signout">Sign out</button></form></div></header>
<main class="wrap">
<nav class="bar">
@foreach($tabs as $slug => $section)
<a class="{{ $slug === $tab ? 'active' : '' }}" href="{{ route('cute-api.index',['tab'=>$slug]) }}">{{ $section['title'] }} <small>{{ $counts[$slug] }}</small></a>
@endforeach
</nav>
<div class="bar intro"><h1>{{ $tabs[$tab]['title'] }}</h1><span class="grow"></span>
@foreach(['postman'=>'Postman','openapi'=>'OpenAPI'] as $format => $title)
<a class="button" href="{{ route('cute-api.export',compact('tab','format')) }}">↓ {{ $title }}</a>
@endforeach</div>
@if($conflicts)
<aside class="note" role="alert">
    <strong>Duplicate route name</strong>
    @foreach($conflicts as $key => $paths)
        <p><code>{{ $key }}</code></p>
        @foreach($paths as $path)
            <div><code>{{ $path }}</code></div>
        @endforeach
    @endforeach
    <p>Give each route a unique name and refresh. Done and discussion are paused only for these routes. Saved history is preserved.</p>
</aside>
@endif
@php
    $groups = collect($rows)->groupBy('group', true)->sortKeys();
    $states = collect($rows)->countBy('status');
    $bugCount = $feedback->filter(fn($notes) => $notes->where('kind','bug')->whereNull('resolved_at')->isNotEmpty())->count();
    $countsByFilter = ['' => count($rows), 'New' => $states->get('New',0), 'Updated' => $states->get('Updated',0),
        'Done' => $states->get('Done',0), 'breaking' => collect($rows)->where('breaking',true)->count(), 'bugs' => $bugCount];
@endphp
<div class="controls">
<div class="bar filters">
<input class="grow" type="search" id="search" placeholder="Search endpoints, paths or fields   /" aria-label="Search endpoints" aria-keyshortcuts="/">
<select id="group" aria-label="Filter by group"><option value="">All groups</option>
@foreach($groups as $group => $items)
<option value="{{ $group }}">{{ $group }}</option>
@endforeach
</select></div>
<div class="bar chips" role="group" aria-label="Filter endpoints">
@foreach([''=>'All','New'=>'New','Updated'=>'Updated','Done'=>'Done','breaking'=>'Breaking risk','bugs'=>'With open bugs'] as $filter => $caption)
<button type="button" data-filter="{{ $filter }}" aria-pressed="{{ $filter === '' ? 'true' : 'false' }}">{{ $caption }} <span>{{ $countsByFilter[$filter] }}</span></button>
@endforeach
</div></div>
@foreach($groups as $group => $items)
<section data-group="{{ $group }}">
<h2>{{ $group }} <small>{{ count($items) }}</small></h2>
@foreach($items as $id => $row)
@php
    $notes = $feedback->get($id, collect());
    $open = $notes->where('kind','bug')->whereNull('resolved_at')->count();
@endphp
<details id="ep-{{ $id }}" data-status="{{ $row['status'] }}" data-breaking="{{ (int)$row['breaking'] }}" data-bugs="{{ $open }}">
<summary>
<span class="verb {{ $row['methods'][0] }}">{{ implode('|',$row['methods']) }}</span>
<span class="grow name">{{ $row['title'] }}<code>{{ $row['domain'] }}/{{ $row['uri'] }}</code></span>
@if($open)<span class="badge risk">{{ $open }} open bugs</span>@endif
@if($row['breaking'])<span class="badge risk">Potential breaking change</span>@endif
<span class="badge {{ $row['conflict'] ? 'risk' : $row['status'] }}">{{ $row['status'] }}</span></summary>
<article>
<div class="bar"><code class="grow">{{ $row['key'] }}</code>
<button type="button" data-copy-link="{{ route('cute-api.index',['tab'=>$tab]) }}#ep-{{ $id }}">Copy link</button>
@if(!$row['conflict'] && $row['status'] !== 'Done')
<form method="post" action="{{ route('cute-api.done') }}">@include('cute-api::target')
<button class="primary">Mark as Done</button></form>
@endif</div>
@if($row['doneAt'])
<p class="credit">{{ $row['status'] === 'Done' ? 'Done by' : 'Previous version done by' }}
<strong><bdi>{{ $row['doneBy'] }}</bdi></strong> &middot; {{ $row['doneAt'] }} {{ config('app.timezone', 'UTC') }}</p>
@endif
@if($row['status'] === 'Updated')
<h3>Changes since Done</h3>
@foreach($row['changes'] as $field => $change)
<div class="line"><code>{{ $field }}</code><div>
@if($change['before'] !== null)<del>{{ $change['before'] }}</del> → @endif
<ins>{{ $change['after'] ?? 'Removed' }}</ins>
@if($change['risk'])<span class="badge risk">Review</span>@endif</div></div>
@endforeach
@endif
@if(!empty($row['fields']['note']))<p dir="auto">{{ $row['fields']['note'] }}</p>@endif
<h3>Middleware</h3><code>{{ $row['fields']['Middleware'] ?: 'None declared' }}</code>
@foreach(['header.'=>'Headers','request.'=>'Validation','response.'=>'Response'] as $prefix => $heading)
<h3>{{ $heading }} @if($prefix==='request.')<small>{{ $row['source'] }}</small>@endif</h3>
@forelse(collect($row['fields'])->filter(fn($v,$k)=>str_starts_with($k,$prefix)) as $field => $value)
<div class="line"><code>{{ substr($field,strlen($prefix)) }}</code><code>{{ $value }}</code></div>
@empty
<small>No documented fields</small>
@endforelse
@endforeach
@if(!$row['domain'] || $row['domain'] === request()->getHost())
@include('cute-api::try')
@else
<p>Try it out is available on the endpoint’s own host.</p>
@endif
@if(!$row['conflict'])
<h3>Discussion · {{ count($notes) }}</h3>
@foreach($notes as $note)
<div class="note"><div class="bar">
<strong><bdi>{{ $note->author }}</bdi></strong>
@if($note->version !== $row['version'])<small>Earlier version</small>@endif
@if($note->kind === 'bug')
<span class="badge {{ $note->resolved_at ? 'Done' : 'risk' }}">{{ $note->resolved_at ? 'Resolved' : 'Bug' }}</span>
@if(!$note->resolved_at)
<form method="post" action="{{ route('cute-api.resolve') }}">@include('cute-api::target')
<button name="bug" value="{{ $note->id }}">Resolve</button></form>
@endif
@endif
</div><p dir="auto">{{ $note->body }}</p></div>
@endforeach
<form method="post" action="{{ route('cute-api.feedback') }}">@include('cute-api::target')
<textarea name="body" dir="auto" required maxlength="4000" placeholder="Add a comment or describe a bug. Leave out credentials and personal data." aria-label="Comment or bug"></textarea>
<div class="bar"><button name="kind" value="comment">Comment</button><button name="kind" value="bug">Report bug</button></div></form>
@endif
</article>
</details>
@endforeach
</section>
@endforeach
<p id="empty" hidden>No matching endpoints in this tab.</p>
</main>
@include('cute-api::script')
</body></html>
