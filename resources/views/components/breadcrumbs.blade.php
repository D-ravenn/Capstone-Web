@props(['items' => []])

@if (count($items) > 0)
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <ol class="breadcrumbs-list">
            @foreach ($items as $index => $item)
                <li class="breadcrumbs-item">
                    @if (! empty($item['url']) && $index < count($items) - 1)
                        <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                    @else
                        <span @if($index === count($items) - 1) aria-current="page" @endif>{{ $item['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
