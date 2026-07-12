@props([
    'colspan' => 1,
    'title' => 'No records found',
    'message' => 'Try adjusting your filters or add a new record.',
])

<tr class="table-empty-row">
    <td colspan="{{ $colspan }}">
        <x-empty-state :title="$title" :message="$message">
            @isset($action)
                <x-slot:action>{{ $action }}</x-slot:action>
            @endisset
        </x-empty-state>
    </td>
</tr>
