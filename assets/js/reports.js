document.addEventListener('DOMContentLoaded', function () {
    const report = window.cameraReport || { rows: [], title: 'Laporan Aktivitas Kamera', period: '' };
    const buttons = document.querySelectorAll('[data-export]');

    function filename(extension) {
        return 'laporan-aktivitas-kamera-' + new Date().toISOString().slice(0, 10) + '.' + extension;
    }

    function downloadCsv() {
        const headers = ['Waktu', 'Kamera', 'Lokasi', 'Aktivitas', 'Keterangan'];
        const csv = [headers, ...report.rows.map(row => headers.map(header => row[header]))]
            .map(row => row.map(value => '"' + String(value ?? '').replace(/"/g, '""') + '"').join(','))
            .join('\r\n');
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' }));
        link.download = filename('csv');
        link.click();
        URL.revokeObjectURL(link.href);
    }

    function downloadExcel() {
        const sheet = XLSX.utils.json_to_sheet(report.rows);
        const book = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(book, sheet, 'Aktivitas Kamera');
        XLSX.writeFile(book, filename('xlsx'));
    }

    function downloadPdf() {
        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF({ orientation: 'landscape' });
        pdf.setFontSize(16);
        pdf.text(report.title, 14, 16);
        pdf.setFontSize(10);
        pdf.text('Periode: ' + report.period, 14, 23);
        pdf.autoTable({
            startY: 29,
            head: [['Waktu', 'Kamera', 'Lokasi', 'Aktivitas', 'Keterangan']],
            body: report.rows.map(row => [row.Waktu, row.Kamera, row.Lokasi, row.Aktivitas, row.Keterangan]),
            styles: { fontSize: 8 },
            headStyles: { fillColor: [10, 138, 63] },
        });
        pdf.save(filename('pdf'));
    }

    buttons.forEach(button => button.addEventListener('click', function () {
        const type = button.dataset.export;
        if (type === 'csv') downloadCsv();
        if (type === 'excel') downloadExcel();
        if (type === 'pdf') downloadPdf();
    }));
});
