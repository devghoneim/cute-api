<details class="console"><summary>Try it out</summary>
<form method="post" data-path="/{{ $row['uri'] }}" autocomplete="off"><fieldset disabled>
<p>Real request to this host. Use test data only. Cookies are omitted.</p>
<div class="bar">
<select aria-label="Method" name="methodName">@foreach($row['methods'] as $method)<option>{{ $method }}</option>@endforeach</select>
<code class="grow">/{{ $row['uri'] }}</code></div>
@foreach(explode('/', $row['uri']) as $segment)
@if(preg_match('/^\{(\w+)(\?)?\}$/',$segment,$matches))
<label>{{ $matches[1] }} <input data-param="{{ $matches[1] }}" @if(empty($matches[2])) required @endif></label>
@endif
@endforeach
<label>Query string<input name="query" placeholder="page=1"></label>
<label>Bearer token<input type="password" name="bearer" autocomplete="off" placeholder="Optional test token"></label>
<label>Headers · JSON<textarea name="headersJson" spellcheck="false">{{ json_encode((object)collect($row['headers'])->reject(fn($v,$k)=>strtolower($k)==='authorization')->map(fn($v,$k)=>strtolower($k)==='accept'?'application/json':'')->all(), JSON_PRETTY_PRINT) }}</textarea></label>
<label class="payload">Body · JSON<textarea name="payload" spellcheck="false">{}</textarea></label>
<button class="primary">Send request</button>
<pre hidden aria-live="polite"></pre>
</fieldset></form></details>
