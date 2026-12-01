(() => {
    'use strict';

    const DB_NAME = 'titipin-private-v1';
    const DB_VERSION = 1;
    const QUEUE_STORE = 'queue';
    const REFERENCE_STORE = 'reference';
    const currentUserId = document.body?.dataset.userId || null;
    let installPrompt = null;
    let updateApproved = false;
    let cachedReference = null;

    const openDatabase = () => new Promise((resolve, reject) => {
        if (!('indexedDB' in window)) {
            reject(new Error('Penyimpanan lokal tidak tersedia di browser ini.'));
            return;
        }
        const request = indexedDB.open(DB_NAME, DB_VERSION);
        request.onupgradeneeded = () => {
            const database = request.result;
            if (!database.objectStoreNames.contains(QUEUE_STORE)) {
                database.createObjectStore(QUEUE_STORE, { keyPath: 'id' });
            }
            if (!database.objectStoreNames.contains(REFERENCE_STORE)) {
                database.createObjectStore(REFERENCE_STORE, { keyPath: 'key' });
            }
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error || new Error('Database lokal gagal dibuka.'));
    });

    const withStore = async (storeName, mode, action) => {
        const database = await openDatabase();
        return new Promise((resolve, reject) => {
            const transaction = database.transaction(storeName, mode);
            const store = transaction.objectStore(storeName);
            let result;
            try {
                result = action(store);
            } catch (error) {
                database.close();
                reject(error);
                return;
            }
            transaction.oncomplete = () => {
                database.close();
                resolve(result);
            };
            transaction.onerror = () => {
                database.close();
                reject(transaction.error || new Error('Perubahan lokal gagal disimpan.'));
            };
            transaction.onabort = () => {
                database.close();
                reject(transaction.error || new Error('Perubahan lokal dibatalkan.'));
            };
        });
    };

    const allRecords = async (storeName) => {
        const database = await openDatabase();
        return new Promise((resolve, reject) => {
            const transaction = database.transaction(storeName, 'readonly');
            const request = transaction.objectStore(storeName).getAll();
            request.onsuccess = () => resolve(request.result || []);
            request.onerror = () => reject(request.error);
            transaction.oncomplete = () => database.close();
            transaction.onerror = () => {
                database.close();
                reject(transaction.error);
            };
        });
    };

    const queueRecord = (record) => withStore(QUEUE_STORE, 'readwrite', (store) => store.put(record));
    const deleteQueuedRecord = (id) => withStore(QUEUE_STORE, 'readwrite', (store) => store.delete(id));
    const storeReference = (value) => withStore(REFERENCE_STORE, 'readwrite', (store) => store.put(value));
    const getReference = async () => (await allRecords(REFERENCE_STORE)).find((item) => item.key === 'master-data') || null;

    const toast = (message, kind = '') => {
        const region = document.getElementById('toastRegion');
        if (!region) return;
        const item = document.createElement('div');
        item.className = `toast ${kind}`.trim();
        item.textContent = message;
        region.append(item);
        window.setTimeout(() => item.remove(), 5200);
    };

    const updateConnection = async () => {
        const pill = document.getElementById('connectionStatus');
        const text = document.getElementById('connectionText');
        if (pill && text) {
            const online = navigator.onLine;
            pill.classList.toggle('connection-offline', !online);
            text.textContent = online ? 'Online' : 'Mode offline';
        }
        await updateQueueDisplay();
    };

    const queuedForCurrentUser = async () => {
        const records = await allRecords(QUEUE_STORE).catch(() => []);
        const reference = await getReference().catch(() => null);
        const ownerId = currentUserId || reference?.owner_id;
        return records
            .filter((record) => !ownerId || String(record.owner_id) === String(ownerId))
            .sort((a, b) => a.created_at.localeCompare(b.created_at));
    };

    const updateQueueDisplay = async () => {
        const records = await queuedForCurrentUser().catch(() => []);
        const pending = records.filter((record) => record.status !== 'synced');
        const text = document.getElementById('connectionText');
        if (text && pending.length) {
            text.textContent = navigator.onLine ? `${pending.length} menunggu sinkron` : `${pending.length} transaksi tersimpan`;
        }
        const summary = document.querySelector('[data-queue-summary]');
        if (summary) {
            summary.textContent = pending.length
                ? `${pending.length} transaksi tersimpan di antrean pada perangkat ini.`
                : 'Antrean sinkronisasi kosong.';
        }
        renderQueue(records);
    };

    const renderQueue = (records) => {
        const list = document.querySelector('[data-queue-list]');
        if (!list) return;
        list.replaceChildren();
        const visibleRecords = records.filter((record) => record.status !== 'synced');
        if (!visibleRecords.length) {
            const empty = document.createElement('div');
            empty.className = 'empty-state compact';
            empty.textContent = 'Belum ada transaksi offline.';
            list.append(empty);
            return;
        }
        visibleRecords.forEach((record) => {
            const row = document.createElement('div');
            row.className = 'queue-row';
            const icon = document.createElement('span');
            icon.className = 'queue-type-icon';
            icon.textContent = record.type === 'sale' ? '▤' : '▣';
            const content = document.createElement('span');
            content.className = 'queue-row-content';
            const title = document.createElement('b');
            title.textContent = record.type === 'sale' ? `Penjualan · ${record.payload.items.length} barang` : `Stock opname · ${record.payload.items.length} barang`;
            const detail = document.createElement('small');
            detail.textContent = `${record.created_at.replace('T', ' ').slice(0, 16)} · ${record.id.slice(0, 8)}`;
            content.append(title, detail);
            const status = document.createElement('span');
            status.className = `queue-status ${record.status === 'failed' ? 'failed' : ''}`;
            status.textContent = record.status === 'failed' ? 'Perlu ditinjau' : (record.status === 'syncing' ? 'Mengirim…' : 'Menunggu');
            row.append(icon, content, status);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'queue-remove';
            remove.dataset.removeQueue = record.id;
            remove.setAttribute('aria-label', 'Hapus transaksi dari antrean');
            remove.textContent = '×';
            row.append(remove);
            if (record.status === 'failed' && record.error) {
                const error = document.createElement('small');
                error.className = 'queue-error';
                error.textContent = record.error;
                row.append(error);
            }
            list.append(row);
        });
    };

    const fetchMasterData = async () => {
        if (!navigator.onLine) return getReference();
        const response = await fetch('/offline/master-data', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
            cache: 'no-store',
        });
        if (!response.ok) return getReference();
        const data = await response.json();
        const safeReference = {
            key: 'master-data',
            owner_id: data.owner_id,
            suppliers: data.suppliers,
            products: data.products,
            locations: data.locations,
            updated_at: data.updated_at,
        };
        cachedReference = { ...safeReference, csrf_token: data.csrf_token };
        await storeReference(safeReference);
        return safeReference;
    };

    const getCsrfToken = async () => {
        if (cachedReference?.csrf_token) return cachedReference.csrf_token;
        const response = await fetch('/offline/master-data', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
            cache: 'no-store',
        });
        if (!response.ok) throw new Error('Sesi berakhir. Masuk kembali untuk menyinkronkan antrean.');
        const data = await response.json();
        cachedReference = { ...data };
        return data.csrf_token;
    };

    const syncOne = async (record) => {
        const token = await getCsrfToken();
        const endpoint = record.type === 'sale' ? '/offline/sales/sync' : '/offline/opnames/sync';
        const response = await fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({ ...record.payload, idempotency_key: record.id }),
        });
        const contentType = response.headers.get('content-type') || '';
        if (response.status === 401 || response.status === 419 || response.redirected || !contentType.includes('application/json')) {
            throw new Error('Sesi tidak aktif. Masuk kembali dengan akun yang sama untuk melanjutkan sinkronisasi.');
        }
        const result = await response.json();
        if (!response.ok) {
            const detail = result.errors ? Object.values(result.errors).flat()[0] : 'Transaksi tidak dapat disinkronkan.';
            const error = new Error(detail);
            error.permanent = [403, 404, 422].includes(response.status);
            throw error;
        }
        return result;
    };

    const syncQueue = async () => {
        if (!navigator.onLine) return;
        const records = await queuedForCurrentUser();
        const eligible = records.filter((record) => record.status === 'queued' && (!record.retry_at || Date.parse(record.retry_at) <= Date.now()));
        for (const record of eligible) {
            try {
                record.status = 'syncing';
                await queueRecord(record);
                await updateQueueDisplay();
                const result = await syncOne(record);
                await deleteQueuedRecord(record.id);
                toast(`${result.document_no} berhasil disinkronkan.`);
            } catch (error) {
                record.attempts = (record.attempts || 0) + 1;
                record.status = error.permanent ? 'failed' : 'queued';
                record.error = error.message;
                const delay = Math.min(300000, 5000 * (2 ** Math.min(record.attempts, 6)));
                record.retry_at = error.permanent ? null : new Date(Date.now() + delay).toISOString();
                await queueRecord(record);
                if (error.permanent) toast(`${record.type === 'sale' ? 'Penjualan' : 'Opname'} perlu ditinjau: ${error.message}`, 'toast-error');
                else toast(error.message, 'toast-warn');
                if (!navigator.onLine || error.message.startsWith('Sesi tidak aktif')) break;
            }
        }
        await updateQueueDisplay();
    };

    const uuid = () => {
        if (crypto.randomUUID) return crypto.randomUUID();
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (char) => {
            const random = Math.random() * 16 | 0;
            return (char === 'x' ? random : (random & 3 | 8)).toString(16);
        });
    };

    const parseLineItems = (form, type) => [...form.querySelectorAll('[data-line]')].map((row) => {
        const product = row.querySelector('[data-product-select]');
        const item = {
            product_id: Number(product?.value),
            quantity: Number(row.querySelector('[data-quantity]')?.value || row.querySelector('input[name$="[quantity]"]')?.value || 0),
        };
        if (type === 'sale') item.unit_price = Number(product?.selectedOptions[0]?.dataset.price || 0);
        if (type === 'opname') {
            item.counted_quantity = Number(row.querySelector('[data-counted-quantity]')?.value || 0);
            item.system_quantity = Number(row.querySelector('[data-system-quantity]')?.value || 0);
        }
        if (type === 'receipt') {
            item.condition = row.querySelector('select[name$="[condition]"]')?.value || 'good';
            item.unit_cost = Number(row.querySelector('input[name$="[unit_cost]"]')?.value || 0);
        }
        if (type === 'return') item.condition = row.querySelector('select[name$="[condition]"]')?.value || 'good';
        return item;
    });

    const payloadFromForm = (form, type) => {
        const values = new FormData(form);
        const payload = {};
        for (const field of ['location_id', 'supplier_id', 'sold_at', 'counted_on', 'reason', 'received_on', 'notes']) {
            if (values.has(field)) payload[field] = values.get(field);
        }
        payload.items = parseLineItems(form, type);
        return payload;
    };

    const addToQueue = async (type, payload, ownerId, id = uuid()) => {
        if (!ownerId) throw new Error('Akun belum dikenali. Hubungkan ke internet lalu muat ulang aplikasi.');
        await queueRecord({
            id,
            owner_id: String(ownerId),
            type,
            payload,
            status: 'queued',
            attempts: 0,
            created_at: new Date().toISOString(),
        });
        await updateQueueDisplay();
        return id;
    };

    const handleTransactionForm = async (form, type) => {
        const payload = payloadFromForm(form, type);
        let ownerId = currentUserId;
        if (!ownerId) {
            const ref = await getReference();
            ownerId = ref?.owner_id;
        }

        if (!navigator.onLine) {
            await addToQueue(type, payload, ownerId, record.id);
            toast('Transaksi disimpan aman di antrean perangkat.');
            form.reset();
            return;
        }

        const record = {
            id: uuid(),
            owner_id: String(ownerId),
            type,
            payload,
            status: 'syncing',
            attempts: 0,
            created_at: new Date().toISOString(),
        };
        try {
            const result = await syncOne(record);
            toast(`${result.document_no} berhasil disimpan.`);
            const destination = type === 'sale' ? '/sales' : '/inventory/opnames';
            window.location.assign(destination);
        } catch (error) {
            if (error.permanent) {
                toast(error.message, 'toast-error');
                return;
            }
            await addToQueue(type, payload, ownerId);
            toast('Koneksi terputus. Transaksi masuk antrean dan akan dicoba kembali.', 'toast-warn');
            form.reset();
        }
    };

    const populateOfflineForm = async () => {
        const reference = await getReference();
        if (!reference) {
            document.querySelectorAll('[data-queue-form] select').forEach((select) => {
                const option = document.createElement('option');
                option.value = '';
                option.textContent = 'Referensi belum tersimpan — hubungkan internet lalu muat ulang';
                select.append(option);
            });
            return;
        }
        cachedReference = reference;
        document.querySelectorAll('[data-ref-locations]').forEach((select) => {
            reference.locations.forEach((location) => {
                const option = document.createElement('option');
                option.value = location.id;
                option.textContent = location.name;
                select.append(option);
            });
        });
        document.querySelectorAll('[data-ref-products]').forEach((select) => {
            reference.products.forEach((product) => {
                const option = document.createElement('option');
                option.value = product.id;
                option.textContent = `${product.name} · ${product.sku}`;
                option.dataset.price = product.selling_price;
                option.dataset.stocks = JSON.stringify(product.stocks || {});
                select.append(option);
            });
        });
        document.querySelectorAll('[data-queue-form="sale"] input[name="sold_at"]').forEach((input) => {
            input.value = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 16);
        });
        document.querySelectorAll('[data-queue-form="opname"] input[name="counted_on"]').forEach((input) => {
            input.value = new Date().toISOString().slice(0, 10);
        });
        refreshOfflineStock();
    };

    const refreshOfflineStock = () => {
        const opnameForm = document.querySelector('[data-queue-form="opname"]');
        if (!opnameForm) return;
        const locationId = opnameForm.querySelector('[name="location_id"]')?.value;
        const productSelect = opnameForm.querySelector('[name="product_id"]');
        const option = productSelect?.selectedOptions[0];
        const stockField = opnameForm.querySelector('[name="system_quantity"]');
        if (option?.dataset.stocks && locationId) {
            const stocks = JSON.parse(option.dataset.stocks);
            stockField.value = stocks[locationId] ?? 0;
        } else {
            stockField.value = '';
        }
    };

    const bindDynamicForms = () => {
        document.querySelectorAll('[data-line-form]').forEach((form) => {
            const lines = form.querySelector('[data-lines]');
            const template = form.querySelector('[data-line-template]');
            let index = lines?.querySelectorAll('[data-line]').length || 0;

            form.querySelector('[data-add-line]')?.addEventListener('click', () => {
                if (!template || !lines) return;
                const fragment = template.content.cloneNode(true);
                fragment.querySelectorAll('[name]').forEach((input) => {
                    input.name = input.name.replaceAll('__INDEX__', String(index));
                });
                lines.append(fragment);
                index += 1;
            });

            form.addEventListener('click', (event) => {
                const remove = event.target.closest('[data-remove-line]');
                if (!remove) return;
                const rows = form.querySelectorAll('[data-line]');
                if (rows.length === 1) {
                    rows[0].querySelectorAll('input').forEach((input) => {
                        if (input.type !== 'hidden') input.value = '';
                    });
                    rows[0].querySelectorAll('select').forEach((select) => { select.selectedIndex = 0; });
                    updateSaleTotals(form);
                    return;
                }
                remove.closest('[data-line]').remove();
                updateSaleTotals(form);
            });

            form.addEventListener('change', (event) => {
                if (event.target.matches('[data-filter-products]')) filterProducts(form, event.target.value);
                if (event.target.matches('[data-product-select], [name="location_id"]')) updateOpnameRow(form, event.target.closest('[data-line]'));
                updateSaleTotals(form);
            });
            form.addEventListener('input', (event) => {
                if (event.target.matches('[data-quantity]')) updateSaleTotals(form);
                if (event.target.matches('[data-counted-quantity]')) updateOpnameRow(form, event.target.closest('[data-line]'));
            });
            form.addEventListener('submit', (event) => {
                if (form.matches('[data-sale-form]') || form.matches('[data-opname-form]')) {
                    event.preventDefault();
                    if (!form.reportValidity()) return;
                    handleTransactionForm(form, form.matches('[data-sale-form]') ? 'sale' : 'opname');
                }
            });
        });
        updateAllOpnameRows();
    };

    const filterProducts = (form, supplierId) => {
        form.querySelectorAll('[data-product-select]').forEach((select) => {
            [...select.options].forEach((option) => {
                if (option.value && option.dataset.supplier) {
                    option.hidden = Boolean(supplierId && option.dataset.supplier !== supplierId);
                    if (option.hidden && option.selected) select.value = '';
                }
            });
        });
    };

    const updateOpnameRow = (form, row) => {
        if (!form.matches('[data-opname-form]') || !row) return;
        const locationId = form.querySelector('[name="location_id"]')?.value;
        const product = row.querySelector('[data-opname-product]');
        const option = product?.selectedOptions[0];
        let stocks = {};
        try { stocks = JSON.parse(option?.dataset.stocks || '{}'); } catch { stocks = {}; }
        const systemQuantity = Number(stocks[locationId] || 0);
        const systemLabel = row.querySelector('.system-stock');
        const hidden = row.querySelector('[data-system-quantity]');
        const counted = row.querySelector('[data-counted-quantity]');
        const variance = row.querySelector('.variance-value');
        if (systemLabel) systemLabel.textContent = option?.value ? `${systemQuantity} unit` : 'Pilih barang';
        if (hidden) hidden.value = option?.value ? String(systemQuantity) : '';
        if (counted?.value !== '' && variance) {
            const difference = Number(counted.value) - systemQuantity;
            variance.textContent = `${difference > 0 ? '+' : ''}${difference}`;
            variance.classList.toggle('text-positive', difference > 0);
            variance.classList.toggle('text-negative', difference < 0);
        } else if (variance) {
            variance.textContent = '—';
            variance.classList.remove('text-positive', 'text-negative');
        }
    };

    const updateAllOpnameRows = () => {
        document.querySelectorAll('[data-opname-form]').forEach((form) => {
            form.querySelectorAll('[data-line]').forEach((row) => updateOpnameRow(form, row));
        });
    };

    const formatRupiah = (value) => `Rp ${new Intl.NumberFormat('id-ID').format(value)}`;
    const updateSaleTotals = (form) => {
        if (!form.matches('[data-sale-form]')) return;
        let total = 0;
        form.querySelectorAll('[data-line]').forEach((row) => {
            const select = row.querySelector('[data-product-select]');
            const price = Number(select?.selectedOptions[0]?.dataset.price || 0);
            const quantity = Number(row.querySelector('[data-quantity]')?.value || 0);
            total += price * quantity;
            const priceLabel = row.querySelector('.line-unit-price');
            const subtotalLabel = row.querySelector('.line-subtotal');
            if (priceLabel) priceLabel.textContent = price ? formatRupiah(price) : 'Pilih barang';
            if (subtotalLabel) subtotalLabel.textContent = price ? formatRupiah(price * quantity) : '—';
        });
        const output = form.querySelector('[data-sale-total]');
        if (output) output.textContent = formatRupiah(total);
    };

    const clearLocalData = async () => {
        if ('indexedDB' in window) {
            await withStore(QUEUE_STORE, 'readwrite', (store) => store.clear());
            await withStore(REFERENCE_STORE, 'readwrite', (store) => store.clear());
        }
        if ('serviceWorker' in navigator) {
            const registration = await navigator.serviceWorker.getRegistration();
            registration?.active?.postMessage({ type: 'CLEAR_PRIVATE_DATA' });
        }
    };

    const bindNavigation = () => {
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('mobileBackdrop');
        const toggle = document.getElementById('menuToggle');
        toggle?.addEventListener('click', () => {
            sidebar?.classList.toggle('open');
            backdrop?.classList.toggle('show');
        });
        backdrop?.addEventListener('click', () => {
            sidebar?.classList.remove('open');
            backdrop.classList.remove('show');
        });
        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!window.confirm(form.dataset.confirm)) event.preventDefault();
            });
        });
        document.querySelectorAll('[data-toggle-password]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = button.parentElement.querySelector('input');
                if (!input) return;
                input.type = input.type === 'password' ? 'text' : 'password';
            });
            document.querySelectorAll('[data-dismiss-alert]').forEach((button) => {
                button.addEventListener('click', () => button.parentElement.remove());
            });
        });
        document.querySelectorAll('[data-clear-local]').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                if (form.dataset.localCleared === 'true') return;
                event.preventDefault();
                form.dataset.localCleared = 'true';
                await clearLocalData();
                form.requestSubmit();
            });
        });
    };

    const bindOfflinePage = async () => {
        const page = document.querySelector('[data-offline-page]');
        if (!page) return;
        if (navigator.onLine) await fetchMasterData().catch(() => null);
        await populateOfflineForm();
        document.querySelectorAll('[data-offline-tab]').forEach((button) => {
            button.addEventListener('click', () => {
                document.querySelectorAll('[data-offline-tab]').forEach((tab) => tab.classList.toggle('active', tab === button));
                document.querySelectorAll('[data-offline-panel]').forEach((panel) => panel.classList.toggle('hidden', panel.dataset.offlinePanel !== button.dataset.offlineTab));
            });
        });
        document.querySelectorAll('[data-queue-form]').forEach((form) => {
            form.addEventListener('change', (event) => {
                if (event.target.matches('[name="location_id"], [name="product_id"]')) refreshOfflineStock();
                const product = form.querySelector('[name="product_id"]')?.selectedOptions[0];
                const price = document.querySelector('[data-offline-price]');
                if (price && product?.dataset.price) price.textContent = formatRupiah(Number(product.dataset.price));
            });
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (!form.reportValidity()) return;
                const type = form.dataset.queueForm;
                const values = new FormData(form);
                const reference = await getReference();
                if (!reference?.owner_id) {
                    toast('Data referensi akun belum tersimpan. Hubungkan internet terlebih dahulu.', 'toast-error');
                    return;
                }
                const payload = {
                    location_id: Number(values.get('location_id')),
                    items: [{
                        product_id: Number(values.get('product_id')),
                        ...(type === 'sale'
                            ? { quantity: Number(values.get('quantity')), unit_price: Number(form.querySelector('[name="product_id"]').selectedOptions[0]?.dataset.price || 0) }
                            : {
                                counted_quantity: Number(values.get('counted_quantity')),
                                system_quantity: Number(values.get('system_quantity')),
                            }),
                    }],
                    ...(type === 'sale' ? { sold_at: values.get('sold_at') } : {
                        counted_on: values.get('counted_on'),
                        reason: values.get('reason'),
                    }),
                };
                try {
                    await addToQueue(type, payload, reference.owner_id);
                    form.reset();
                    populateOfflineForm();
                    toast('Tersimpan di perangkat. Akan dikirim saat online.');
                } catch (error) {
                    toast(error.message, 'toast-error');
                }
            });
        });
        document.querySelector('[data-sync-now]')?.addEventListener('click', syncQueue);
        document.querySelector('[data-queue-list]')?.addEventListener('click', async (event) => {
            const button = event.target.closest('[data-remove-queue]');
            if (!button) return;
            await deleteQueuedRecord(button.dataset.removeQueue);
            await updateQueueDisplay();
        });
    };

    const bindPwa = () => {
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/service-worker.js', { scope: '/' }).then((registration) => {
                if (registration.waiting && navigator.serviceWorker.controller) showUpdatePrompt(registration);
                registration.addEventListener('updatefound', () => {
                    const installing = registration.installing;
                    installing?.addEventListener('statechange', () => {
                        if (installing.state === 'installed' && navigator.serviceWorker.controller) showUpdatePrompt(registration);
                    });
                });
                navigator.serviceWorker.addEventListener('controllerchange', () => {
                    if (updateApproved) {
                        updateApproved = false;
                        sessionStorage.setItem('titipin-reloaded', '1');
                        window.location.reload();
                    }
                });
            }).catch((error) => console.error('Service worker gagal didaftarkan:', error));
        }

        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            installPrompt = event;
            const button = document.querySelector('[data-install-pwa]');
            if (button) button.hidden = false;
        });
        document.querySelectorAll('[data-install-pwa]').forEach((button) => {
            button.addEventListener('click', async () => {
                if (!installPrompt) return;
                installPrompt.prompt();
                await installPrompt.userChoice;
                installPrompt = null;
                button.hidden = true;
            });
        });
    };

    const showUpdatePrompt = (registration) => {
        if (document.querySelector('[data-update-banner]')) return;
        const banner = document.createElement('div');
        banner.className = 'update-banner';
        banner.dataset.updateBanner = 'true';
        const message = document.createElement('span');
        message.textContent = 'Versi baru tersedia.';
        const button = document.createElement('button');
        button.textContent = 'Muat ulang';
        button.addEventListener('click', () => {
            updateApproved = true;
            registration.waiting?.postMessage({ type: 'SKIP_WAITING' });
        });
        banner.append(message, button);
        document.body.append(banner);
    };

    const selectBarcode = (form, code) => {
        const selects = form.querySelectorAll('[data-product-select]');
        for (const select of selects) {
            const option = [...select.options].find((item) => item.dataset.barcode && item.dataset.barcode === code);
            if (option) {
                select.value = option.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                return true;
            }
        }
        return false;
    };

    const bindBarcode = () => {
        document.querySelectorAll('[data-barcode-input]').forEach((input) => {
            input.addEventListener('change', () => {
                const form = input.closest('form') || document;
                if (!selectBarcode(form, input.value.trim())) toast('Barcode tidak ditemukan pada katalog barang.', 'toast-warn');
                else input.value = '';
            });
        });
        document.querySelectorAll('[data-offline-barcode-input]').forEach((input) => {
            input.addEventListener('change', () => {
                const code = input.value.trim();
                const select = document.querySelector('[data-queue-form="sale"] [name="product_id"]');
                const option = [...(select?.options || [])].find((item) => item.dataset.barcode === code);
                if (option) {
                    select.value = option.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    input.value = '';
                } else toast('Barcode tidak ditemukan pada katalog offline.', 'toast-warn');
            });
        });
        document.querySelectorAll('[data-scan-barcode]').forEach((button) => {
            button.addEventListener('click', async () => {
                if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) {
                    toast('Pemindaian kamera tidak didukung browser ini. Gunakan input barcode.', 'toast-warn');
                    return;
                }
                let stream;
                const dialog = document.createElement('dialog');
                dialog.className = 'scanner-dialog';
                const heading = document.createElement('div');
                heading.className = 'scanner-dialog-head';
                const title = document.createElement('b');
                title.textContent = 'Arahkan kamera ke barcode';
                const close = document.createElement('button');
                close.type = 'button';
                close.className = 'button button-soft button-small';
                close.textContent = 'Tutup';
                const video = document.createElement('video');
                video.autoplay = true;
                video.playsInline = true;
                heading.append(title, close);
                dialog.append(heading, video);
                document.body.append(dialog);
                const stop = () => {
                    stream?.getTracks().forEach((track) => track.stop());
                    dialog.close();
                    dialog.remove();
                };
                close.addEventListener('click', stop);
                dialog.addEventListener('cancel', stop, { once: true });
                try {
                    stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                    video.srcObject = stream;
                    dialog.showModal();
                    const detector = new BarcodeDetector({ formats: ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'qr_code'] });
                    const scan = async () => {
                        if (!dialog.open) return;
                        try {
                            const codes = await detector.detect(video);
                            if (codes.length) {
                                const form = button.closest('form') || document;
                                const matched = selectBarcode(form, codes[0].rawValue);
                                const offlineSelect = document.querySelector('[data-queue-form="sale"] [name="product_id"]');
                                if (button.closest('[data-queue-form="sale"]') && offlineSelect) {
                                    const option = [...offlineSelect.options].find((item) => item.dataset.barcode === codes[0].rawValue);
                                    if (option) {
                                        offlineSelect.value = option.value;
                                        offlineSelect.dispatchEvent(new Event('change', { bubbles: true }));
                                    }
                                }
                                if (matched || offlineSelect?.selectedOptions[0]?.dataset.barcode === codes[0].rawValue) {
                                    toast('Barcode berhasil dipindai.');
                                    stop();
                                    return;
                                }
                            }
                        } catch (error) {
                            console.error('Pemindaian barcode gagal:', error);
                        }
                        window.requestAnimationFrame(scan);
                    };
                    window.requestAnimationFrame(scan);
                } catch (error) {
                    stop();
                    toast(error.name === 'NotAllowedError' ? 'Izin kamera ditolak. Gunakan input barcode.' : 'Kamera tidak dapat dibuka. Pastikan aplikasi memakai HTTPS.', 'toast-error');
                }
            });
        });
    };

    document.addEventListener('DOMContentLoaded', async () => {
        bindNavigation();
        bindDynamicForms();
        bindPwa();
        bindBarcode();
        window.addEventListener('online', async () => {
            await updateConnection();
            await fetchMasterData().catch(() => null);
            await syncQueue();
        });
        window.addEventListener('offline', updateConnection);
        document.querySelector('[data-sync-now]')?.addEventListener('click', syncQueue);
        await updateConnection();
        if (currentUserId) {
            await fetchMasterData().catch(() => null);
            if (navigator.onLine) syncQueue();
        }
        await bindOfflinePage();
        window.setInterval(() => {
            if (navigator.onLine) syncQueue();
        }, 30000);
    });
})();
