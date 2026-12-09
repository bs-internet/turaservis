{{-- Bilgi sayfasının yedeği: Inertia sayfası çizilemezse (ör. derlenmiş dosyalar eksik) kullanılır. --}}
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f4f4f5; font: 15px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; color: #18181b; }
        .card { max-width: 420px; margin: 24px; padding: 32px; background: #fff; border: 1px solid #e4e4e7; border-radius: 12px; text-align: center; }
        h1 { margin: 0 0 8px; font-size: 18px; }
        p { margin: 0 0 20px; color: #52525b; font-size: 14px; }
        a { display: inline-block; padding: 8px 16px; border-radius: 8px; background: #18181b; color: #fff; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>
    <div class="card">
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <a href="{{ $home['url'] }}">{{ $home['label'] }}</a>
    </div>
</body>
</html>
