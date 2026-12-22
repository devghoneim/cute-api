<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $register ? 'Create account' : 'Sign in' }} · Cute API</title>
@include('cute-api::style')
</head>
<body class="login-page">
<main class="login-panel">
    <span class="brand"><i>{ }</i> Cute API</span>
    <h1>{{ $register ? 'Create account' : 'Sign in' }}</h1>
    <p>{{ $register ? 'Your name will appear on comments, bug reports and completed endpoints.' : 'Sign in to your Cute API workspace.' }}</p>
    @if($error)<p role="alert">{{ $error }}</p>@endif
    <form method="post" action="{{ route($register ? 'cute-api.signup' : 'cute-api.authenticate') }}">
        @csrf
        @if($register)
        <label>Display name
            <input type="text" dir="auto" name="name" autocomplete="name" value="{{ $name }}" required maxlength="100" autofocus>
        </label>
        @endif
        <label>Email
            <input type="email" name="email" autocomplete="username" value="{{ $email }}" required maxlength="254" @if(!$register) autofocus @endif>
        </label>
        <label>Password
            <input type="password" name="password" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" required @if($register) minlength="15" @endif>
            @if($register)<small>At least 15 characters, up to 72 bytes.</small>@endif
        </label>
        <button type="submit" class="primary">{{ $register ? 'Create account' : 'Sign in' }}</button>
    </form>
    @if($register)
    <p>Already registered? <a href="{{ route('cute-api.login') }}">Sign in</a></p>
    @else
    <p>New here? <a href="{{ route('cute-api.register') }}">Create account</a></p>
    @endif
</main>
</body>
</html>
