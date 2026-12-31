<article class="cand" style="--c:{{ $c->safeColor() }}">
    <div class="cand-photo">
        @if ($c->photoUrl())
            <img src="{{ $c->photoUrl() }}" alt="Foto {{ $c->chair_name }} & {{ $c->vice_name }}" loading="lazy">
        @else
            <span class="initial">{{ $c->initials() }}</span>
        @endif
        <div class="cand-no">{{ $c->number }}</div>
    </div>
    <div class="cand-body">
        <div>
            <div class="role">Calon Ketua</div>
            <h3>{{ $c->chair_name }}</h3>
            <div class="wakil">bersama <b>{{ $c->vice_name }}</b> · Wakil</div>
        </div>
        <p class="visi">{{ $c->vision }}</p>
        <div class="cand-actions">
            <button type="button" class="btn btn-ghost btn-sm" data-modal-open="detail-{{ $c->id }}">Visi &amp; Misi</button>
            @if ($voting ?? false)
                <form method="POST" action="{{ route('vote.store') }}" class="js-vote-form" style="flex:1;display:flex"
                      data-number="{{ $c->number }}" data-chair="{{ $c->chair_name }}" data-vice="{{ $c->vice_name }}"
                      data-color="{{ $c->safeColor() }}" data-initials="{{ $c->initials() }}">
                    @csrf
                    <input type="hidden" name="candidate_id" value="{{ $c->id }}">
                    <button type="submit" class="btn btn-vote btn-sm" style="flex:1">✓ Pilih No. {{ $c->number }}</button>
                </form>
            @endif
        </div>
    </div>
</article>

@push('modals')
<div class="modal" id="detail-{{ $c->id }}" role="dialog" aria-modal="true" aria-label="Visi misi paslon {{ $c->number }}">
    <div class="modal-box">
        <div class="modal-body detail">
            <div class="detail-hero" style="--c:{{ $c->safeColor() }}">
                <div class="ph">@if ($c->photoUrl())<img src="{{ $c->photoUrl() }}" alt="">@else{{ $c->initials() }}@endif</div>
                <div>
                    <span class="badge" style="background:{{ $c->safeColor() }}33;color:#fff">Paslon No. {{ $c->number }}</span>
                    <h2 style="margin-top:8px;letter-spacing:-.03em">{{ $c->chair_name }} &amp; {{ $c->vice_name }}</h2>
                    @if ($c->classes)<p style="color:var(--muted);font-size:14px">{{ $c->classes }}</p>@endif
                </div>
            </div>
            <h4>Visi</h4>
            <p>{{ $c->vision }}</p>
            <h4>Misi</h4>
            <ol>@foreach ($c->missions as $m)<li>{{ $m }}</li>@endforeach</ol>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-ghost" data-modal-close>Tutup</button></div>
    </div>
</div>
@endpush
