<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-swiss-text">Tiket Saya</h1>
            <p class="text-sm text-swiss-muted mt-1">
                Halaman placeholder Tiket Saya Pelapor DigiFix (daftar tiket &amp; modal Buat Laporan Baru akan dibangun pada Tahap 4).
            </p>
        </div>

        <div class="bg-swiss-surface border border-swiss-border rounded-2xl p-6">
            <p class="text-sm text-swiss-muted">
                Anda masuk sebagai <span class="font-semibold text-swiss-text">{{ Auth::user()->name }}</span> ({{ Auth::user()->role->label() }}).
            </p>
        </div>
    </div>
</x-app-layout>
