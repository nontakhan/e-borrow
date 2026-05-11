(function () {
    const canvas = document.getElementById('signatureCanvas');
    const input = document.getElementById('signature_data');
    const clear = document.getElementById('clearSignature');
    const form = document.querySelector('.signature-form');
    const qr = document.getElementById('requestQr');

    if (qr && window.QRCode) {
        new QRCode(qr, {
            text: qr.dataset.url,
            width: 112,
            height: 112,
            correctLevel: QRCode.CorrectLevel.M,
        });
    } else if (qr) {
        qr.textContent = qr.dataset.url;
    }

    if (!canvas || !input || !form) {
        return;
    }

    const ctx = canvas.getContext('2d');
    let drawing = false;
    let hasInk = false;

    function resizeCanvas() {
        const rect = canvas.getBoundingClientRect();
        const data = canvas.toDataURL();
        canvas.width = Math.max(320, Math.floor(rect.width * window.devicePixelRatio));
        canvas.height = Math.floor(180 * window.devicePixelRatio);
        ctx.scale(window.devicePixelRatio, window.devicePixelRatio);
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.lineWidth = 2.4;
        ctx.strokeStyle = '#0f172a';
        if (hasInk) {
            const img = new Image();
            img.onload = () => ctx.drawImage(img, 0, 0, canvas.width / window.devicePixelRatio, canvas.height / window.devicePixelRatio);
            img.src = data;
        }
    }

    function point(event) {
        const rect = canvas.getBoundingClientRect();
        const source = event.touches ? event.touches[0] : event;
        return {
            x: source.clientX - rect.left,
            y: source.clientY - rect.top,
        };
    }

    function start(event) {
        event.preventDefault();
        drawing = true;
        const p = point(event);
        ctx.beginPath();
        ctx.moveTo(p.x, p.y);
    }

    function move(event) {
        if (!drawing) {
            return;
        }
        event.preventDefault();
        const p = point(event);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
        hasInk = true;
    }

    function stop() {
        drawing = false;
    }

    canvas.addEventListener('mousedown', start);
    canvas.addEventListener('mousemove', move);
    window.addEventListener('mouseup', stop);
    canvas.addEventListener('touchstart', start, { passive: false });
    canvas.addEventListener('touchmove', move, { passive: false });
    canvas.addEventListener('touchend', stop);

    clear.addEventListener('click', () => {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        hasInk = false;
        input.value = '';
    });

    form.addEventListener('submit', (event) => {
        if (!hasInk) {
            event.preventDefault();
            alert('กรุณาลงลายเซ็นก่อนบันทึก');
            return;
        }
        input.value = canvas.toDataURL('image/png');
    });

    resizeCanvas();
})();
