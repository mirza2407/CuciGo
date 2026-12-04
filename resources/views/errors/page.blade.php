<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · CuciGo</title>
    <style>
        body { display: grid; min-height: 100vh; margin: 0; place-content: center; padding: 1.5rem; box-sizing: border-box;
            background: #f3f1e5; color: #26352a; font: 1rem/1.6 "Plus Jakarta Sans", system-ui, sans-serif; }
        main { max-width: 32rem; background: white; padding: 2rem; border: 1px solid #dedcd1; border-radius: 1rem; }
        h1 { line-height: 1.2; }
        a { display: inline-flex; align-items: center; min-height: 44px; color: #435540; font-weight: 700; }
        a:focus-visible { outline: 3px solid #546751; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <strong>CuciGo</strong>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <a href="{{ route('home') }}">Kembali ke CuciGo</a>
    </main>
</body>
</html>
