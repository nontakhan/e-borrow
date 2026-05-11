(function () {
    const form = document.getElementById('borrowForm');
    const items = document.getElementById('borrowItems');
    const template = document.getElementById('borrowItemTemplate');
    const addButton = document.getElementById('addItemBtn');
    const borrowDate = document.getElementById('borrow_date');
    const dueDate = document.getElementById('due_date');

    if (window.jQuery && jQuery.fn.select2) {
        jQuery('.select2-field').each(function () {
            const field = jQuery(this);
            field.select2({
                allowClear: true,
                placeholder: field.data('placeholder') || 'เลือกข้อมูล',
                width: '100%',
            });
        });
    }

    const today = new Date().toISOString().slice(0, 10);
    borrowDate.min = today;
    dueDate.min = today;

    function updateAvailability(row) {
        const select = row.querySelector('select');
        const qty = row.querySelector('input[name="qty[]"]');
        const help = row.querySelector('.availability');
        const error = row.querySelector('.qty-error');
        const option = select.selectedOptions[0];

        error.textContent = '';

        if (!option || !option.value) {
            help.textContent = 'เลือกอุปกรณ์เพื่อดูจำนวนคงเหลือ';
            qty.removeAttribute('max');
            return true;
        }

        const available = Number(option.dataset.available || 0);
        const unit = option.dataset.unit || '';
        qty.max = String(available);
        help.textContent = `พร้อมยืม ${available} ${unit}`;

        if (Number(qty.value) > available) {
            error.textContent = 'จำนวนที่ขอยืมมากกว่าจำนวนที่พร้อมให้ยืม';
            return false;
        }

        return true;
    }

    function addItem() {
        const fragment = template.content.cloneNode(true);
        items.appendChild(fragment);
        const row = items.lastElementChild;
        updateAvailability(row);
    }

    function validateItems() {
        let valid = true;
        items.querySelectorAll('.borrow-item').forEach((row) => {
            if (!updateAvailability(row)) {
                valid = false;
            }
        });
        return valid;
    }

    addButton.addEventListener('click', addItem);

    items.addEventListener('change', (event) => {
        const row = event.target.closest('.borrow-item');
        if (row) {
            updateAvailability(row);
        }
    });

    items.addEventListener('input', (event) => {
        const row = event.target.closest('.borrow-item');
        if (row) {
            updateAvailability(row);
        }
    });

    items.addEventListener('click', (event) => {
        if (!event.target.classList.contains('remove-item')) {
            return;
        }

        if (items.querySelectorAll('.borrow-item').length <= 1) {
            return;
        }

        event.target.closest('.borrow-item').remove();
    });

    borrowDate.addEventListener('change', () => {
        dueDate.min = borrowDate.value || today;
        if (dueDate.value && dueDate.value < dueDate.min) {
            dueDate.value = dueDate.min;
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (!validateItems()) {
            Swal.fire('ตรวจสอบจำนวนอุปกรณ์', 'มีรายการที่ขอยืมเกินจำนวนที่พร้อมให้ยืม', 'warning');
            return;
        }

        const formData = new FormData(form);
        const response = await fetch(form.action, {
            method: 'POST',
            body: formData,
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
            Swal.fire('ส่งคำขอไม่สำเร็จ', result.message || 'กรุณาตรวจสอบข้อมูลอีกครั้ง', 'error');
            return;
        }

        Swal.fire({
            title: 'ส่งคำขอสำเร็จ',
            text: `เลขคำขอ ${result.request_no}`,
            icon: 'success',
            confirmButtonText: 'ดูเลขคำขอ',
        }).then(() => {
            window.location.href = result.redirect;
        });
    });

    addItem();
})();
