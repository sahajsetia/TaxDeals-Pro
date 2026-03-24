import axios from 'axios';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

window.staffWorkspaceSurface = function staffWorkspaceSurface(config = {}) {
    return {
        sidebarOpen: false,
        commandOpen: false,
        activityOpen: false,
        saveViewOpen: false,
        searchQuery: '',
        searchResults: {
            query: '',
            sections: [],
            note: '',
            total_items: 0,
        },
        searchLoading: false,
        searchError: null,
        selectedIndex: -1,
        searchRequestId: 0,
        searchDebounceTimer: null,
        activityLoading: false,
        activityLoaded: false,
        activityError: null,
        activity: {
            focus_label: '',
            generated_at: null,
            attention_total: 0,
            summary: [],
            sections: [],
            feed: [],
        },
        livewireNavigatingHandler: null,

        init() {
            this.livewireNavigatingHandler = () => {
                this.closeTransientSurfaces();
            };

            document.addEventListener('livewire:navigating', this.livewireNavigatingHandler);
            this.fetchActivity(true);
        },

        destroy() {
            if (this.livewireNavigatingHandler) {
                document.removeEventListener('livewire:navigating', this.livewireNavigatingHandler);
            }
        },

        handleGlobalKeydown(event) {
            const key = String(event.key || '').toLowerCase();

            if ((event.metaKey || event.ctrlKey) && key === 'k') {
                event.preventDefault();
                this.openCommandBar();
            }
        },

        handleEscape() {
            if (this.saveViewOpen) {
                this.saveViewOpen = false;
                return;
            }

            if (this.commandOpen) {
                this.closeCommandBar();
                return;
            }

            if (this.activityOpen) {
                this.closeActivityCenter();
                return;
            }

            this.sidebarOpen = false;
        },

        closeTransientSurfaces() {
            this.commandOpen = false;
            this.activityOpen = false;
            this.saveViewOpen = false;
            this.sidebarOpen = false;
        },

        openCommandBar() {
            this.commandOpen = true;
            this.activityOpen = false;
            this.saveViewOpen = false;
            this.sidebarOpen = false;
            this.searchQuery = '';
            this.searchError = null;
            this.selectedIndex = -1;
            this.fetchSearch();

            this.$nextTick(() => {
                if (this.$refs.commandSearchInput) {
                    this.$refs.commandSearchInput.focus();
                    this.$refs.commandSearchInput.select();
                }
            });
        },

        closeCommandBar() {
            this.commandOpen = false;
            this.searchLoading = false;
            window.clearTimeout(this.searchDebounceTimer);
        },

        toggleActivityCenter() {
            if (this.activityOpen) {
                this.closeActivityCenter();
                return;
            }

            this.openActivityCenter();
        },

        openActivityCenter() {
            this.activityOpen = true;
            this.commandOpen = false;
            this.saveViewOpen = false;
            this.sidebarOpen = false;
            this.fetchActivity();
        },

        closeActivityCenter() {
            this.activityOpen = false;
        },

        setSearchQuery(value) {
            this.searchQuery = value;
            window.clearTimeout(this.searchDebounceTimer);
            this.searchDebounceTimer = window.setTimeout(() => {
                this.fetchSearch();
            }, 180);
        },

        async fetchSearch() {
            const requestId = ++this.searchRequestId;
            const query = String(this.searchQuery || '').trim();
            this.searchLoading = true;
            this.searchError = null;

            try {
                const response = await window.axios.get(config.searchEndpoint, {
                    params: { q: query },
                });

                if (requestId !== this.searchRequestId) {
                    return;
                }

                this.searchResults = response.data || {
                    query,
                    sections: [],
                    note: '',
                    total_items: 0,
                };

                const flattened = this.flattenedResults();
                this.selectedIndex = flattened.length > 0 ? 0 : -1;

                this.$nextTick(() => this.scrollSelectedIntoView());
            } catch (error) {
                if (requestId !== this.searchRequestId) {
                    return;
                }

                this.searchResults = {
                    query,
                    sections: [],
                    note: '',
                    total_items: 0,
                };
                this.selectedIndex = -1;
                this.searchError = error?.response?.data?.message || 'Search is temporarily unavailable.';
            } finally {
                if (requestId === this.searchRequestId) {
                    this.searchLoading = false;
                }
            }
        },

        flattenedResults() {
            return (this.searchResults.sections || []).flatMap((section) =>
                (section.items || []).map((item) => ({
                    ...item,
                    section_label: section.label,
                })),
            );
        },

        selectedResult() {
            const flattened = this.flattenedResults();

            if (flattened.length === 0) {
                return null;
            }

            if (this.selectedIndex < 0 || this.selectedIndex >= flattened.length) {
                return flattened[0];
            }

            return flattened[this.selectedIndex];
        },

        moveSelection(direction) {
            const flattened = this.flattenedResults();

            if (flattened.length === 0) {
                this.selectedIndex = -1;
                return;
            }

            if (this.selectedIndex < 0) {
                this.selectedIndex = 0;
            } else {
                const lastIndex = flattened.length - 1;
                this.selectedIndex = direction > 0
                    ? (this.selectedIndex >= lastIndex ? 0 : this.selectedIndex + 1)
                    : (this.selectedIndex <= 0 ? lastIndex : this.selectedIndex - 1);
            }

            this.$nextTick(() => this.scrollSelectedIntoView());
        },

        selectResultByKey(key) {
            const index = this.flattenedResults().findIndex((item) => item.key === key);

            if (index >= 0) {
                this.selectedIndex = index;
            }
        },

        isSelected(key) {
            return this.selectedResult()?.key === key;
        },

        openSelectedResult() {
            const item = this.selectedResult();

            if (item?.href) {
                this.navigateTo(item.href);
            }
        },

        navigateTo(href) {
            if (!href) {
                return;
            }

            this.closeTransientSurfaces();

            if (window.Livewire && typeof window.Livewire.navigate === 'function') {
                window.Livewire.navigate(href);
                return;
            }

            window.location.assign(href);
        },

        scrollSelectedIntoView() {
            if (!this.$refs.commandResults) {
                return;
            }

            const selected = this.$refs.commandResults.querySelector('[data-command-item-current="true"]');

            if (selected) {
                selected.scrollIntoView({
                    block: 'nearest',
                });
            }
        },

        async fetchActivity(silent = false) {
            this.activityError = null;
            this.activityLoading = !silent;

            try {
                const response = await window.axios.get(config.activityEndpoint);
                this.activity = response.data || this.activity;
                this.activityLoaded = true;
            } catch (error) {
                this.activityError = error?.response?.data?.message || 'Activity is temporarily unavailable.';
            } finally {
                this.activityLoading = false;
            }
        },

        activityCount() {
            return Number(this.activity?.attention_total || 0);
        },

        badgeClasses(tone) {
            return {
                neutral: 'backend-badge backend-badge-neutral',
                info: 'backend-badge backend-badge-info',
                success: 'backend-badge backend-badge-success',
                warning: 'backend-badge backend-badge-warning',
                danger: 'backend-badge backend-badge-danger',
                ai: 'backend-badge backend-badge-ai',
                review: 'backend-badge backend-badge-review',
            }[tone] || 'backend-badge backend-badge-neutral';
        },

        itemClasses(tone, selected = false) {
            const base = selected
                ? 'border-blue-500/50 bg-blue-500/10'
                : 'border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.54)] hover:border-blue-500/30 hover:bg-[rgba(17,24,39,0.9)]';

            const accents = {
                neutral: 'text-gray-100',
                info: 'text-blue-50',
                success: 'text-emerald-50',
                warning: 'text-amber-50',
                danger: 'text-red-50',
                ai: 'text-cyan-50',
                review: 'text-indigo-50',
            };

            return `${base} ${accents[tone] || accents.neutral}`;
        },

        formatGeneratedAt() {
            if (!this.activity?.generated_at) {
                return 'Activity not loaded yet';
            }

            return new Date(this.activity.generated_at).toLocaleString();
        },

        currentUrl() {
            return `${window.location.pathname}${window.location.search}`;
        },
    };
};
