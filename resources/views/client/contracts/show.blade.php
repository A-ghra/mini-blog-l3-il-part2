@extends('layouts.dashboard')

@section('title', 'Contrat '.$contract->contract_number)

@section('content')
<h1 class="h3 mb-4">Contrat {{ $contract->contract_number }}</h1>
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <pre class="mb-0" style="white-space: pre-wrap; font-family: inherit;">{{ $contract->content }}</pre>
            <hr>
            <p class="small text-muted">{{ $contract->terms }}</p>
        </div></div>
    </div>
    <div class="col-lg-4">
        @if($contract->qr_code_path)
        <div class="card border-0 shadow-sm mb-3 text-center"><div class="card-body">
            <img src="{{ asset('storage/'.$contract->qr_code_path) }}" alt="QR Code" class="img-fluid" style="max-width:150px">
        </div></div>
        @endif
        @if($contract->status !== 'signed')
        <div class="card border-0 shadow-sm"><div class="card-body">
            <h6>Signature numérique</h6>
            <form action="{{ route('client.contracts.sign', $contract) }}" method="POST">@csrf
                <input type="text" name="signature" class="form-control mb-2" placeholder="Votre nom complet" required>
                <button class="btn btn-primary w-100">Signer le contrat</button>
            </form>
        </div></div>
        @else
        <div class="alert alert-success"><i class="bi bi-check-circle"></i> Contrat entièrement signé</div>
        <a href="{{ route('client.contracts.download', $contract) }}" class="btn btn-outline-primary w-100">Télécharger PDF</a>
        @endif
    </div>
</div>
@endsection
