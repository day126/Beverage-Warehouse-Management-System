<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | Smart WMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans p-4">
    <div class="mx-auto mt-10 max-w-md rounded-2xl bg-white p-6 shadow">
        <h1 class="mb-4 text-2xl font-bold text-slate-900">Reset Password</h1>
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="mb-4">
                <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required
                    class="w-full rounded border px-3 py-2 @error('email') border-rose-500 @enderror">
                @error('email')
                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="mb-4">
                <label for="password" class="mb-1 block text-sm font-medium text-slate-700">Password Baru (min 12 karakter)</label>
                <input id="password" type="password" name="password" required
                    class="w-full rounded border px-3 py-2 @error('password') border-rose-500 @enderror">
                @error('password')
                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="mb-4">
                <label for="password_confirmation" class="mb-1 block text-sm font-medium text-slate-700">Konfirmasi Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required
                    class="w-full rounded border px-3 py-2">
            </div>
            <button type="submit" class="w-full rounded bg-emerald-800 py-2 text-white hover:bg-emerald-900">
                Reset Password
            </button>
        </form>
    </div>
</body>
</html>
