<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-swiss-text">Dashboard Teknisi</h1>
            <p class="text-sm text-swiss-muted mt-1">
                Halaman placeholder Dashboard Teknisi DigiFix (statistik kinerja dan Tiket &amp; Tugas akan dibangun pada tahap berikutnya).
            </p>
        </div>

        <div class="bg-swiss-surface border border-swiss-border rounded-2xl p-6">
            <p class="text-sm text-swiss-muted">
                Anda masuk sebagai <span class="font-semibold text-swiss-text">{{ Auth::user()->name }}</span> ({{ Auth::user()->role->label() }}).
            </p>
        </div>
    </div>
</x-app-layout>
