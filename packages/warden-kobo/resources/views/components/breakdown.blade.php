@props(['plan', 'viewer', 'namespace' => null])
<dl class="wk-breakdown">
    @foreach (\WardenKobo\Escrow\Breakdown::rows($plan, $viewer, $namespace) as $row)
        <div class="wk-breakdown__row wk-breakdown__row--{{ \Illuminate\Support\Str::afterLast($row->key, '.') }}">
            <dt class="sr-only">{{ \Illuminate\Support\Str::afterLast($row->key, '.') }}</dt>
            <dd class="wk-mono">{{ $row->text }}</dd>
        </div>
    @endforeach
</dl>
