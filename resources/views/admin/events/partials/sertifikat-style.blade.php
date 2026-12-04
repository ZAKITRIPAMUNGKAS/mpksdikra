@page { size: 330mm 215mm; margin: 10mm 16mm; }
body { margin: 0; font-family: "DejaVu Sans", sans-serif; font-size: 9pt; line-height: 1.18; color: #1e293b; }
table { border-collapse: collapse; }
thead { display: table-header-group; }
tr, .pengesahan-sertifikat { page-break-inside: avoid; }
.bingkai-sertifikat {
    position: fixed; top: -5mm; right: -10mm; bottom: -5mm; left: -10mm;
    border: 2pt solid #0f2942; z-index: -2;
}
.bingkai-dalam {
    position: fixed; top: -3mm; right: -8mm; bottom: -3mm; left: -8mm;
    border: .65pt solid #b48327; z-index: -1;
}
.page-content { padding: 0 3mm; line-height: 1.14; }
.page-break { page-break-before: always; }
.serif { font-family: "DejaVu Serif", serif; }
.aksen { width: 40mm; margin: 2mm auto; border-top: .7pt solid #b48327; }
.grid-table { width: 100%; margin-bottom: 2mm; }
.grid-table th {
    background: #eaf0f5; color: #0f2942;
    padding: 2.5pt 5pt; border: .5pt solid #cbd5e1; font-size: 8pt; line-height: 1.16;
}
.grid-table td { padding: 2pt 5pt; border: .5pt solid #cbd5e1; font-size: 8pt; line-height: 1.16; }
.grid-table tbody tr:nth-child(even) td { background: #f8fafc; }
.transkrip-judul { text-align: center; margin: 2mm 0 1mm; font-size: 18pt; color: #0f2942; }
.rekap-transkrip th, .rekap-transkrip td { text-align: center; }
