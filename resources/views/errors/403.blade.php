@extends('errors.layout')

@section('title', '403 – Restricted')
@section('accent', '#f97316')
@section('accent2', '#fb923c')
@section('glow', 'rgba(249, 115, 22, 0.22)')
@section('status-label', 'Access Gate')

@section('code', '403')
@section('headline', 'Access Restricted')
@section('sub', 'Clearance required for this workspace path.')

@section('buttons')
    <a href="{{ url('/') }}" class="btn btn-primary">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        Home
    </a>
    <button type="button" onclick="history.back()" class="btn btn-ghost">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        Go Back
    </button>
@endsection

@section('extra')
    <div style="margin-top: 1.5rem; padding: 0.85rem 1.1rem; background: rgba(249, 115, 22, 0.08); border: 1px solid rgba(249, 115, 22, 0.2); border-radius: 0.9rem; font-size: 0.82rem; color: rgba(248, 250, 252, 0.72); line-height: 1.5;">
        Permission roles control this resource. Contact your Kamkaj administrator if access is needed.
    </div>
@endsection
