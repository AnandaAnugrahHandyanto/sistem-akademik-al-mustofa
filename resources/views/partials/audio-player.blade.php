<button type="button"
    class="btn btn-sm {{ $btnClass ?? 'btn-outline-success' }} text-nowrap js-hafalan-audio-btn"
    data-audio-src="{{ route('hafalan.audio', $hafalan) }}"
    aria-label="Putar audio {{ $hafalan->surat }}"
    aria-pressed="false">
    <i class="bi bi-play-circle me-1 js-audio-icon" aria-hidden="true"></i><span class="js-audio-label">Play</span>
</button>
@once
<script>
(function () {
    const audio = new Audio();
    audio.preload = 'none';
    let activeBtn = null;

    function setBtnState(btn, state) {
        if (!btn) return;
        const icon = btn.querySelector('.js-audio-icon');
        const label = btn.querySelector('.js-audio-label');
        if (state === 'playing') {
            btn.disabled = false;
            btn.setAttribute('aria-pressed', 'true');
            if (icon) icon.className = 'bi bi-pause-circle me-1 js-audio-icon';
            if (label) label.textContent = 'Pause';
        } else if (state === 'loading') {
            btn.disabled = false;
            btn.setAttribute('aria-pressed', 'true');
            if (icon) icon.className = 'bi bi-hourglass-split me-1 js-audio-icon';
            if (label) label.textContent = 'Memuat...';
        } else if (state === 'error') {
            btn.disabled = true;
            btn.setAttribute('aria-pressed', 'false');
            btn.classList.remove('btn-outline-success', 'btn-outline-dark', 'btn-outline-primary');
            btn.classList.add('btn-outline-danger');
            if (icon) icon.className = 'bi bi-exclamation-circle me-1 js-audio-icon';
            if (label) label.textContent = 'Gagal';
        } else {
            btn.disabled = false;
            btn.setAttribute('aria-pressed', 'false');
            if (icon) icon.className = 'bi bi-play-circle me-1 js-audio-icon';
            if (label) label.textContent = 'Play';
        }
    }

    audio.addEventListener('playing', function () {
        if (activeBtn) setBtnState(activeBtn, 'playing');
    });

    audio.addEventListener('ended', function () {
        if (activeBtn) {
            setBtnState(activeBtn, 'idle');
            activeBtn = null;
        }
    });

    audio.addEventListener('error', function () {
        if (activeBtn) {
            setBtnState(activeBtn, 'error');
            activeBtn = null;
        }
    });

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.js-hafalan-audio-btn');
        if (!btn || btn.disabled) return;

        if (activeBtn === btn) {
            if (!audio.paused) {
                audio.pause();
                setBtnState(btn, 'idle');
            } else {
                setBtnState(btn, 'loading');
                audio.play().catch(function () {
                    if (activeBtn === btn) {
                        setBtnState(btn, 'error');
                        activeBtn = null;
                    }
                });
            }
            return;
        }

        if (activeBtn) {
            audio.pause();
            setBtnState(activeBtn, 'idle');
        }

        activeBtn = btn;
        setBtnState(btn, 'loading');
        audio.src = btn.dataset.audioSrc;
        audio.load();
        audio.play().catch(function () {
            if (activeBtn === btn) {
                setBtnState(btn, 'error');
                activeBtn = null;
            }
        });
    });
})();
</script>
@endonce
