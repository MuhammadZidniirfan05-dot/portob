<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid gap-4 md:grid-cols-2">
            <x-filament::section>
                <x-slot name="heading">Status Konfigurasi Meta App</x-slot>
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            OAuth 2.0 Meta untuk Facebook Page &amp; Instagram Business.
                        </p>
                        <p class="mt-1 text-xs text-gray-500">
                            Callback URI: <code>{{ route('meta.oauth.callback') }}</code>
                        </p>
                    </div>
                    <x-filament::badge :color="$this->isMetaConfigured ? 'success' : 'warning'">
                        {{ $this->isMetaConfigured ? 'Siap' : 'Belum Diisi (.env)' }}
                    </x-filament::badge>
                </div>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">Status Gemini AI Caption</x-slot>
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Generator caption otomatis di modul Kerja Konkrit.
                        </p>
                        <p class="mt-1 text-xs text-gray-500">
                            Jika API key belum diisi, sistem otomatis memakai fallback generator internal.
                        </p>
                    </div>
                    <x-filament::badge :color="$this->isGeminiConfigured ? 'success' : 'info'">
                        {{ $this->isGeminiConfigured ? 'Gemini Aktif' : 'Mode Fallback' }}
                    </x-filament::badge>
                </div>
            </x-filament::section>
        </div>

        <x-filament::section>
            <x-slot name="heading">Panduan Penautan Mandiri (Privasi Terjaga)</x-slot>
            <x-slot name="description">
                Anda tidak perlu memberikan email atau password Facebook/Instagram kepada siapa pun. Proses login dilakukan langsung di halaman resmi Meta (OAuth 2.0).
            </x-slot>
            <ol class="list-decimal list-inside space-y-1.5 text-sm text-gray-700 dark:text-gray-300">
                <li>Pastikan akun Instagram sudah diubah ke <strong>Akun Profesional (Bisnis/Kreator)</strong> dan tertaut ke <strong>Facebook Page</strong> Anda.</li>
                <li>Klik tombol <strong>Hubungkan Facebook &amp; Instagram</strong> di pojok kanan atas dari perangkat Anda sendiri.</li>
                <li>Login di halaman resmi <strong>facebook.com</strong>, pilih Facebook Page &amp; Instagram yang ingin digunakan, lalu klik <strong>Izinkan</strong>.</li>
            </ol>
            <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                Sistem hanya menyimpan <em>Access Token</em> terenkripsi (bukan kata sandi) dan Anda dapat memutus koneksi kapan saja lewat tombol <strong>Putuskan</strong> di bawah atau dari pengaturan <em>Business Integrations</em> Facebook.
            </p>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Akun Media Sosial Tertaut</x-slot>
            <x-slot name="description">
                Token akses disimpan terenkripsi di database. Klik "Hubungkan Facebook &amp; Instagram" di kanan atas untuk menautkan atau memperbarui token.
            </x-slot>

            @if ($this->accounts->isEmpty())
                <div class="rounded-lg border border-dashed border-gray-300 dark:border-gray-700 p-8 text-center">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-200">
                        Belum ada akun Facebook Page atau Instagram Business yang ditautkan.
                    </p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Setelah Meta App, Facebook Page, dan Instagram Business siap, klik tombol "Hubungkan Facebook &amp; Instagram".
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm divide-y divide-gray-200 dark:divide-gray-700">
                        <thead>
                            <tr class="text-xs uppercase text-gray-500 dark:text-gray-400">
                                <th class="py-3 pr-4">Platform</th>
                                <th class="py-3 pr-4">Nama Akun</th>
                                <th class="py-3 pr-4">External ID</th>
                                <th class="py-3 pr-4">Masa Berlaku Token</th>
                                <th class="py-3 pr-4">Status</th>
                                <th class="py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach ($this->accounts as $account)
                                <tr>
                                    <td class="py-3 pr-4">
                                        <x-filament::badge :color="$account->platform === 'facebook' ? 'info' : 'danger'">
                                            {{ ucfirst($account->platform) }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="py-3 pr-4 font-medium">{{ $account->account_name }}</td>
                                    <td class="py-3 pr-4 font-mono text-xs">{{ $account->external_account_id }}</td>
                                    <td class="py-3 pr-4 text-xs text-gray-600 dark:text-gray-400">
                                        {{ $account->token_expires_at ? $account->token_expires_at->format('d M Y H:i') : 'Tidak kedaluwarsa / Page Token' }}
                                    </td>
                                    <td class="py-3 pr-4">
                                        <x-filament::badge :color="$account->is_active ? 'success' : 'gray'">
                                            {{ $account->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="py-3 text-right space-x-2">
                                        <x-filament::button
                                            size="xs"
                                            color="gray"
                                            wire:click="toggleAccount({{ $account->id }})"
                                        >
                                            {{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </x-filament::button>
                                        <x-filament::button
                                            size="xs"
                                            color="danger"
                                            wire:click="disconnectAccount({{ $account->id }})"
                                            wire:confirm="Putuskan tautan akun {{ $account->account_name }}?"
                                        >
                                            Putuskan
                                        </x-filament::button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
