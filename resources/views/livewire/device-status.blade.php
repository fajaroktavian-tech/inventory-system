<div class="p-6 lg:p-8 space-y-6" wire:poll.15s>
    <div>
        <flux:heading size="xl" level="1">Status Komputer Operasional</flux:heading>
        <flux:subheading>Sinyal aktif (heartbeat) dari 2 komputer absensi dan 1 komputer layanan. Halaman ini memperbarui sendiri tiap 15 detik.</flux:subheading>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach($devices as $device)
            @php
                $status = $device->status();
                $dot = match($status) { 'hijau' => 'bg-green-500', 'kuning' => 'bg-amber-400', default => 'bg-red-500' };
                $label = match($status) { 'hijau' => 'Aktif', 'kuning' => 'Sinyal terlambat', default => 'Tidak aktif' };
                $border = match($status) { 'hijau' => 'border-green-500', 'kuning' => 'border-amber-400', default => 'border-red-500' };
            @endphp
            <flux:card class="p-5 border-t-4 {{ $border }}">
                <div class="flex items-center gap-3">
                    <span class="relative flex h-4 w-4">
                        @if($status === 'hijau')
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full {{ $dot }} opacity-60"></span>
                        @endif
                        <span class="relative inline-flex rounded-full h-4 w-4 {{ $dot }}"></span>
                    </span>
                    <div>
                        <div class="font-black text-lg leading-tight">{{ $device->code }}</div>
                        <div class="text-sm text-zinc-500">{{ $device->name }}</div>
                    </div>
                    <flux:badge class="ml-auto" size="sm" :color="match($status) { 'hijau' => 'green', 'kuning' => 'amber', default => 'red' }">
                        {{ $label }}
                    </flux:badge>
                </div>
                <div class="mt-4 text-sm space-y-1">
                    <div>Terakhir aktif:
                        <span class="font-semibold">
                            {{ $device->last_seen_at ? $device->last_seen_at->diffForHumans() . ' (' . $device->last_seen_at->translatedFormat('d M Y H:i:s') . ')' : 'belum pernah' }}
                        </span>
                    </div>
                    @if($device->hostname)
                        <div class="text-zinc-500">Hostname: {{ $device->hostname }}@if($device->last_ip) &middot; IP: {{ $device->last_ip }}@endif</div>
                    @endif
                </div>
            </flux:card>
        @endforeach
    </div>

    <flux:text class="text-sm text-zinc-500">
        Hijau: sinyal masuk kurang dari 3 menit lalu. Kuning: 3&ndash;10 menit. Merah: lebih dari 10 menit atau belum pernah mengirim sinyal.
        Panduan pemasangan script di tiap komputer ada di <span class="font-mono">docs/heartbeat-komputer.md</span>.
    </flux:text>
</div>
