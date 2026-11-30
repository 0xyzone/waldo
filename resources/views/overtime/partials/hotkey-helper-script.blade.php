@once
    <script>
        window.WaldoOtHotkeys = window.WaldoOtHotkeys || {
            reservedUnmodified: new Set([
                '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.',
                'enter', 'tab', 'backspace', 'delete', 'escape', 'space',
                'arrowup', 'arrowdown', 'arrowleft', 'arrowright',
                'home', 'end', 'pageup', 'pagedown', 'capslock', 'numlock',
                'f5', 'f12',
            ]),
            reservedCombos: new Set([
                'ctrl+c', 'ctrl+v', 'ctrl+x', 'ctrl+a', 'ctrl+z',
                'ctrl+r', 'ctrl+w', 'ctrl+t', 'ctrl+k', 'ctrl+f',
            ]),
            normalizeEvent(e) {
                const modKeys = ['Control', 'Shift', 'Alt', 'Meta', 'CapsLock', 'NumLock'];
                if (modKeys.includes(e.key)) {
                    return { isModifierOnly: true, combo: null, base: null, mods: [] };
                }

                const mods = [];
                if (e.ctrlKey) mods.push('ctrl');
                if (e.altKey) mods.push('alt');
                if (e.shiftKey) mods.push('shift');
                if (e.metaKey) mods.push('meta');

                let base = '';
                if (e.code && /^Key([A-Z])$/.test(e.code)) {
                    base = e.code.slice(3).toLowerCase();
                } else if (e.code && /^Digit([0-9])$/.test(e.code)) {
                    base = e.code.slice(5);
                } else if (e.code === 'NumpadDecimal' || e.key === '.') {
                    base = '.';
                } else if (e.code && /^Numpad([0-9])$/.test(e.code)) {
                    base = e.code.slice(6);
                } else if (e.key === ' ') {
                    base = 'space';
                } else {
                    base = (e.key || '').toLowerCase();
                }

                if (!base) {
                    return { isModifierOnly: false, combo: null, base: null, mods };
                }

                const combo = mods.length ? `${mods.join('+')}+${base}` : base;

                return { isModifierOnly: false, combo, base, mods };
            },
            validateCombo(parsed) {
                if (!parsed || parsed.isModifierOnly || !parsed.combo) {
                    return 'Press a valid key or key combination.';
                }

                const hasPrimaryMod = parsed.mods.includes('ctrl') || parsed.mods.includes('alt') || parsed.mods.includes('meta');
                if (!hasPrimaryMod && this.reservedUnmodified.has(parsed.base)) {
                    return 'Digits (0-9), period (.), Space, and navigation keys require Ctrl/Alt/Meta (e.g. Alt+1).';
                }

                if (this.reservedCombos.has(parsed.combo)) {
                    return 'That browser/system shortcut is reserved.';
                }

                return null;
            },
            formatLabel(combo) {
                if (!combo) return '';

                return combo.split('+').map((part) => {
                    const p = part.toLowerCase();
                    if (p === 'ctrl') return 'Ctrl';
                    if (p === 'alt') return 'Alt';
                    if (p === 'shift') return 'Shift';
                    if (p === 'meta') return 'Cmd';
                    if (p === 'space') return 'Space';

                    return p.length === 1 ? p.toUpperCase() : p.charAt(0).toUpperCase() + p.slice(1);
                }).join(' + ');
            },
        };
    </script>
@endonce
