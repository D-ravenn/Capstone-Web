@if (!empty($report['photo_evidence']))
    <section class="section photo-evidence-section">
        <h2 class="section-title">Photo Evidence</h2>
        <p class="photo-note">Mortality evidence thumbnails are preserved at their original aspect ratio. Select a thumbnail in a digital PDF to open the stored image.</p>

        @foreach (array_chunk($report['photo_evidence'], 4) as $pageIndex => $photos)
            <div class="photo-page {{ $pageIndex > 0 ? 'photo-page-break' : '' }}">
                <table class="photo-grid">
                    @foreach (array_chunk($photos, 2) as $row)
                        <tr>
                            @foreach ($row as $photo)
                                <td>
                                    <a href="{{ $photo['url'] }}">
                                        <img src="{{ $photo['file_path'] }}" alt="{{ $photo['original_name'] ?? 'Mortality evidence' }}">
                                    </a>
                                    <div class="photo-caption">
                                        {{ $photo['batch_code'] ?? 'Batch' }} · {{ $photo['house_name'] ?? 'House' }}<br>
                                        {{ \App\Support\ReportFormatter::date($photo['record_date'] ?? null) }}
                                    </div>
                                </td>
                            @endforeach
                            @if (count($row) === 1)
                                <td></td>
                            @endif
                        </tr>
                    @endforeach
                </table>
            </div>
        @endforeach
    </section>
@endif
