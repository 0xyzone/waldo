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
@section('glow', 'rgba(249, 115, 22, 0.22)')
@section('status-label', $isCompleted ? 'Migration Locked' : 'Migration Transfer')

@section('code', '503')
@section('headline', $isCompleted ? ($showLink ? 'Portal Relocated' : 'System Maintenance Mode') : 'Server Migration Active')
@section('sub')
    @if (filled($customMessage))
        {{ $customMessage }}
    @elseif ($isCompleted && $showLink)
        Application data and files have moved safely to the updated server. Continue at the new address below.
    @elseif ($isCompleted)
        Migration completed. This legacy instance is now offline. Coordinate with your system administrator for the active URL.
    @else
        Migrating application data and uploads to a new host. Access paused temporarily to prevent data loss.
    @endif
@endsection

@section('buttons')
    @if ($isCompleted && $showLink)
        <a href="{{ $newAppUrl }}" class="btn btn-primary">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
            Open New Portal
        </a>
    @endif
    <button type="button" onclick="window.location.reload()" class="btn {{ ($isCompleted && $showLink) ? 'btn-ghost' : 'btn-primary' }}">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
        Check Again
    </button>
@endsection

@section('extra')
    <div style="margin-top: 1.35rem;">
        <div style="background: rgba(249, 115, 22, 0.08); border: 1px solid rgba(249, 115, 22, 0.22); border-radius: 0.95rem; padding: 0.95rem 1.2rem; text-align: left; font-size: 0.82rem; color: rgba(248, 250, 252, 0.78); line-height: 1.55;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.45rem; gap: 0.5rem; flex-wrap: wrap;">
                <span style="font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: #fb923c;">Migration Status</span>
                <span style="font-family: 'JetBrains Mono', monospace; font-size: 0.7rem; padding: 0.16rem 0.52rem; border-radius: 99px; background: rgba(249, 115, 22, 0.16); color: #fdba74;">
                    {{ $isCompleted ? 'LOCKED • POST-MIGRATION' : 'TRANSFER IN PROGRESS' }}
                </span>
            </div>
            <div>
                Read/write operations on this server are locked so no entries are missed during cutover.
            </div>
        </div>

        @if (! $isCompleted)
            <div style="margin-top: 0.9rem; text-align: center;">
                <p style="font-size: 0.78rem; color: rgba(248, 250, 252, 0.5);">
                    Auto-checking status in <span id="mig-cd" style="font-family: 'JetBrains Mono', monospace; color: #fb923c; font-weight: 600;">20</span>s
                </p>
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
