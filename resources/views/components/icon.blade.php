@props(['name' => 'folder'])
@php($vector = ['home'=>'house','gallery'=>'book-heart','folder'=>'folder-heart','settings'=>'ellipsis','filters'=>'sliders-horizontal','search'=>'search-sparkles','download'=>'arrow-down-to-line','sun'=>'sun','moon'=>'moon'][$name] ?? null)
@if($vector)
@php($svg = file_get_contents(resource_path('icons/'.$vector.'.svg')))
@php($svg = preg_replace('/<svg\b/', '<svg class="illustrated-icon vector-icon icon-'.e($name).'" aria-hidden="true" focusable="false"', $svg, 1))
<span {{ $attributes->class(['vector-wrap']) }}>{!! $svg !!}</span>
@else
<span {{ $attributes->class(['illustrated-icon', 'icon-'.$name]) }} aria-hidden="true"></span>
@endif
