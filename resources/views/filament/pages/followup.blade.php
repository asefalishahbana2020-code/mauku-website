<x-filament-panels::page>
@include('filament.pages.partials.erp-style')
@php($cfg = \App\Services\Erp\Crm::cfg())
@php($rp = fn ($v) => \App\Support\Erp::rp($v))
<div class="km-bar">
    @foreach (['besok' => 'Pengingat booking besok', 'perlu' => 'Perlu dihubungi', 'saldo' => 'Punya saldo', 'ultah' => 'Ulang tahun', 'riwayat' => 'Riwayat & hasil'] as $k => $l)
        <button type="button" wire:click="$set('tab', '{{ $k }}')" class="km-badge {{ $tab === $k ? 'berjalan' : '' }}" style="font-size:.85rem;padding:6px 14px">{{ $l }}</button>
    @endforeach
</div>

@if ($tab === 'besok')
    @php($list = \App\Services\Erp\Crm::reminders())
    <div class="km-card">
        <p class="km-muted" style="margin-bottom:8px">Booking {{ today()->addDay()->translatedFormat('l, d F Y') }} yang belum datang. Klik "Kirim WA" → pesan pengingat terbuka di WhatsApp, cek lalu kirim. Booking otomatis ditandai sudah diingatkan.</p>
        @if ($list->isEmpty())
            <p class="km-muted" style="text-align:center;padding:16px">Tidak ada booking besok. 🌿</p>
        @else
        <table class="km-t" style="min-width:760px">
            <tr><th>Jam</th><th>Pelanggan</th><th>Layanan & terapis</th><th>Tempat</th><th></th></tr>
            @foreach ($list as $b)
                @php($phone = \App\Services\Erp\Crm::reminderPhone($b))
                <tr>
                    <td><b>{{ $b->timeLabel() }}</b></td>
                    <td><b>{{ $b->customer_name }}</b><br><small class="km-muted">{{ $phone ?: 'Tidak ada no. HP' }}</small></td>
                    <td>@foreach ($b->items as $i){{ $i->service_name }}<small class="km-muted"> · {{ $i->therapist?->name ?? 'belum dipilih' }}</small><br>@endforeach</td>
                    <td>{{ $b->location === 'home' ? 'Home Care' : 'Di Outlet' }}@if ($b->location === 'home' && $b->address)<br><small class="km-muted">{{ $b->address }}</small>@endif</td>
                    <td class="r" style="white-space:nowrap">
                        @if ($b->reminded_at)
                            <span class="km-badge ok">Sudah diingatkan {{ $b->reminded_at->timezone('Asia/Jakarta')->format('H.i') }}</span>
                            <button type="button" wire:click="markReminded({{ $b->id }}, true)" class="km-muted" style="margin-left:6px;font-size:12px;text-decoration:underline">batal</button>
                        @elseif ($phone)
                            <a href="{{ \App\Support\Erp::wa($phone, \App\Services\Erp\Crm::reminderMessage($b)) }}" target="_blank" rel="noopener" wire:click="markReminded({{ $b->id }})" style="color:#16a34a;font-weight:600">Kirim WA</a>
                        @else
                            <button type="button" wire:click="markReminded({{ $b->id }})" class="km-muted" style="font-size:12px;text-decoration:underline">Tandai sudah diingatkan</button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
        @endif
    </div>
@elseif ($tab === 'perlu')
    @php($rows = \App\Services\Erp\Crm::due())
    <div class="km-card">
        <p class="km-muted" style="margin-bottom:8px">Pelanggan yang tidak datang ≥ {{ $cfg['warn'] }} hari (hilang ≥ {{ $cfg['inactive'] }} hari). Klik "Kirim WA" → pesan terbuka di WhatsApp, cek lalu kirim. Setelah itu klik "Catat hasil".</p>
        @if (! $rows)
            <p class="km-muted" style="text-align:center;padding:16px">Tidak ada yang perlu dihubungi hari ini. 🌿</p>
        @else
        <table class="km-t" style="min-width:760px">
            <tr><th>Pelanggan</th><th class="r">Terakhir datang</th><th class="r">Kunjungan</th><th>Favorit</th><th></th></tr>
            @foreach ($rows as $r)
                <tr>
                    <td><b>{{ $r['customer']->name }}</b><br><small class="km-muted">{{ $r['customer']->phone }}</small>
                        @if ($r['followup'])<br><small class="km-muted">Terakhir dihubungi {{ $r['followup']->date->translatedFormat('d M') }}: {{ \App\Models\CustomerFollowup::RESULTS[$r['followup']->result] ?? '' }}</small>@endif</td>
                    <td class="r">{{ $r['last']->translatedFormat('d M Y') }}<br><span class="km-badge {{ $r['level'] === 'hilang' ? 'bad' : 'warn' }}">{{ $r['days'] }} hari</span></td>
                    <td class="r">{{ $r['visits'] }}×<br><small class="km-muted">{{ $rp($r['spent']) }}</small></td>
                    <td>{{ $r['service'] ?? '–' }}@if ($r['therapist'])<br><small class="km-muted">dengan {{ $r['therapist'] }}</small>@endif</td>
                    <td class="r" style="white-space:nowrap">
                        <a href="{{ \App\Support\Erp::wa($r['customer']->phone, \App\Services\Erp\Crm::message($r)) }}" target="_blank" rel="noopener" style="color:#16a34a;font-weight:600;margin-right:10px">Kirim WA</a>
                        {{ ($this->recordAction)(['customer' => $r['customer']->id]) }}
                        {{ ($this->optOutAction)(['customer' => $r['customer']->id]) }}
                    </td>
                </tr>
            @endforeach
        </table>
        @endif
    </div>
@elseif ($tab === 'saldo')
    @php($rows = \App\Services\Erp\Crm::withBalance())
    <div class="km-card">
        <p class="km-muted" style="margin-bottom:8px">Pelanggan yang masih punya saldo (cashback, top up, Ajak Teman) dan belum datang ≥ 14 hari. Saldo terbesar di atas. Klik "Kirim WA" → pesan terbuka di WhatsApp, cek lalu kirim. Setelah itu klik "Catat hasil" agar terlihat siapa yang kembali booking.</p>
        @if (! $rows)
            <p class="km-muted" style="text-align:center;padding:16px">Tidak ada pelanggan bersaldo yang perlu dihubungi. 🌿</p>
        @else
        <div class="km-sum" style="margin-bottom:10px">
            <div><span>Pelanggan</span><b>{{ count($rows) }}</b></div>
            <div><span>Total saldo menunggu dipakai</span><b>{{ $rp(collect($rows)->sum('saldo')) }}</b></div>
        </div>
        <table class="km-t" style="min-width:700px">
            <tr><th>Pelanggan</th><th class="r">Saldo</th><th class="r">Terakhir datang</th><th></th></tr>
            @foreach ($rows as $r)
                <tr>
                    <td><b>{{ $r['customer']->name }}</b><br><small class="km-muted">{{ $r['customer']->phone }}</small>
                        @if ($r['followup'])<br><small class="km-muted">Terakhir dihubungi {{ $r['followup']->date->translatedFormat('d M') }}</small>@endif</td>
                    <td class="r"><b>{{ $rp($r['saldo']) }}</b></td>
                    <td class="r">{{ $r['last'] ? $r['last']->translatedFormat('d M Y') : 'belum pernah' }}@if ($r['days'] !== null)<br><small class="km-muted">{{ $r['days'] }} hari</small>@endif</td>
                    <td class="r" style="white-space:nowrap">
                        <a href="{{ \App\Support\Erp::wa($r['customer']->phone, \App\Services\Erp\Crm::balanceMessage($r)) }}" target="_blank" rel="noopener" style="color:#16a34a;font-weight:600;margin-right:10px">Kirim WA</a>
                        {{ ($this->recordAction)(['customer' => $r['customer']->id]) }}
                        {{ ($this->optOutAction)(['customer' => $r['customer']->id]) }}
                    </td>
                </tr>
            @endforeach
        </table>
        @endif
    </div>
@elseif ($tab === 'ultah')
    @php($list = \App\Services\Erp\Crm::birthdays())
    <div class="km-card">
        <p class="km-muted" style="margin-bottom:8px">Ulang tahun 7 hari ke depan (dari tanggal lahir di data pelanggan).</p>
        @forelse ($list as $c)
            <p style="padding:8px 0;border-top:1px solid rgba(127,127,127,.15)"><b>{{ $c->name }}</b> · {{ $c->bday->translatedFormat('d F') }}
                <span class="km-badge {{ $c->in_days === 0 ? 'ok' : '' }}">{{ $c->in_days === 0 ? 'Hari ini' : $c->in_days.' hari lagi' }}</span>
                <a href="{{ \App\Support\Erp::wa($c->phone, \App\Services\Erp\Crm::birthdayMessage($c)) }}" target="_blank" rel="noopener" style="color:#16a34a;font-weight:600;margin-left:10px">Kirim ucapan WA</a></p>
        @empty
            <p class="km-muted" style="text-align:center;padding:16px">Tidak ada yang berulang tahun minggu ini.</p>
        @endforelse
    </div>
@else
    @php($hist = \App\Services\Erp\Crm::history(today()->subDays(90)->toDateString(), today()->toDateString()))
    @php($c = collect($hist)->countBy('outcome'))
    <div class="km-card">
        <div class="km-sum">
            <div><span>Dihubungi (90 hari)</span><b>{{ count($hist) }}</b></div>
            <div><span>Datang kembali</span><b>{{ $c['kembali'] ?? 0 }}</b></div>
            <div><span>Omzet dari yang kembali</span><b>{{ $rp(collect($hist)->sum('spent')) }}</b></div>
        </div>
        @if (! $hist)
            <p class="km-muted">Belum ada follow-up.</p>
        @else
        <table class="km-t">
            @foreach ($hist as $h)
                <tr>
                    <td>{{ $h['f']->date->translatedFormat('d M Y') }}</td>
                    <td><b>{{ $h['f']->customer?->name }}</b>@if ($h['f']->notes)<br><small class="km-muted">{{ $h['f']->notes }}</small>@endif</td>
                    <td>{{ \App\Models\CustomerFollowup::RESULTS[$h['f']->result] ?? '' }} · {{ \App\Models\CustomerFollowup::CHANNELS[$h['f']->channel] ?? '' }}</td>
                    <td class="r">
                        @if ($h['outcome'] === 'kembali') <span class="km-badge ok">Kembali {{ \Carbon\Carbon::parse($h['returned'])->translatedFormat('d M') }}</span>
                        @elseif ($h['outcome'] === 'menunggu') <span class="km-badge">Menunggu</span>
                        @else <span class="km-badge bad">Tidak kembali</span> @endif
                    </td>
                </tr>
            @endforeach
        </table>
        @endif
    </div>
@endif
</x-filament-panels::page>
