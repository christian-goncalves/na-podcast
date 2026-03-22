<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Envio Manual YouTube</title>
    <style>
        :root {
            --bg: #f7f7f2;
            --card: #ffffff;
            --text: #1f2933;
            --muted: #52606d;
            --border: #d9e2ec;
            --accent: #0b6e4f;
            --accent-hover: #09543d;
            --success-bg: #e6f4ea;
            --success-text: #1e4620;
            --warning-bg: #fff4e5;
            --warning-text: #663c00;
            --error-bg: #fce8e6;
            --error-text: #7a1f1f;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Segoe UI", sans-serif;
            background: radial-gradient(circle at top right, #f0efe6, var(--bg));
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .card {
            width: 100%;
            max-width: 640px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
        }

        h1 {
            margin-top: 0;
            margin-bottom: 8px;
            font-size: 1.5rem;
        }

        p {
            margin-top: 0;
            color: var(--muted);
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        input[type="url"] {
            width: 100%;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 12px;
            font-size: 1rem;
        }

        button {
            margin-top: 14px;
            border: 0;
            background: var(--accent);
            color: #fff;
            border-radius: 10px;
            padding: 12px 18px;
            font-size: 1rem;
            cursor: pointer;
        }

        button:hover {
            background: var(--accent-hover);
        }

        .alert {
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 14px;
        }

        .alert.success {
            background: var(--success-bg);
            color: var(--success-text);
        }

        .alert.warning {
            background: var(--warning-bg);
            color: var(--warning-text);
        }

        .alert.error {
            background: var(--error-bg);
            color: var(--error-text);
        }

        .field-error {
            margin-top: 8px;
            color: var(--error-text);
            font-size: 0.95rem;
        }
    </style>
</head>
<body>
    <main class="card">
        <h1>Envio Manual YouTube para WhatsApp</h1>
        <p>Cole a URL de um video do YouTube para salvar e enviar ao grupo configurado.</p>

        @if(session('status_message'))
            <div class="alert {{ session('status_type', 'success') }}">
                {{ session('status_message') }}
            </div>
        @endif

        <form method="POST" action="{{ route('manual.youtube.store') }}">
            @csrf

            <label for="youtube_url">URL do YouTube</label>
            <input
                id="youtube_url"
                name="youtube_url"
                type="url"
                required
                placeholder="https://www.youtube.com/watch?v=dQw4w9WgXcQ"
                value="{{ old('youtube_url') }}"
            >

            @error('youtube_url')
                <div class="field-error">{{ $message }}</div>
            @enderror

            <button type="submit">Salvar e Enviar</button>
        </form>
    </main>
</body>
</html>