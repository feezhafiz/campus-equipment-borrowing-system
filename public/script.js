// Interaksi borang dalam browser. PHP tetap menyemak input pada server.
'use strict';

const borrowDate = document.getElementById('borrow_date');
const returnDate = document.getElementById('expected_return_date');

const returnDateError = document.getElementById('return_date_error');

function formatDate(value) {
    return new Date(`${value}T00:00:00Z`).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
}

if (borrowDate && returnDate && returnDateError) {
    function updateReturnDate() {
        // Format input date ialah YYYY-MM-DD, jadi boleh dibandingkan terus.
        if (borrowDate.value) {
            returnDate.min = borrowDate.value;
            const latest = new Date(`${borrowDate.value}T00:00:00Z`);
            latest.setUTCDate(latest.getUTCDate() + Number(returnDate.dataset.maxDays));
            returnDate.max = latest.toISOString().slice(0, 10);
        } else {
            returnDate.removeAttribute('min');
            returnDate.removeAttribute('max');
        }

        // Terangkan terus di bawah medan, bukan hanya semasa borang dihantar.
        let message = '';
        if (borrowDate.value && returnDate.value) {
            if (returnDate.value < borrowDate.value) {
                message = 'The return date cannot be before the borrowing date.';
            } else if (returnDate.max && returnDate.value > returnDate.max) {
                message = `Return by ${formatDate(returnDate.max)} at the latest (${returnDate.dataset.maxDays} days).`;
            }
        }

        returnDate.setCustomValidity(message);
        returnDateError.textContent = message;
        returnDateError.hidden = !message;
        if (message) {
            returnDate.setAttribute('aria-invalid', 'true');
        } else if (borrowDate.value && returnDate.value) {
            returnDate.removeAttribute('aria-invalid');
        }
    }

    borrowDate.addEventListener('input', updateReturnDate);
    borrowDate.addEventListener('change', updateReturnDate);
    returnDate.addEventListener('input', updateReturnDate);
    returnDate.addEventListener('change', updateReturnDate);
    updateReturnDate();
}

const purpose = document.getElementById('purpose');
const purposeCount = document.getElementById('purpose_count');

if (purpose && purposeCount) {
    function updatePurposeCount() {
        purposeCount.textContent = `${purpose.value.length} / ${purpose.maxLength} characters`;
    }

    purposeCount.hidden = false;
    purpose.addEventListener('input', updatePurposeCount);
    updatePurposeCount();
}

// Senarai tapisan dihantar terus apabila pilihan berubah.
document.querySelectorAll('[data-autosubmit]').forEach((select) => {
    select.addEventListener('change', () => select.form.submit());
});

// Papar stok sebaik sahaja peralatan dan kedua-dua tarikh dipilih.
const equipmentSelect = document.getElementById('equipment_id');
const liveStock = document.getElementById('live_stock');

if (equipmentSelect && liveStock && borrowDate && returnDate) {
    let pending = null;

    async function checkStock() {
        // Batalkan semakan lama supaya jawapan lambat tidak menggantikan yang baharu.
        pending?.abort();
        const from = borrowDate.value;
        const to = returnDate.value;

        if (!equipmentSelect.value || !from || !to || !borrowDate.validity.valid || !returnDate.validity.valid) {
            liveStock.hidden = true;
            return;
        }

        const request = new AbortController();
        pending = request;
        liveStock.hidden = false;
        liveStock.className = 'span-all live-stock checking';
        liveStock.textContent = 'Checking availability\u2026';

        try {
            const response = await fetch(
                `${equipmentSelect.dataset.availability}/${equipmentSelect.value}/availability?${new URLSearchParams({ from, to })}`,
                { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: request.signal },
            );
            if (!response.ok) {
                throw new Error(`Status ${response.status}`);
            }
            const { available, quantity } = await response.json();
            const level = !available ? ' none' : (available < quantity / 2 ? ' short' : '');
            liveStock.className = `span-all live-stock${level}`;
            liveStock.textContent = available
                ? `${available} of ${quantity} available for these dates.`
                : 'Fully booked for these dates. Try other dates or another item.';
        } catch (error) {
            // Semakan ini hanya bantuan; server tetap menyemak semasa borang dihantar.
            if (error.name !== 'AbortError') {
                liveStock.hidden = true;
            }
        }
    }

    [equipmentSelect, borrowDate, returnDate].forEach((field) => field.addEventListener('change', checkStock));

    // Pautan kalendar mengikut peralatan yang dipilih.
    const calendarLink = document.getElementById('calendar_link');
    if (calendarLink) {
        equipmentSelect.addEventListener('change', () => {
            calendarLink.hidden = !equipmentSelect.value;
            calendarLink.href = `${calendarLink.dataset.base}/${equipmentSelect.value}`;
        });
    }
    checkStock();
}

// Butang Show/Hide pada setiap medan password.
document.querySelectorAll('input[type="password"]').forEach((input) => {
    const label = document.querySelector(`label[for="${input.id}"]`).textContent.toLowerCase();
    const box = document.createElement('span');
    const toggle = document.createElement('button');
    const hadFocus = document.activeElement === input;

    box.className = 'password-box';
    toggle.type = 'button';
    toggle.textContent = 'Show';
    toggle.setAttribute('aria-label', `Show ${label}`);
    input.before(box);
    box.append(input, toggle);
    if (hadFocus) {
        input.focus();
    }

    toggle.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        toggle.textContent = show ? 'Hide' : 'Show';
        toggle.setAttribute('aria-label', `${show ? 'Hide' : 'Show'} ${label}`);
    });
});

// Dialog pengesahan sebelum tindakan yang tidak boleh diubah. Pengesahan boleh diletak pada
// borang atau pada satu butang sahaja (contohnya Approve), dan nilai butang itu dikekalkan.
function askConfirmation(form, source, submitter) {
    const dialog = document.createElement('dialog');
    const title = document.createElement('h2');
    const text = document.createElement('p');
    const buttons = document.createElement('div');
    const cancel = document.createElement('button');
    const accept = document.createElement('button');

    dialog.className = 'confirm';
    title.id = 'confirm_title';
    dialog.setAttribute('aria-labelledby', title.id);
    title.textContent = source.dataset.confirm;
    text.textContent = source.dataset.confirmText;
    cancel.type = accept.type = 'button';
    cancel.className = 'button secondary';
    cancel.textContent = 'Cancel';
    accept.className = 'confirmDanger' in source.dataset ? 'button danger' : 'button';
    accept.textContent = (submitter ?? form.querySelector('button[type="submit"]')).textContent;
    buttons.append(cancel, accept);
    dialog.append(title, text, buttons);
    document.body.append(dialog);

    cancel.addEventListener('click', () => dialog.close());
    accept.addEventListener('click', () => {
        form.dataset.confirmed = 'yes';
        dialog.close();
        if (submitter) {
            form.requestSubmit(submitter);
        } else {
            form.requestSubmit();
        }
    });
    dialog.addEventListener('close', () => dialog.remove());
    dialog.showModal();
}

// Sahkan jika perlu, kemudian elak borang dihantar dua kali.
document.querySelectorAll('form[method="post"]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (form.dataset.sending) {
            event.preventDefault();
            return;
        }
        const source = event.submitter?.dataset.confirm ? event.submitter : form;
        if (source.dataset.confirm && !form.dataset.confirmed) {
            event.preventDefault();
            askConfirmation(form, source, event.submitter);
            return;
        }
        form.dataset.sending = 'yes';
        (event.submitter ?? form.querySelector('.button[type="submit"]'))?.classList.add('busy');
    });
});

// Pulihkan borang apabila pengguna kembali dengan butang Back.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        document.querySelectorAll('form[data-sending]').forEach((form) => {
            delete form.dataset.sending;
            delete form.dataset.confirmed;
        });
        document.querySelectorAll('.busy').forEach((button) => button.classList.remove('busy'));
    }
});

// Salin password sementara ke clipboard.
document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            button.textContent = 'Copied';
        } catch {
            button.textContent = 'Select and copy';
        }
    });
});

// Pratonton gambar peralatan sebelum disimpan.
document.querySelectorAll('input[data-preview]').forEach((input) => {
    const preview = document.getElementById(input.dataset.preview);
    const original = preview.getAttribute('src');
    let url = null;

    input.addEventListener('change', () => {
        if (url) {
            URL.revokeObjectURL(url);
        }
        url = input.files[0] ? URL.createObjectURL(input.files[0]) : null;
        preview.src = url ?? original;
        preview.hidden = !preview.getAttribute('src');
    });
});

// Menu akaun (skrin kecil): tutup apabila klik di luar atau tekan Escape.
const accountMenu = document.querySelector('.account-menu');

if (accountMenu) {
    document.addEventListener('click', (event) => {
        if (accountMenu.open && !accountMenu.contains(event.target)) {
            accountMenu.open = false;
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && accountMenu.open) {
            accountMenu.open = false;
            accountMenu.querySelector('summary').focus();
        }
    });
}
