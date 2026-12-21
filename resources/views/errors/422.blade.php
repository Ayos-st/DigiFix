<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Permintaan Tidak Dapat Diproses — DigiFix</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-swiss-bg text-swiss-text min-h-screen flex items-center justify-center p-6">
        <div class="w-full max-w-md bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4 text-center">
            <div class="mx-auto w-12 h-12 rounded-full bg-priority-high-bg text-priority-high-text flex items-center justify-center font-bold text-lg">
                422
            </div>
            <h1 class="text-lg font-bold text-swiss-text">Permintaan Tidak Dapat Diproses</h1>
            <p class="text-sm text-swiss-muted">
                {{ $exception->getMessage() ?: 'Data yang dikirim belum memenuhi syarat proses.' }}
            </p>
            <div class="pt-2">
                <a
                    href="{{ url()->previous() !== url()->current() ? url()->previous() : route('dashboard') }}"
                    class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90 transition"
                >
                    Kembali
                </a>
            </div>
        </div>
    </body>
</html>
