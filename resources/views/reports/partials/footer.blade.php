<footer class="report-footer">
    <table class="footer-table">
        <tr>
            <td>
                <strong>Riamel Poultry Farm Management System</strong><br>
                Generated electronically by the Riamel Poultry Farm Management System.<br>
                This report is intended for operational monitoring and management purposes only.<br>
                <span class="footer-disclaimer">Confidential farm operational document. {{ $report['disclaimer'] ?? 'This system does not replace accounting software.' }}</span>
            </td>
            <td style="text-align:right; width:32%;">
                System {{ $report['system_version'] ?? '' }}<br>
                {{ $report['generated_at'] ?? '' }}<br>
                <strong>Report ID:</strong> {{ $report['report_id'] ?? '—' }}<br>
                <strong>QR verification code:</strong> {{ $report['verification_code'] ?? '—' }}
            </td>
        </tr>
    </table>
</footer>

<script type="text/php">
if (isset($pdf)) {
    $text = "Page {PAGE_NUM} of {PAGE_COUNT}";
    $font = $fontMetrics->getFont('DejaVu Sans');
    $width = $pdf->get_width();
    $height = $pdf->get_height();
    $pdf->page_text($width - 90, $height - 24, $text, $font, 8, [0.42, 0.45, 0.5]);
}
</script>
