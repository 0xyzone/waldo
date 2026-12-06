@extends('errors.layout')

@section('title', '500 – Server Fault')
@section('accent', '#ef4444')
@section('accent2', '#f97316')
@section('glow', 'rgba(239, 68, 68, 0.22)')
@section('status-label', 'Runtime Exception')

@section('code', '500')
@section('headline', 'Unexpected Server Fault')
@section('sub', 'Unhandled response occurred. Please retry momentarily.')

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
    <div style="margin-top: 1.5rem; padding: 0.9rem 1.1rem; background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.2); border-radius: 0.95rem; text-align: left; font-family: 'JetBrains Mono', monospace; font-size: 0.74rem; line-height: 1.65; color: rgba(248, 250, 252, 0.68);">
        <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
            <span style="color: #94a3b8;">INCIDENT STATE</span>
            <span style="color: #fca5a5;">HTTP 500 LOGGED</span>
        </div>
        <div style="color: #cbd5e1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
            Timestamp: <span id="err-ts"></span>
        </div>
    </div>
@endsection

@section('xscript')
    const tsEl = document.getElementById('err-ts');
    if (tsEl) {
        tsEl.textContent = new Date().toISOString();
    }
@endsection
