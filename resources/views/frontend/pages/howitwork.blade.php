@extends('layouts.app')

@section('content')

    {{-- Same How It Works section as the homepage, so the text only lives in one place
         (app/Http/Livewire/Homepage/HowItWorks.php). --}}
    <livewire:homepage.how-it-works />

@endsection
