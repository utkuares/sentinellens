<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Giriş Yap · SentinelLens</title>
</head>
<body>
    <h1>Giriş Yap</h1>

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <label for="email">E-posta</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>

        <label for="password">Şifre</label>
        <input id="password" type="password" name="password" required>

        <label>
            <input type="checkbox" name="remember"> Beni hatırla
        </label>

        <button type="submit">Giriş Yap</button>
    </form>

    <p><a href="{{ route('register') }}">Hesabın yok mu? Kayıt ol</a></p>
</body>
</html>
