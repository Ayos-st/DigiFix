<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-swiss-text">Dashboard Admin</h1>
            <p class="text-sm text-swiss-muted mt-1">
                Halaman placeholder Dashboard Admin DigiFix (ringkasan operasional &amp; metrik akan dibangun pada tahap berikutnya).
            </p>
        </div>

        <div class="bg-swiss-surface border border-swiss-border rounded-2xl p-6">
            <p class="text-sm text-swiss-muted">
                Anda masuk sebagai <span class="font-semibold text-swiss-text">{{ Auth::user()->name }}</span> ({{ Auth::user()->role->label() }}).
                Gunakan menu <a href="{{ route('admin.employees.index') }}" class="text-swiss-primary font-semibold hover:underline">Karyawan &amp; Divisi</a>
                atau <a href="{{ route('admin.master-data.index') }}" class="text-swiss-primary font-semibold hover:underline">Kategori &amp; Lokasi</a> di sidebar untuk mengelola master data.
            </p>
        </div>
    </div>
</x-app-layout>
