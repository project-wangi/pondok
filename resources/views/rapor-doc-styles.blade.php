<style>
    .rapor-doc {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        display: grid;
        gap: 4px;
        width: 100%;
        color: #111827;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 9px;
        line-height: 1.25;
        direction: ltr;
    }

    .rapor-doc .ar {
        direction: rtl;
        unicode-bidi: isolate;
        font-family: "Traditional Arabic", "Amiri", "Scheherazade New", "Times New Roman", serif;
        font-size: 1.2em;
        font-weight: 700;
    }

    .rapor-doc-cop {
        position: relative;
        min-height: 66px;
        padding: 0 76px;
        text-align: center;
    }

    .rapor-doc-cop-logo {
        position: absolute;
        top: 0;
        right: 0;
        width: 66px;
        height: 66px;
        display: flex;
        align-items: flex-start;
        justify-content: center;
    }

    .rapor-doc-cop-logo img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }

    .rapor-doc-cop-text {
        display: grid;
        gap: 1px;
        align-content: center;
        min-height: 66px;
    }

    .rapor-doc-cop-foundation {
        margin: 0;
        font-size: 13px;
        font-weight: 800;
    }

    .rapor-doc-cop-school {
        margin: 0;
        color: #167a3c;
        font-size: 17px;
        font-weight: 800;
    }

    .rapor-doc-cop-location {
        margin: 0;
        font-size: 10px;
        font-weight: 700;
    }

    .rapor-doc-rule {
        border-top: 2px solid #111827;
    }

    .rapor-doc-title {
        margin: 4px 0 0;
        text-align: center;
        font-size: 22px;
        font-weight: 800;
    }

    .rapor-doc-exam {
        margin: 0;
        text-align: center;
        font-size: 11px;
        font-weight: 700;
    }

    .rapor-doc-identity {
        display: grid;
        grid-template-columns: 20% 31% 26% 23%;
        align-items: baseline;
        gap: 4px 0;
        margin: 4px 0 6px;
    }

    .rapor-doc-id-figure {
        display: inline-flex;
        justify-self: end;
        align-items: baseline;
        gap: 4px;
        min-width: 0;
        direction: ltr;
    }

    .rapor-doc-id-value {
        font-size: 9.5px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .rapor-doc-id-colon {
        font-size: 9.5px;
        font-weight: 700;
    }

    .rapor-doc-id-label {
        font-size: 9px;
        font-weight: 700;
        text-align: right;
        white-space: nowrap;
    }

    .rapor-doc-id-label--end {
        text-align: right;
    }

    .rapor-doc-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        font-size: 8.5px;
    }

    .rapor-doc-table :is(th, td) {
        padding: 1.5px 3px;
        border: 1px solid #111827;
        vertical-align: middle;
        overflow-wrap: anywhere;
    }

    .rapor-doc-table thead th {
        background: #edf3ed;
        text-align: center;
        font-weight: 700;
    }

    .rapor-doc-table td.ar,
    .rapor-doc-table th.ar {
        text-align: right;
    }

    .rapor-doc-subject {
        text-align: left;
    }

    .rapor-doc-center {
        text-align: center !important;
    }

    .rapor-doc-words {
        text-align: center;
        font-size: 8px;
    }

    .rapor-doc-below {
        color: #b91c1c;
        font-weight: 700;
    }

    .rapor-doc-empty {
        padding: 8px;
        text-align: center;
    }

    .rapor-doc-section td {
        background: #e5e7eb;
        font-weight: 700;
    }

    .rapor-doc-summary td {
        background: #f6f8f6;
        font-weight: 700;
    }

    .rapor-doc-kkm-note {
        margin: 0;
        font-size: 8px;
        font-style: italic;
    }

    .rapor-doc-bottom {
        display: grid;
        grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.25fr);
        gap: 10px;
        margin-top: 2px;
    }

    .rapor-doc-mini {
        width: 100%;
        border-collapse: collapse;
        font-size: 8.5px;
    }

    .rapor-doc-mini :is(th, td) {
        padding: 1.5px 4px;
        border: 1px solid #111827;
        vertical-align: middle;
    }

    .rapor-doc-mini thead th {
        background: #edf3ed;
        text-align: center;
        font-weight: 700;
    }

    .rapor-doc-mini-no {
        width: 20px;
        text-align: center;
    }

    .rapor-doc-mini-score {
        width: 38px;
        text-align: center;
        font-weight: 700;
    }

    .rapor-doc-decision {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: baseline;
        margin-top: 2px;
        font-size: 9px;
        font-weight: 700;
    }

    .rapor-doc-date {
        margin: 4px 0 0;
        text-align: center;
        font-size: 11px;
        font-weight: 700;
    }

    .rapor-doc-signatures {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
        margin-top: 2px;
        text-align: center;
    }

    .rapor-doc-signatures > div {
        display: grid;
        align-content: start;
        gap: 36px;
    }

    .rapor-doc-signatures span {
        font-size: 10px;
        font-weight: 700;
    }

    .rapor-doc-signatures strong {
        padding-top: 2px;
        border-top: 1px solid #111827;
        font-size: 9px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    @media print {
        .rapor-doc-table tr,
        .rapor-doc-bottom,
        .rapor-doc-signatures {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .rapor-doc-table thead th,
        .rapor-doc-table td,
        .rapor-doc-mini thead th,
        .rapor-doc-mini td {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }

    @media (max-width: 640px) {
        .rapor-doc-identity {
            grid-template-columns: auto minmax(0, 1fr);
            justify-content: normal;
        }

        .rapor-doc-id-label {
            white-space: normal;
        }

        .rapor-doc-bottom {
            grid-template-columns: 1fr;
        }

        .rapor-doc-signatures {
            grid-template-columns: 1fr;
        }
    }
</style>
