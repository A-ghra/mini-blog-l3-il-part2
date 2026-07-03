@extends('emails.layout')

@section('email_title', 'Bienvenue sur AutoShare')

@section('content')
<p>Bonjour <strong>{{ $user->name }}</strong>,</p>
<p>
    Nous sommes ravis de vous accueillir sur <strong>AutoShare</strong>, la plateforme de location de véhicules entre particuliers.
</p>
<p>Avec votre compte, vous pouvez :</p>
<ul>
    <li>Rechercher et réserver des véhicules près de chez vous</li>
    <li>Publier vos propres annonces et gagner de l'argent</li>
    <li>Gérer vos réservations en toute simplicité</li>
</ul>
<p>Commencez dès maintenant à explorer notre catalogue de véhicules disponibles.</p>
<p style="text-align:center;">
    <a href="{{ route('login') }}" class="btn">Se connecter</a>
</p>
<p>Cordialement,<br>L'équipe AutoShare</p>
@endsection
