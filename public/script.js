// Interaksi borang dalam browser. PHP tetap menyemak input pada server.
'use strict';

const borrowDate = document.getElementById('borrow_date');
const returnDate = document.getElementById('expected_return_date');

if (borrowDate && returnDate) {
    function updateReturnDate() {
        // Format input date ialah YYYY-MM-DD, jadi boleh dibandingkan terus.
        if (borrowDate.value) {
            returnDate.min = borrowDate.value;
        } else {
            returnDate.removeAttribute('min');
        }

        const tooEarly = borrowDate.value && returnDate.value
            && returnDate.value < borrowDate.value;

        returnDate.setCustomValidity(tooEarly
            ? 'Expected return date cannot be earlier than borrowing date.'
            : '');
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
