<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Kayıt Ol · SentinelLens</title>
</head>
<body>
    <h1>Kayıt Ol</h1>

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <label for="name">Ad Soyad</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus>

        <label for="email">E-posta</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required>

        <label for="password">Şifre</label>
        <input id="password" type="password" name="password" required>

        <label for="password_confirmation">Şifre (tekrar)</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required>

        <button type="submit">Kayıt Ol</button>
    </form>

    <p><a href="{{ route('login') }}">Zaten hesabın var mı? Giriş yap</a></p>
</body>
</html>
