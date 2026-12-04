@once
    <script wire:ignore>
        if (!window.WaldoContractMilestoneCell) {
            window.WaldoContractMilestoneCell = function (config) {
                return {
                    cellKey: `${config.recordId}:${config.prefix}`,
                    recordId: config.recordId,
                    prefix: config.prefix,
                    canEdit: Boolean(config.canEdit),
                    todayYmd: config.todayYmd,
                    savedYmd: config.savedYmd ?? null,
                    savedLabel: config.savedLabel ?? null,
                    actorName: config.actorName ?? null,
                    mode: 'idle',
                    saving: false,
                    error: '',
                    viewYear: null,
                    viewMonth: null,
                    viewMode: 'days',
                    weekdays: ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'],
                    monthsShort: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                    monthsFull: [
                        'January', 'February', 'March', 'April', 'May', 'June',
                        'July', 'August', 'September', 'October', 'November', 'December',
                    ],
                    init() {
                        this.syncCalendarMonth(this.savedYmd || this.todayYmd);
                    },
                    get displayToggleOn() {
                        if (this.mode === 'confirmSet') {
                            return true;
                        }
                        if (this.mode === 'confirmClear') {
                            return false;
                        }

                        return Boolean(this.savedYmd);
                    },
                    parseYmd(val) {
                        if (!val || typeof val !== 'string') {
                            return null;
                        }
                        const match = val.trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
                        if (!match) {
                            return null;
                        }
                        const year = Number(match[1]);
                        const month = Number(match[2]) - 1;
                        const day = Number(match[3]);
                        if (month < 0 || month > 11 || day < 1 || day > 31) {
                            return null;
                        }

                        return { year, month, day, ymd: `${match[1]}-${match[2]}-${match[3]}` };
                    },
                    formatYmd(year, month, day) {
                        return `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                    },
                    syncCalendarMonth(targetYmd) {
                        const parsed = this.parseYmd(targetYmd) || this.parseYmd(this.todayYmd);
                        if (parsed) {
                            this.viewYear = parsed.year;
                            this.viewMonth = parsed.month;
                        }
                    },
                    get headerMonthYearLabel() {
                        const month = this.viewMonth ?? 0;
                        const year = this.viewYear ?? new Date().getFullYear();

                        return `${this.monthsFull[month] ?? ''} ${year}`;
                    },
                    get yearOptions() {
                        const base = Number(this.todayYmd?.slice(0, 4)) || new Date().getFullYear();
                        const current = this.viewYear ?? base;
                        const start = Math.min(current - 4, base - 4);
                        const end = Math.max(current + 4, base + 4);
                        const years = [];
                        for (let y = start; y <= end; y++) {
                            years.push(y);
                        }

                        return years;
                    },
                    get calendarCells() {
                        const year = this.viewYear ?? Number(this.todayYmd.slice(0, 4));
                        const month = this.viewMonth ?? (Number(this.todayYmd.slice(5, 7)) - 1);
                        const firstDow = new Date(year, month, 1).getDay();
                        const daysInMonth = new Date(year, month + 1, 0).getDate();
                        const daysInPrev = new Date(year, month, 0).getDate();
                        const selectedYmd = this.parseYmd(this.savedYmd)?.ymd ?? null;
                        const cells = [];

                        for (let i = firstDow - 1; i >= 0; i--) {
                            const day = daysInPrev - i;
                            const prevM = month === 0 ? 11 : month - 1;
                            const prevY = month === 0 ? year - 1 : year;
                            const ymd = this.formatYmd(prevY, prevM, day);
                            cells.push({
                                key: `p-${ymd}`,
                                day,
                                ymd,
                                inMonth: false,
                                isToday: ymd === this.todayYmd,
                                isSelected: ymd === selectedYmd,
                            });
                        }

                        for (let day = 1; day <= daysInMonth; day++) {
                            const ymd = this.formatYmd(year, month, day);
                            cells.push({
                                key: `c-${ymd}`,
                                day,
                                ymd,
                                inMonth: true,
                                isToday: ymd === this.todayYmd,
                                isSelected: ymd === selectedYmd,
                            });
                        }

                        const remaining = 42 - cells.length;
                        for (let day = 1; day <= remaining; day++) {
                            const nextM = month === 11 ? 0 : month + 1;
                            const nextY = month === 11 ? year + 1 : year;
                            const ymd = this.formatYmd(nextY, nextM, day);
                            cells.push({
                                key: `n-${ymd}`,
                                day,
                                ymd,
                                inMonth: false,
                                isToday: ymd === this.todayYmd,
                                isSelected: ymd === selectedYmd,
                            });
                        }

                        return cells;
                    },
                    prevMonth() {
                        if (this.viewMonth === 0) {
                            this.viewMonth = 11;
                            this.viewYear--;
                        } else {
                            this.viewMonth--;
                        }
                    },
                    nextMonth() {
                        if (this.viewMonth === 11) {
                            this.viewMonth = 0;
                            this.viewYear++;
                        } else {
                            this.viewMonth++;
                        }
                    },
                    isPanelOpen() {
                        return Boolean(this.$refs.panel && this.$refs.panel.style.display === 'block');
                    },
                    closePanel() {
                        this.$refs.panel?.close();
                    },
                    cancelInline() {
                        this.closePanel();
                        this.mode = 'idle';
                        this.error = '';
                    },
                    handleToggleClick() {
                        if (!this.canEdit || this.saving) {
                            return;
                        }

                        if (this.savedYmd) {
                            if (this.mode === 'confirmClear') {
                                this.cancelInline();
                                return;
                            }
                            this.$dispatch('contract-milestone-cell-open', { key: this.cellKey });
                            this.closePanel();
                            this.error = '';
                            this.mode = 'confirmClear';
                            return;
                        }

                        if (this.mode === 'confirmSet') {
                            this.cancelInline();
                            return;
                        }

                        this.$dispatch('contract-milestone-cell-open', { key: this.cellKey });
                        this.closePanel();
                        this.error = '';
                        this.mode = 'confirmSet';
                    },
                    openPicker(anchorEl) {
                        if (!this.canEdit || this.saving || !anchorEl) {
                            return;
                        }

                        if (!this.isPanelOpen()) {
                            this.$dispatch('contract-milestone-cell-open', { key: this.cellKey });
                            this.syncCalendarMonth(this.savedYmd || this.todayYmd);
                            this.viewMode = 'days';
                        }

                        this.$refs.panel.toggle(anchorEl);
                    },
                    handleClickOutside(event) {
                        if (this.saving) {
                            return;
                        }
                        if (this.$refs.panel && (this.$refs.panel.contains(event.target) || this.isPanelOpen())) {
                            return;
                        }
                        if (this.mode !== 'idle' || this.error) {
                            this.cancelInline();
                        }
                    },
                    handleEscape(event) {
                        if (this.isPanelOpen()) {
                            event.stopPropagation();
                            this.closePanel();
                            return;
                        }
                        if (this.mode !== 'idle') {
                            event.stopPropagation();
                            this.cancelInline();
                        }
                    },
                    selectDate(ymd) {
                        if (!this.canEdit || this.saving || !ymd) {
                            return;
                        }

                        this.saveDate(ymd);
                    },
                    selectToday() {
                        this.selectDate(this.todayYmd);
                    },
                    selectYesterday() {
                        const parsed = this.parseYmd(this.todayYmd);
                        if (!parsed) {
                            return;
                        }
                        const dt = new Date(parsed.year, parsed.month, parsed.day - 1);
                        this.selectDate(this.formatYmd(dt.getFullYear(), dt.getMonth(), dt.getDate()));
                    },
                    handleCalendarClear() {
                        this.closePanel();
                        if (this.savedYmd) {
                            this.mode = 'confirmClear';
                        } else {
                            this.cancelInline();
                        }
                    },
                    async saveDate(ymd) {
                        if (!this.canEdit || this.saving) {
                            return;
                        }

                        this.closePanel();
                        this.saving = true;
                        this.error = '';

                        try {
                            const res = await this.$wire.updateContractMilestone(this.recordId, this.prefix, ymd);
                            if (!res || !res.ok) {
                                this.error = res?.error || 'Could not update date.';
                                return;
                            }

                            this.savedYmd = res.ymd ?? null;
                            this.savedLabel = res.label ?? null;
                            this.actorName = res.actor ?? null;
                            this.mode = 'idle';
                        } catch (err) {
                            this.error = 'Failed to save milestone.';
                        } finally {
                            this.saving = false;
                        }
                    },
                    syncFromServer(ymd, label, actor) {
                        const nextYmd = ymd ?? null;
                        const nextLabel = label ?? null;
                        const nextActor = actor ?? null;

                        if (
                            this.savedYmd === nextYmd
                            && this.savedLabel === nextLabel
                            && this.actorName === nextActor
                        ) {
                            return;
                        }

                        this.savedYmd = nextYmd;
                        this.savedLabel = nextLabel;
                        this.actorName = nextActor;
                        this.saving = false;
                        this.error = '';
                        this.mode = 'idle';
                        this.closePanel();
                    },
                };
            };
        }
    </script>
@endonce
