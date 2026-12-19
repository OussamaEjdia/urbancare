@extends('layouts.workspace')

@section('title', 'Carte administrative du Maroc | UrbanCare')
@section('page_title', 'Carte administrative des signalements')
@section('page_subtitle', 'Visualisez tous les signalements du Royaume (y compris les dossiers rejetés ou non affectés)')

@section('content')
<div class="card">
    <div class="card-body">
        <x-map-explorer
            scope="admin"
            :categories="$categories"
            :cities="$cities"
            :neighborhoods="$neighborhoods"
            :agents="$agents"
            :statuses="$statuses"
            heightClass="uc-map-box-lg"
            title="Le territoire, en données"
            subtitle="Signalez les concentrations, les priorités et le rythme de résolution à l’échelle nationale."
        />
    </div>
</div>
@endsection
