@extends('layouts.app')
@section('title', $character->name)
@section('subtitle', 'Ficha')

@section('menu')
    <div class="msec">Este personagem</div>
    @if ($character->campaign)
        <a class="mbtn" href="{{ route('campaigns.show', [$character->campaign, 'tab' => 'hero-'.$character->id]) }}"><x-icon name="eye" /> Jogar em: {{ $character->campaign->name }}</a>
    @endif
    <a class="mbtn" href="{{ route('characters.export', $character) }}"><x-icon name="download" /> Exportar ficha (JSON)</a>
    <button class="mbtn" onclick="window.print()"><x-icon name="print" /> Imprimir</button>
    <form method="post" action="{{ route('characters.duplicate', $character) }}">@csrf<button class="mbtn"><x-icon name="copy" /> Duplicar</button></form>
    <form method="post" action="{{ route('characters.destroy', $character) }}" onsubmit="return confirm('Apagar este personagem? Não dá para desfazer.')">@csrf @method('delete')<button class="mbtn"><x-icon name="trash" /> Apagar personagem</button></form>
@endsection

@section('body')
<main class="page">
    @php
        $c = $character->campaign;
        $trait = $c ? route('play.trait', $c) : route('roll.trait');
        $damage = $c ? route('play.damage', $c) : route('roll.damage');
    @endphp
    @include('partials.sheet', ['character' => $character, 'trait' => $trait, 'damage' => $damage, 'standalone' => true])
</main>
@endsection
