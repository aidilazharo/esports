(function () {
    'use strict';

    const button = document.getElementById('download-pdf');
    const invitation = document.getElementById('invitation-preview');
    if (!button || !invitation) return;

    button.addEventListener('click', async function () {
        button.disabled = true;
        try {
            if (typeof window.html2pdf !== 'function') throw new Error('PDF library unavailable');
            await window.html2pdf().set({
                margin: 5,
                filename: 'jemputan-stem-esports.pdf',
                image: { type: 'jpeg', quality: 0.95 },
                html2canvas: { scale: 2, useCORS: true },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
                pagebreak: { mode: ['css', 'legacy'] }
            }).from(invitation).save();
        } catch (error) {
            console.error('Could not create invitation PDF:', error);
            alert('PDF tidak dapat dimuat turun. Gunakan cetakan pelayar dan pilih Save as PDF.');
            window.print();
        } finally {
            button.disabled = false;
        }
    });
}());
