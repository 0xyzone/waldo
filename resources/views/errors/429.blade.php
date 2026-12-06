@extends('errors.layout')

@section('title', '429 – Rate Limit')
@section('accent', '#fb7185')
@section('accent2', '#f43f5e')
@section('glow', 'rgba(244, 63, 94, 0.2)')
@section('status-label', 'Rate Limiter')

@section('code', '429')
@section('headline', 'Request Cooldown Active')
@section('sub', 'Request frequency exceeded limit. Pause briefly.')

@section('buttons')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
        Retry Request
    </button>
    <a href="{{ url('/') }}" class="btn btn-ghost">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        Home
    </a>
@endsection

@section('extra')
    <div style="margin-top: 1.5rem; padding: 0.95rem 1.15rem; background: rgba(244, 63, 94, 0.08); border: 1px solid rgba(244, 63, 94, 0.22); border-radius: 0.95rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; font-size: 0.8rem; margin-bottom: 0.55rem;">
            <span style="color: rgba(248, 250, 252, 0.68);">Throttle Window</span>
            <span style="font-family: 'JetBrains Mono', monospace; color: #fda4af; font-weight: 600;">
                <span id="retry-cd">60</span>s remaining
            </span>
        </div>
        <div style="width: 100%; height: 4px; background: rgba(255, 255, 255, 0.06); border-radius: 99px; overflow: hidden;">
            <div id="retry-bar" style="height: 100%; width: 100%; background: linear-gradient(90deg, #fb7185, #f43f5e); border-radius: 99px; transition: width 1s linear;"></div>
        </div>
    </div>
@endsection

@section('xscript')
    let rSecs = 60;
    const rEl = document.getElementById('retry-cd');
    const rBar = document.getElementById('retry-bar');
    const rTimer = setInterval(() => {
        rSecs--;
        if (rEl) rEl.textContent = String(Math.max(0, rSecs));
        if (rBar) rBar.style.width = (Math.max(0, rSecs) / 60 * 100) + '%';
        if (rSecs <= 0) clearInterval(rTimer);
    }, 1000);
@endsection
