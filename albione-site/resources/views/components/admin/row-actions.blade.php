@props(['edit', 'destroy' => null, 'name'])
<div class="actions" style="justify-content:flex-end; flex-wrap:nowrap;">
    <a href="{{ $edit }}">Изменить<span class="visually-hidden"> {{ $name }}</span></a>
    @if($destroy)
        <form method="POST" action="{{ $destroy }}" onsubmit="return confirm(this.dataset.confirm)" data-confirm="Удалить «{{ $name }}»? Вернуть не получится.">
            @csrf
            @method('DELETE')
            <button class="link-button" type="submit">Удалить<span class="visually-hidden"> {{ $name }}</span></button>
        </form>
    @endif
</div>
