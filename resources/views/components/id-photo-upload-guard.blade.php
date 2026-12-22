<style>
    .fi-btn[data-photo-locked="missing"],
    .fi-btn[data-photo-locked="uploading"] {
        opacity: 0.45 !important;
        cursor: not-allowed !important;
        filter: saturate(0.45) !important;
        box-shadow: none !important;
        transform: none !important;
    }
</style>
<script>
    (function () {
        if (window.__wkIdPhotoGuardInitialized) {
            return;
        }
        window.__wkIdPhotoGuardInitialized = true;

        var syncQueued = false;

        function getStateValues(data) {
            if (!data || data.state === undefined || data.state === null) {
                return [];
            }

            if (typeof data.state === 'string') {
                return data.state.trim() !== '' ? [data.state.trim()] : [];
            }

            if (typeof data.state === 'object') {
                return Object.values(data.state).filter(function (v) {
                    return typeof v === 'string' && v.trim() !== '';
                });
            }

            return [];
        }

        function evaluateWrapper(wrapper) {
            var isRequired = wrapper.getAttribute('data-id-photo-required') === 'true';
            var data = (window.Alpine && typeof window.Alpine.$data === 'function')
                ? window.Alpine.$data(wrapper)
                : null;
            var editor = wrapper.querySelector('.fi-fo-file-upload-editor');
            var editorOpen = Boolean(data && data.isEditorOpen) ||
                Boolean(editor && !editor.hasAttribute('x-cloak') && window.getComputedStyle(editor).display !== 'none');

            var pondEl = wrapper.querySelector('.filepond--root');
            var pond = (data && data.pond) ||
                (pondEl && window.FilePond && typeof window.FilePond.find === 'function' ? window.FilePond.find(pondEl) : null);

            var FS = (window.FilePond && window.FilePond.FileStatus) || {};
            var FO = (window.FilePond && window.FilePond.FileOrigin) || {};

            var INIT = FS.INIT ?? 1;
            var IDLE = FS.IDLE ?? 2;
            var PROCESSING = FS.PROCESSING ?? 3;
            var PROCESSING_COMPLETE = FS.PROCESSING_COMPLETE ?? 5;
            var PROCESSING_ERROR = FS.PROCESSING_ERROR ?? 6;
            var LOADING = FS.LOADING ?? 7;
            var LOAD_ERROR = FS.LOAD_ERROR ?? 8;
            var PROCESSING_QUEUED = FS.PROCESSING_QUEUED ?? 9;
            var PROCESSING_REVERT_ERROR = FS.PROCESSING_REVERT_ERROR ?? 10;
            var INPUT_ORIGIN = FO.INPUT ?? 1;
            var LOCAL_ORIGIN = FO.LOCAL ?? 3;

            var stateValues = getStateValues(data);
            var files = pond && typeof pond.getFiles === 'function' ? pond.getFiles() : [];
            var hasActiveUpload = editorOpen;
            var hasCompletedFile = false;
            var hasError = Boolean(data && data.error);

            for (var i = 0; i < files.length; i++) {
                var file = files[i];
                var st = file.status;
                var org = file.origin;

                if (
                    st === PROCESSING ||
                    st === PROCESSING_QUEUED ||
                    st === LOADING ||
                    st === INIT ||
                    (org === INPUT_ORIGIN && st === IDLE)
                ) {
                    hasActiveUpload = true;
                } else if (st === PROCESSING_COMPLETE || (st === IDLE && org === LOCAL_ORIGIN)) {
                    hasCompletedFile = true;
                } else if (st === PROCESSING_ERROR || st === LOAD_ERROR || st === PROCESSING_REVERT_ERROR) {
                    hasError = true;
                }
            }

            if (hasActiveUpload) {
                return { locked: true, reason: 'uploading' };
            }

            if (isRequired) {
                var valid = !hasError && hasCompletedFile && stateValues.length > 0;
                if (!valid) {
                    return { locked: true, reason: 'missing' };
                }
            }

            return { locked: false, reason: null };
        }

        function applyButtonLock(btn, result) {
            if (!btn) {
                return;
            }

            if (result.locked) {
                btn.dataset.photoLocked = result.reason;
                btn.disabled = true;
                btn.setAttribute('aria-disabled', 'true');
                btn.title = result.reason === 'uploading'
                    ? 'Waiting for ID photo upload to complete...'
                    : 'Please upload an ID photo before saving.';
            } else {
                var wasLocked = btn.hasAttribute('data-photo-locked');
                delete btn.dataset.photoLocked;
                if (wasLocked) {
                    btn.removeAttribute('aria-disabled');
                    btn.removeAttribute('title');
                    var btnData = (window.Alpine && typeof window.Alpine.$data === 'function')
                        ? window.Alpine.$data(btn)
                        : null;
                    btn.disabled = Boolean(btnData && btnData.isProcessing);
                }
            }
        }

        function syncAll() {
            syncQueued = false;
            var wrappers = document.querySelectorAll('[data-id-photo-upload]');
            if (!wrappers.length) {
                return;
            }

            var formMap = new Map();
            wrappers.forEach(function (wrapper) {
                var form = wrapper.closest('form');
                if (!form) {
                    return;
                }
                var evalResult = evaluateWrapper(wrapper);
                var prev = formMap.get(form);
                if (!prev || (!prev.locked && evalResult.locked) || (evalResult.reason === 'uploading')) {
                    formMap.set(form, evalResult);
                }
            });

            formMap.forEach(function (result, form) {
                form.dataset.wkPhotoFormLocked = result.locked ? result.reason : '';
                var buttons = form.querySelectorAll('button[type="submit"]');
                buttons.forEach(function (btn) {
                    applyButtonLock(btn, result);
                });
            });
        }

        function scheduleSync() {
            if (!document.querySelector('[data-id-photo-upload]')) {
                return;
            }
            if (syncQueued) {
                return;
            }
            syncQueued = true;
            requestAnimationFrame(syncAll);
        }

        [
            'FilePond:init',
            'FilePond:addfilestart',
            'FilePond:addfile',
            'FilePond:processfilestart',
            'FilePond:processfileprogress',
            'FilePond:processfile',
            'FilePond:processfileabort',
            'FilePond:processfilerevert',
            'FilePond:removefile',
            'FilePond:error',
            'FilePond:warning',
            'FilePond:updatefiles'
        ].forEach(function (evtName) {
            document.addEventListener(evtName, function () {
                scheduleSync();
                setTimeout(scheduleSync, 60);
                setTimeout(scheduleSync, 220);
            }, true);
        });

        document.addEventListener('click', function (event) {
            var btn = event.target && event.target.closest ? event.target.closest('button[type="submit"][data-photo-locked]') : null;
            if (btn) {
                event.preventDefault();
                event.stopPropagation();
                event.stopImmediatePropagation();
                return false;
            }

            if (document.querySelector('[data-id-photo-upload]')) {
                setTimeout(scheduleSync, 40);
                setTimeout(scheduleSync, 220);
            }
        }, true);

        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (!form || !form.querySelector || !form.querySelector('[data-id-photo-upload]')) {
                return;
            }
            syncAll();
            if (form.dataset.wkPhotoFormLocked) {
                event.preventDefault();
                event.stopPropagation();
                event.stopImmediatePropagation();
                return false;
            }
        }, true);

        var observer = new MutationObserver(function () {
            if (document.querySelector('[data-id-photo-upload]')) {
                scheduleSync();
            }
        });
        observer.observe(document.body, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['style', 'x-cloak', 'disabled']
        });

        document.addEventListener('DOMContentLoaded', scheduleSync);
        document.addEventListener('livewire:navigated', scheduleSync);
    })();
</script>
