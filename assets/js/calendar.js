(function () {
    const grid = document.getElementById('calendarGrid');
    const detail = document.getElementById('calendarDetail');
    if (!grid || !detail) {
        return;
    }

    const month = grid.dataset.month;
    const events = window.calendarEvents || [];
    const [year, monthNumber] = month.split('-').map(Number);
    const firstDay = new Date(year, monthNumber - 1, 1);
    const lastDay = new Date(year, monthNumber, 0);
    const startOffset = firstDay.getDay();
    const dayNames = ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'];

    function dateKey(day) {
        return `${year}-${String(monthNumber).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    }

    function eventInDay(event, key) {
        return event.borrow_date <= key && event.due_date >= key;
    }

    function renderDetail(event) {
        detail.innerHTML = `
            <h2>รายละเอียดรายการ</h2>
            <div class="status-card">
                <strong>${event.request_no}</strong>
                <span class="badge ${statusClass(event.status)}">${statusLabel(event.status)}</span>
                <div>ผู้ยืม: ${escapeHtml(event.borrower_name)}</div>
                <div>วันที่: ${event.borrow_date} ถึง ${event.due_date}</div>
                <div>รายการ: ${escapeHtml(event.items || '-')}</div>
                <a class="btn full" href="request_detail.php?id=${Number(event.id)}">เปิดคำขอ</a>
            </div>
        `;
    }

    function statusLabel(status) {
        return {
            pending: 'รออนุมัติ',
            approved: 'อนุมัติแล้ว',
            rejected: 'ไม่อนุมัติ',
            borrowed: 'จ่ายแล้ว',
            returned: 'คืนแล้ว',
            cancelled: 'ยกเลิก',
        }[status] || status;
    }

    function statusClass(status) {
        return {
            pending: 'badge-warning',
            approved: 'badge-success',
            rejected: 'badge-danger',
            borrowed: 'badge-info',
            returned: 'badge-muted',
            cancelled: 'badge-muted',
        }[status] || 'badge-muted';
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    dayNames.forEach((name) => {
        const cell = document.createElement('div');
        cell.className = 'calendar-head';
        cell.textContent = name;
        grid.appendChild(cell);
    });

    for (let i = 0; i < startOffset; i += 1) {
        const empty = document.createElement('div');
        empty.className = 'calendar-day muted';
        grid.appendChild(empty);
    }

    for (let day = 1; day <= lastDay.getDate(); day += 1) {
        const key = dateKey(day);
        const cell = document.createElement('div');
        cell.className = 'calendar-day';
        cell.innerHTML = `<div class="calendar-date">${day}</div>`;

        events.filter((event) => eventInDay(event, key)).slice(0, 3).forEach((event) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `calendar-event ${event.status}`;
            button.textContent = `${event.request_no} | ${event.borrower_name}`;
            button.addEventListener('click', () => renderDetail(event));
            cell.appendChild(button);
        });

        grid.appendChild(cell);
    }
})();
