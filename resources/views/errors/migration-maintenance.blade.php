@extends('errors.layout')

@php
    $phase = (string) ($maintenance['phase'] ?? 'migrating');
    $isCompleted = $phase === 'completed';
    $newAppUrl = $maintenance['new_app_url'] ?? null;
    $showLink = (bool) ($maintenance['show_new_app_link'] ?? false) && filled($newAppUrl);
    $customMessage = $maintenance['message'] ?? null;
@endphp

@section('title', $isCompleted ? 'Server Migration Complete' : 'Server Migration in Progress')
@section('accent', '#f97316')
@section('accent2', '#f59e0b')
@section('glow', 'rgba(249,115,22,0.28)')

@section('emoji', $isCompleted ? '🚀' : '📦')
@section('emoji-pool', $isCompleted ? "['🚀','✨','🛰️','⚡','🧭']" : "['📦','🔄','🗄️','🔒','⚙️']")
@section('code', '503')
@section('headline', $isCompleted ? ($showLink ? 'We Moved to a New Server!' : 'System Maintenance Mode') : 'Server Migration in Progress')
@section('sub')
    @if (filled($customMessage))
        {{ $customMessage }}
    @elseif ($isCompleted && $showLink)
        All application data and files have been migrated safely to the new server. Please continue using the portal at the updated address below.
    @elseif ($isCompleted)
        Data migration to the new server has completed. This legacy instance is now offline for normal use. Please contact your system administrator for the new portal URL.
    @else
        We are currently migrating all application data and uploaded files to a new server. Access is temporarily paused to prevent data loss — please check back shortly.
    @endif
@endsection

@section('buttons')
    @if ($isCompleted && $showLink)
        <a href="{{ $newAppUrl }}" class="btn btn-primary">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
            Open New Portal
        </a>
    @endif
    <button onclick="window.location.reload()" class="btn {{ ($isCompleted && $showLink) ? 'btn-ghost' : 'btn-primary' }}">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
        Check Again
    </button>
@endsection

@section('extra')
<div style="margin-top:1.2rem;">
    <div style="background:rgba(249,115,22,0.08);border:1px solid rgba(249,115,22,0.22);border-radius:1rem;padding:0.95rem 1.25rem;text-align:left;font-size:.82rem;color:rgba(232,232,240,.78);line-height:1.55;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.4rem;">
            <span style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#fb923c;">Migration Status</span>
            <span style="font-family:'JetBrains Mono',monospace;font-size:.72rem;padding:.15rem .5rem;border-radius:99px;background:rgba(249,115,22,0.16);color:#fdba74;">
                {{ $isCompleted ? 'LOCKED • POST-MIGRATION' : 'TRANSFER IN PROGRESS' }}
            </span>
        </div>
        <div>
            Read/write operations on this server are locked so no entries are missed during server cutover.
        </div>
    </div>

    @if (! $isCompleted)
        <div style="margin-top:1rem;text-align:center;">
            <p style="font-size:.78rem;color:rgba(232,232,240,.45);">Auto-checking status in <span id="mig-cd" style="font-family:'JetBrains Mono',monospace;color:#fb923c;font-weight:700;">20</span>s</p>
        </div>
    @endif
</div>
@endsection

@section('xscript')
const cdEl = document.getElementById('mig-cd');
if (cdEl) {
    let sec = 20;
    setInterval(() => {
        sec--;
        cdEl.textContent = String(Math.max(0, sec));
        if (sec <= 0) {
            window.location.reload();
        }
    }, 1000);
}
@endsection
