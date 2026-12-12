<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Projelerim · SentinelLens</title>
</head>
<body>
    <h1>Projelerim</h1>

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