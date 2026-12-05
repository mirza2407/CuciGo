export function orderWizard() {
    let root;
let currentSearch;
let phoneRequest;
let phoneTimer;
    const rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

    return {
        step: 1,
        customerMode: 'existing',
        customerId: '',
        customerName: '',
        newName: '',
newPhone: '',
phoneStatus: 'idle',
phoneError: '',
duplicateCustomer: null,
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
this.newPhone = values.newPhone || '';

if (this.customerMode === 'new' && this.newPhone) {
    this.phoneChanged(this.newPhone);
}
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


normalizePhone(value) {
    let phone = value.trim().replace(/[\s().-]+/gu, '');

    if (phone.startsWith('+')) return phone.slice(1);
    if (phone.startsWith('00')) return phone.slice(2);
    if (phone.startsWith('0')) return '62' + phone.slice(1);
    if (phone.startsWith('8')) return '62' + phone;

    return phone;
},

phoneChanged(value) {
    clearTimeout(phoneTimer);
    phoneRequest?.abort();

    this.newPhone = value;
    this.duplicateCustomer = null;
    this.phoneError = '';

    const phone = this.normalizePhone(value);

    if (!value.trim()) {
        this.phoneStatus = 'idle';
        return;
    }

    if (!/^628[0-9]{8,11}$/.test(phone)) {
        this.phoneStatus = 'invalid';
        this.phoneError = 'Masukkan nomor WhatsApp Indonesia yang valid.';
        return;
    }

    this.phoneStatus = 'pending';

    phoneTimer = setTimeout(() => this.checkPhone(), 350);
},

async checkPhone() {
    clearTimeout(phoneTimer);
    phoneRequest?.abort();

    const phone = this.normalizePhone(this.newPhone);

    if (!/^628[0-9]{8,11}$/.test(phone)) return false;

    const controller = new AbortController();
    phoneRequest = controller;

    this.phoneStatus = 'pending';
    this.phoneError = '';
    this.duplicateCustomer = null;

    try {
        const response = await fetch(root.dataset.checkPhone, {
            method: 'POST',
            signal: controller.signal,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': root.querySelector(
                    'input[name="_token"]'
                ).value
            },
            body: JSON.stringify({ phone }),
        });

        if (!response.ok) {
            throw new Error('Phone check failed');
        }

        const { customer } = await response.json();

        if (
            controller.signal.aborted ||
            phone !== this.normalizePhone(this.newPhone)
        ) return false;

        this.duplicateCustomer = customer;

        this.phoneStatus = customer
            ? 'duplicate'
            : 'available';

        this.phoneError = customer
            ? 'Nomor WhatsApp sudah terdaftar. Silakan pilih pelanggan lama.'
            : '';

        return !customer;

    } catch (error) {
        if (controller.signal.aborted) return false;

        this.phoneStatus = 'failed';
        this.phoneError = 'Nomor gagal diperiksa. Silakan coba lagi.';

        return false;
    }
},

useRegisteredCustomer() {
    if (!this.duplicateCustomer) return;

    const customer = this.duplicateCustomer;

    if (!this.results.some(item => item.id === customer.id)) {
        this.results.unshift(customer);
    }

    this.customerMode = 'existing';
    this.selectCustomer(customer);
},


        async next() {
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

            if (this.step === 1 && this.customerMode === 'new') {
    if (this.phoneStatus === 'pending') return;

    if (
        !await this.checkPhone() ||
        this.customerMode !== 'new' ||
        this.step !== 1
    ) return;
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
