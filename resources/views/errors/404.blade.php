@extends('errors.layout')

@section('title', '404 – Not Found')
@section('accent', '#38bdf8')
@section('accent2', '#818cf8')
@section('glow', 'rgba(56, 189, 248, 0.2)')
@section('status-label', 'Unresolved Route')

@section('code', '404')
@section('headline', 'Route Not Found')
@section('sub', 'Requested address does not exist here.')

@section('buttons')
    <a href="{{ url('/') }}" class="btn btn-primary">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        Return Home
    </a>
    <button type="button" onclick="history.back()" class="btn btn-ghost">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        Go Back
    </button>
@endsection

@section('extra')
    <div style="margin-top: 1.5rem; padding: 0.78rem 1rem; background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 0.85rem; display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; font-family: 'JetBrains Mono', monospace; font-size: 0.76rem;">
        <span style="color: #64748b; text-transform: uppercase; letter-spacing: 0.06em;">Path</span>
        <span id="missing-path" style="color: #cbd5e1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"></span>
    </div>
@endsection

@section('xscript')
    const pathEl = document.getElementById('missing-path');
    if (pathEl) {
        pathEl.textContent = window.location.pathname || '/';
    }
@endsection
