<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div class="mb-5">
        <h2 class="text-lg font-bold text-swiss-text">Masuk ke Akun Anda</h2>
        <p class="text-xs text-swiss-muted mt-1">Gunakan email perusahaan dan kata sandi yang diberikan oleh Admin.</p>
    </div>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" value="Email Perusahaan" class="text-swiss-text" />
            <x-text-input id="email" class="block mt-1 w-full border-swiss-border focus:border-swiss-primary focus:ring-swiss-primary rounded-lg" type="email" name="email" :value="old('email')" placeholder="nama@digision.id" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" value="Kata Sandi" class="text-swiss-text" />

            <x-text-input id="password" class="block mt-1 w-full border-swiss-border focus:border-swiss-primary focus:ring-swiss-primary rounded-lg"
                            type="password"
                            name="password"
                            placeholder="Masukkan kata sandi"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me & Forgot Password -->
        <div class="flex items-center justify-between mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-swiss-border text-swiss-primary focus:ring-swiss-primary" name="remember">
                <span class="ms-2 text-sm text-swiss-muted">Ingat sesi saya</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-xs text-swiss-muted hover:text-swiss-primary underline rounded-md" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </a>
            @endif
        </div>

        <div class="mt-5">
            <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-2.5 bg-swiss-primary border border-transparent rounded-lg font-semibold text-sm text-white hover:bg-swiss-primary/90 focus:outline-none focus:ring-2 focus:ring-swiss-primary focus:ring-offset-2 transition">
                Masuk ke Sistem
            </button>
        </div>

        <p class="mt-5 pt-4 border-t border-swiss-border/60 text-center text-xs text-swiss-muted">
            Belum memiliki akun? Hubungi Admin Operasional untuk pembuatan akun karyawan.
        </p>
    </form>
</x-guest-layout>
