@props([
    'lines' => 3,
])

<div class="ui-skeleton">
    @for($i=0; $i<$lines; $i++)
        <div class="ui-skeleton__line" style="width: {{ 100 - $i*15 }}%"></div>
    @endfor
</div>
