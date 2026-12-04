export function orderWizard() {
    let root;
    let currentSearch;
    const rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

    return {
        step: 1,
        customerMode: 'existing',
        customerId: '',
        customerName: '',
        newName: '',
        searchTerm: '',
        results: [],
        searchMessage: '',
        customerError: '',
        serviceId: '',
        services: [],
        weight: '',
        estimateDate: '',
        estimateTime: '',
        notes: '',
        submitting: false,
        init() {
            root = this.$el;
            const values = JSON.parse(root.dataset.values);
            this.step = values.step;
            this.customerMode = values.mode;
            this.customerId = String(values.customerId);
            this.results = values.customers;
            this.services = values.services;
            this.serviceId = String(values.serviceId);
            this.weight = String(values.weight);
            this.estimateDate = values.estimateDate;
            this.estimateTime = values.estimateTime;
            this.notes = values.notes;
            this.newName = values.newName;
            this.customerName = values.selectedName;
        },
        selectCustomer(customer) {
            this.customerId = String(customer.id);
            this.customerName = customer.name;
            this.customerError = '';
        },
        async search() {
            currentSearch?.abort();
            const controller = new AbortController();
            currentSearch = controller;
            this.searchMessage = 'Mencari pelanggan…';
            try {
                const url = new URL(root.dataset.search, window.location.origin);
                url.searchParams.set('q', this.searchTerm.trim());
                const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('Search request failed');
                const results = await response.json();
                if (!controller.signal.aborted) {
                    this.results = results;
                    this.searchMessage = results.length ? '' : 'Pelanggan tidak ditemukan.';
                }
            } catch (error) {
                if (error.name !== 'AbortError') this.searchMessage = 'Pelanggan gagal dimuat. Coba lagi.';
            }
        },
        next() {
            if (this.step === 1 && this.customerMode === 'existing' && !this.customerId) {
                this.customerError = 'Pilih pelanggan sebelum melanjutkan.';
                this.$refs.customerSearch.focus();
                return;
            }
            if (this.step === 2) {
                const validWeight = this.weightHundredths >= 1 && this.weightHundredths <= 100000;
                this.$refs.weight.setCustomValidity(validWeight ? '' : 'Masukkan berat 0,01–1.000 kg dengan maksimal dua angka desimal.');
            }
            const fields = root.querySelectorAll('[data-step="' + this.step + '"] input, [data-step="' + this.step + '"] select, [data-step="' + this.step + '"] textarea');
            for (const field of fields) {
                if (!field.reportValidity()) return;
            }
            this.goTo(this.step + 1);
        },
        goTo(step) {
            this.step = step;
            this.$nextTick(() => root.querySelector('[data-step="' + step + '"] h2')?.focus());
        },
        submit(event) {
            if (this.step !== 3 || this.submitting) {
                event.preventDefault();
                return;
            }
            this.submitting = true;
        },
        get service() {
            return this.services.find(({ id }) => String(id) === this.serviceId);
        },
        get weightHundredths() {
            const parsed = /^(\d{1,4})(?:[.,](\d{1,2}))?$/.exec(this.weight);
            return parsed ? Number(parsed[1]) * 100 + Number((parsed[2] ?? '').padEnd(2, '0')) : 0;
        },
        get total() {
            if (!this.service || this.weightHundredths < 1 || this.weightHundredths > 100000) return 0;
            return Math.floor((this.weightHundredths * Number(this.service.price_per_kg) + 50) / 100);
        },
        money(value) {
            return 'Rp' + rupiah.format(value ?? 0);
        },
        get estimate() {
            if (!this.estimateDate || !this.estimateTime) return '—';
            const date = new Date(this.estimateDate + 'T12:00:00+07:00');
            return new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta', day: 'numeric', month: 'short', year: 'numeric',
            }).format(date) + ', ' + this.estimateTime + ' WIB';
        },
    };
}
