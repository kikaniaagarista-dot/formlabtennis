@php
    use App\Support\MemberLevel;

    $user      = auth()->user();
    $level     = MemberLevel::info($user->level);
    $sessions  = MemberLevel::completedSessions($user);
    $nextKey   = MemberLevel::next($level['key']);
    $next      = $nextKey ? MemberLevel::info($nextKey) : null;
    $prevNeed  = $level['sessions'];
    $progress  = $next ? max(0, min(100, round(($sessions - $prevNeed) / max(1, $next['sessions'] - $prevNeed) * 100))) : 100;
    $dropIn    = MemberLevel::daysBeforeDrop($user);
    $vouchers  = MemberLevel::activeVouchers($user);
@endphp

<section class="lv-card" style="--lv: {{ $level['color'] }}" data-tour="level">
    <div class="lv-head">
        <div class="lv-badge">{{ $level['icon'] }}</div>
        <div class="lv-title">
            <small>LEVEL KAMU</small>
            <h3>{{ $level['label'] }}</h3>
            <span>{{ $sessions }} sesi sudah dijalani</span>
        </div>
        <a href="{{ route('member.guide') }}#level" class="lv-help">Cara kerja level →</a>
    </div>

    @if ($next)
        <div class="lv-progress">
            <div class="lv-bar"><span style="width: {{ $progress }}%"></span></div>
            <p>
                <b>{{ max(0, $next['sessions'] - $sessions) }} sesi lagi</b> menuju
                {{ $next['icon'] }} <b>{{ $next['label'] }}</b>
                · hadiah voucher diskon {{ $next['discount'] }}%
            </p>
        </div>
    @else
        <p class="lv-max">🏆 Kamu sudah di level tertinggi. Pertahankan dengan latihan rutin!</p>
    @endif

    <div class="lv-ladder">
        @foreach (MemberLevel::LEVELS as $key => $item)
            <span class="{{ $key === $level['key'] ? 'on' : (MemberLevel::rank($key) < MemberLevel::rank($level['key']) ? 'past' : '') }}">
                {{ $item['icon'] }} {{ $item['label'] }}
                <small>{{ $item['sessions'] }} sesi</small>
            </span>
        @endforeach
    </div>

    @if ($dropIn !== null && $dropIn <= MemberLevel::INACTIVE_DAYS - MemberLevel::WARNING_DAYS)
        <div class="lv-warn">
            ⚠️ <b>{{ $dropIn }} hari lagi</b> levelmu turun karena belum latihan.
            <a href="{{ route('member.classes') }}">Booking sekarang</a>
        </div>
    @elseif ($dropIn !== null)
        <p class="lv-note">Latihan minimal sekali setiap {{ MemberLevel::INACTIVE_DAYS }} hari supaya levelmu tidak turun.</p>
    @endif

    @if ($vouchers->isNotEmpty())
        <div class="lv-vouchers">
            <small>🎁 VOUCHER KAMU</small>
            @foreach ($vouchers as $voucher)
                <div class="lv-voucher">
                    <div>
                        <b>Diskon {{ $voucher->value }}%</b>
                        <span>Maks. Rp{{ number_format((int) $voucher->max_discount, 0, ',', '.') }} · berlaku s/d {{ $voucher->ends_at->translatedFormat('d M Y') }}</span>
                    </div>
                    <button type="button" class="lv-code" data-code="{{ $voucher->code }}" title="Klik untuk menyalin">
                        {{ $voucher->code }} <i class="fa-regular fa-copy"></i>
                    </button>
                </div>
            @endforeach
        </div>
    @endif
</section>

<style>
    .lv-card {
        margin: 18px 0 6px;
        padding: 20px;
        border-radius: 20px;
        border: 1px solid #2a2f28;
        border-left: 5px solid var(--lv);
        background: #151814;
    }

    .lv-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 14px;
    }

    .lv-badge {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 54px;
        height: 54px;
        border-radius: 16px;
        background: #20241e;
        font-size: 28px;
    }

    .lv-title {
        flex: 1;
        min-width: 150px;
    }

    .lv-title small {
        color: #9aa596;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 2px;
    }

    .lv-title h3 {
        margin: 2px 0;
        color: var(--lv);
        font-size: 22px;
    }

    .lv-title span {
        color: #b9c2b5;
        font-size: 13px;
    }

    .lv-help {
        color: #d9ff43;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }

    .lv-progress {
        margin-top: 16px;
    }

    .lv-bar {
        height: 10px;
        overflow: hidden;
        border-radius: 999px;
        background: #262b24;
    }

    .lv-bar span {
        display: block;
        height: 100%;
        border-radius: 999px;
        background: var(--lv);
    }

    .lv-progress p,
    .lv-max,
    .lv-note {
        margin: 8px 0 0;
        color: #b9c2b5;
        font-size: 13px;
    }

    .lv-progress b {
        color: #ffffff;
    }

    .lv-ladder {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 14px;
    }

    .lv-ladder span {
        padding: 6px 10px;
        border-radius: 10px;
        border: 1px solid #2a2f28;
        color: #7d8679;
        font-size: 12px;
        font-weight: 700;
    }

    .lv-ladder span small {
        margin-left: 4px;
        font-weight: 500;
    }

    .lv-ladder span.past {
        color: #c3cbbf;
    }

    .lv-ladder span.on {
        border-color: var(--lv);
        background: #20241e;
        color: #ffffff;
    }

    .lv-warn {
        margin-top: 14px;
        padding: 11px 14px;
        border-radius: 12px;
        border: 1px solid #5a4a1b;
        background: #2a2412;
        color: #ffd77a;
        font-size: 13px;
    }

    .lv-warn a {
        margin-left: 6px;
        color: #d9ff43;
        font-weight: 700;
    }

    .lv-vouchers {
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px dashed #2f362d;
    }

    .lv-vouchers > small {
        color: #d9ff43;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 2px;
    }

    .lv-voucher {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-top: 8px;
        padding: 12px 14px;
        border-radius: 14px;
        border: 1px dashed #d9ff43;
        background: #1b2014;
    }

    .lv-voucher b {
        display: block;
        color: #ffffff;
        font-size: 15px;
    }

    .lv-voucher span {
        color: #9aa596;
        font-size: 12px;
    }

    .lv-code {
        padding: 9px 13px;
        border: none;
        border-radius: 10px;
        background: #d9ff43;
        color: #10110f;
        font-family: monospace;
        font-size: 14px;
        font-weight: 800;
        letter-spacing: 1px;
        cursor: pointer;
    }
</style>

<script>
    document.querySelectorAll('.lv-code').forEach(function (button) {
        button.addEventListener('click', function () {
            const code = button.dataset.code;
            const done = function () {
                const old = button.innerHTML;
                button.textContent = '✓ Tersalin';
                setTimeout(function () { button.innerHTML = old; }, 1500);
            };

            if (navigator.clipboard) {
                navigator.clipboard.writeText(code).then(done).catch(done);
            } else {
                done();
            }
        });
    });
</script>