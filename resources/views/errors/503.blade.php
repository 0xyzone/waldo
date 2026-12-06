@extends('errors.layout')

@section('title', '503 – Service Maintenance')
@section('accent', '#38bdf8')
@section('accent2', '#06b6d4')
@section('glow', 'rgba(56, 189, 248, 0.2)')
@section('status-label', 'Scheduled Maintenance')

@section('code', '503')
@section('headline', 'Platform Maintenance Active')
@section('sub', 'Services paused temporarily. Returning automatically shortly.')

@section('buttons')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
        Check Again
    </button>
    <a href="mailto:support@{{ request()->getHost() }}" class="btn btn-ghost">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
        Contact Support
    </a>
@endsection

@section('extra')
    <div style="margin-top: 1.5rem; padding: 0.95rem 1.15rem; background: rgba(56, 189, 248, 0.06); border: 1px solid rgba(56, 189, 248, 0.18); border-radius: 0.95rem; text-align: left;">
        <div style="display: flex; align-items: center; justify-content: space-between; font-size: 0.78rem; margin-bottom: 0.6rem;">
            <span style="font-family: 'JetBrains Mono', monospace; color: #7dd3fc; text-transform: uppercase; letter-spacing: 0.06em;">Maintenance Window</span>
            <span style="font-family: 'JetBrains Mono', monospace; color: #94a3b8;">
                Retry in <span id="sc-cd" style="color: #38bdf8; font-weight: 600;">30</span>s
            </span>
        </div>
        <div style="width: 100%; height: 4px; background: rgba(255, 255, 255, 0.06); border-radius: 99px; overflow: hidden;">
            <div id="sc-bar" style="height: 100%; width: 100%; background: linear-gradient(90deg, #38bdf8, #06b6d4); border-radius: 99px; transition: width 1s linear;"></div>
        </div>
    </div>
@endsection

@section('xscript')
    let sc = 30;
    const scEl = document.getElementById('sc-cd');
    const scBar = document.getElementById('sc-bar');
    const scT = setInterval(() => {
        sc--;
        if (scEl) scEl.textContent = String(Math.max(0, sc));
        if (scBar) scBar.style.width = (Math.max(0, sc) / 30 * 100) + '%';
        if (sc <= 0) {
            clearInterval(scT);
            window.location.reload();
        }
    }, 1000);
@endsection
