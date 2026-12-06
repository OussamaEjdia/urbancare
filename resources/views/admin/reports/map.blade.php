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
            :statuses="$statuses"
            heightClass="uc-map-box-lg"
        />
    </div>
</div>
@endsection
