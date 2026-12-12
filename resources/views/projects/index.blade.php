<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Projelerim · SentinelLens</title>
</head>
<body>
    <h1>Projelerim</h1>

    @if (session('plainSecretKey'))
        <div role="alert">
            <p><strong>{{ session('createdProjectName') }}</strong> projesi oluşturuldu.</p>
            <p>Gizli anahtar: <code>{{ session('plainSecretKey') }}</code></p>
            <p>Bu anahtarı şimdi güvenli bir yere kaydet. Bir daha gösterilmeyecek.</p>
        </div>
    @endif

    <h2>Yeni proje</h2>

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('projects.store') }}">
        @csrf
        <label for="name">Proje adı</label>
        <input type="text" id="name" name="name" value="{{ old('name') }}" maxlength="100" required>
        <button type="submit">Proje Oluştur</button>
    </form>

    <h2>Mevcut projeler</h2>

    @if ($projects->isEmpty())
        <p>Henüz projen yok.</p>
    @else
        <ul>
            @foreach ($projects as $project)
                <li>
                    <strong>{{ $project->name }}</strong>
                    · Açık anahtar: <code>{{ $project->public_key }}</code>
                </li>
            @endforeach
        </ul>
    @endif
</body>
</html>
