@props(['title', 'key' => null])
<section class="skill-group">
    <h3>@if($key)<span class="skill__key">{{ $key }}</span>@endif{{ $title }}</h3>
    <div>{{ $slot }}</div>
</section>
