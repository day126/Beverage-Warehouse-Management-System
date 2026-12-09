<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | BevWMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[linear-gradient(135deg,#03045e_0%,#0077b6_100%)] font-sans p-4">
    <div class="mx-auto mt-10 max-w-md rounded-2xl bg-white p-8 shadow-xl">
        <h1 class="mb-4 text-2xl font-bold text-[#03045e]">Reset Password</h1>
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="mb-4">
                <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-[#03045e] focus:border-[#00b4d8] focus:outline-none @error('email') border-rose-500 @enderror">
                @error('email')
                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="mb-4">
                <label for="password" class="mb-1 block text-sm font-medium text-slate-700">Password Baru (min 12 karakter)</label>
                <input id="password" type="password" name="password" required
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-[#03045e] focus:border-[#00b4d8] focus:outline-none @error('password') border-rose-500 @enderror">
                @error('password')
                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="mb-4">
                <label for="password_confirmation" class="mb-1 block text-sm font-medium text-slate-700">Konfirmasi Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-[#03045e] focus:border-[#00b4d8] focus:outline-none">
            </div>
            <button type="submit" class="w-full rounded-xl bg-[#0077b6] py-2.5 font-semibold text-white hover:bg-[#00b4d8]">
                Reset Password
            </button>
        </form>
    </div>
</body>
</html>
