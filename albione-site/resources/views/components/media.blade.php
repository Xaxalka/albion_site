@props(['media', 'name' => ''])
@php($url = $media->previewUrl())
@if($media->type === 'video' && $media->disk === 'url')
    <iframe src="{{ $url }}" title="{{ $name }}" loading="lazy" allow="encrypted-media; picture-in-picture" allowfullscreen></iframe>
@elseif($media->type === 'video')
    <video src="{{ $url }}" controls preload="metadata"></video>
@else
    <img src="{{ $url }}" alt="{{ $name }}" loading="lazy">
@endif
