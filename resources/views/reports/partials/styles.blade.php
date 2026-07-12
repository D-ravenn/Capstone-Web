<style>
    @page {
        margin: 28mm 14mm 24mm 14mm;
    }

    * { box-sizing: border-box; }

    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 10px;
        color: #1f2937;
        line-height: 1.45;
        margin: 0;
    }

    .report-header {
        border-bottom: 2px solid #2e7d32;
        padding-bottom: 10px;
        margin-bottom: 14px;
    }

    .report-header-table {
        width: 100%;
        border-collapse: collapse;
    }

    .report-header-table td {
        vertical-align: top;
        border: none;
        padding: 0;
    }

    .logo-cell { width: 68px; }
    .logo-cell img { width: 52px; height: 52px; }

    .brand-title {
        font-size: 16px;
        font-weight: 700;
        color: #1b5e20;
        margin: 0 0 2px;
    }

    .brand-subtitle,
    .report-title {
        margin: 0;
        color: #4b5563;
        font-size: 10px;
    }

    .brand-address {
        margin: 0 0 2px;
        color: #6b7280;
        font-size: 8px;
    }

    .report-title {
        font-size: 13px;
        font-weight: 700;
        color: #111827;
        margin-top: 6px;
    }

    .meta-cell {
        text-align: right;
        font-size: 9px;
        color: #4b5563;
        line-height: 1.5;
    }

    .meta-cell strong { color: #111827; }

    .section {
        margin-bottom: 14px;
        page-break-inside: avoid;
    }

    .section-title {
        font-size: 11px;
        font-weight: 700;
        color: #1b5e20;
        margin: 0 0 8px;
        padding-bottom: 4px;
        border-bottom: 1px solid #e5e7eb;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .info-grid {
        width: 100%;
        border-collapse: collapse;
        background: #f9fafb;
        border: 1px solid #e5e7eb;
    }

    .info-grid td {
        padding: 6px 8px;
        border: 1px solid #e5e7eb;
        font-size: 9px;
    }

    .info-grid .label {
        width: 28%;
        font-weight: 700;
        color: #374151;
        background: #f3f4f6;
    }

    .summary-cards {
        width: 100%;
        border-collapse: separate;
        border-spacing: 8px 0;
        margin: 0 -8px;
    }

    .summary-card {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 8px;
        padding: 10px;
        vertical-align: top;
    }

    .summary-card .label {
        font-size: 8px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #166534;
        font-weight: 700;
        margin-bottom: 4px;
    }

    .summary-card .value {
        font-size: 13px;
        font-weight: 700;
        color: #14532d;
    }

    .summary-card.status-warning {
        background: #fffbeb;
        border-color: #fde68a;
    }

    .summary-card.status-warning .label { color: #92400e; }
    .summary-card.status-warning .value { color: #92400e; }

    .summary-card.status-critical {
        background: #fef2f2;
        border-color: #fecaca;
    }

    .summary-card.status-critical .label { color: #991b1b; }
    .summary-card.status-critical .value { color: #991b1b; }

    .status-badge {
        display: inline-block;
        font-size: 7px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding: 1px 5px;
        border-radius: 6px;
        margin-top: 4px;
    }

    .status-badge.normal { background: #dcfce7; color: #166534; }
    .status-badge.warning { background: #fef3c7; color: #92400e; }
    .status-badge.critical { background: #fee2e2; color: #991b1b; }

    .data-table tr.row-critical td { background: #fef2f2 !important; }
    .data-table tr.row-warning td { background: #fffbeb !important; }
    .data-table td.num { text-align: right; }

    .section-list {
        margin: 0;
        padding: 0 0 0 14px;
    }

    .section-list li {
        margin-bottom: 5px;
        color: #374151;
    }

    .charts-row {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 8px;
    }

    .charts-row td {
        width: 50%;
        vertical-align: top;
        padding: 0 6px 10px 0;
        border: none;
    }

    .chart-box {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 8px;
        background: #fff;
        page-break-inside: avoid;
    }

    .chart-title {
        font-size: 9px;
        font-weight: 700;
        color: #374151;
        margin: 0 0 6px;
    }

    .insights-list {
        margin: 0;
        padding: 0 0 0 14px;
    }

    .insights-list li {
        margin-bottom: 5px;
        color: #374151;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 4px;
    }

    .data-table thead {
        display: table-header-group;
    }

    .data-table th {
        background: #1b5e20;
        color: #fff;
        font-size: 8px;
        font-weight: 700;
        padding: 7px 6px;
        text-align: left;
        border: 1px solid #14532d;
    }

    .data-table td {
        padding: 6px;
        border: 1px solid #e5e7eb;
        font-size: 8px;
        vertical-align: top;
        word-wrap: break-word;
    }

    .data-table tr:nth-child(even) td {
        background: #f9fafb;
    }

    .data-table tbody tr,
    .data-table tfoot tr {
        page-break-inside: avoid;
    }

    .data-table tfoot {
        display: table-row-group;
    }

    .data-table .totals-row td {
        background: #ecfdf5 !important;
        border-top: 2px solid #2e7d32;
        font-weight: 700;
    }

    .scorecard-status {
        text-align: right;
        margin: -26px 0 8px;
        font-size: 8px;
        color: #6b7280;
    }

    .performance-badge {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 8px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .performance-badge.excellent,
    .performance-badge.good { background: #dcfce7; color: #166534; }
    .performance-badge.average { background: #fef3c7; color: #92400e; }
    .performance-badge.needs-attention { background: #fee2e2; color: #991b1b; }

    .scorecard-group-title {
        font-size: 9px;
        color: #374151;
        margin: 8px 0 3px;
    }

    .scorecard-grid {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .scorecard-grid td {
        border: 1px solid #e5e7eb;
        background: #f9fafb;
        padding: 5px 6px;
        vertical-align: top;
    }

    .scorecard-label {
        display: block;
        color: #6b7280;
        font-size: 7px;
        text-transform: uppercase;
        margin-bottom: 2px;
    }

    .photo-note {
        color: #6b7280;
        font-size: 8px;
        margin: 0 0 8px;
    }

    .photo-page-break {
        page-break-before: always;
    }

    .photo-grid {
        width: 100%;
        border-collapse: separate;
        border-spacing: 8px;
        table-layout: fixed;
    }

    .photo-grid td {
        width: 50%;
        height: 180px;
        padding: 8px;
        border: 1px solid #e5e7eb;
        background: #f9fafb;
        text-align: center;
        vertical-align: middle;
        page-break-inside: avoid;
    }

    .photo-grid img {
        max-width: 100%;
        max-height: 145px;
        width: auto;
        height: auto;
        object-fit: contain;
    }

    .photo-caption {
        margin-top: 5px;
        font-size: 7px;
        color: #4b5563;
        line-height: 1.35;
    }

    .empty-state {
        padding: 18px;
        text-align: center;
        color: #6b7280;
        border: 1px dashed #d1d5db;
        border-radius: 8px;
        background: #fafafa;
    }

    .report-footer {
        position: fixed;
        bottom: -18mm;
        left: 0;
        right: 0;
        border-top: 1px solid #d1d5db;
        padding-top: 6px;
        font-size: 8px;
        color: #6b7280;
    }

    .footer-table {
        width: 100%;
        border-collapse: collapse;
    }

    .footer-table td {
        border: none;
        padding: 0;
        vertical-align: top;
    }

    .footer-disclaimer {
        font-size: 7px;
        color: #9ca3af;
        margin-top: 2px;
    }
</style>
