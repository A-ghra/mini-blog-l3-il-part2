@props([
    'reservation',
    'action',
])

@php
    $maxDeposit = (int) round($reservation->depositAmountCdf());
    $defaultAmount = (int) old('amount', $maxDeposit);
    if ($defaultAmount > $maxDeposit) {
        $defaultAmount = $maxDeposit;
    }
@endphp

<div class="card border-0 shadow-sm overflow-hidden" id="labpay-payment-card">
    <div class="card-header bg-primary text-white py-3">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-phone fs-4"></i>
            <div>
                <div class="fw-semibold">Paiement Mobile LabPay</div>
                <div class="small opacity-75">M-Pesa · Orange Money · Airtel Money (RDC)</div>
            </div>
        </div>
    </div>
    <div class="card-body p-4">
        <form action="{{ $action }}" method="POST" id="labpay-payment-form" novalidate>
            @csrf

            <div class="mb-3">
                <label for="provider" class="form-label fw-semibold">Opérateur</label>
                <select name="provider" id="provider" class="form-select form-select-lg @error('provider') is-invalid @enderror" required>
                    <option value="mpesa" @selected(old('provider', 'mpesa') === 'mpesa')>M-Pesa (Vodacom)</option>
                    <option value="orange_money" @selected(old('provider') === 'orange_money')>Orange Money RDC</option>
                    <option value="airtel_money" @selected(old('provider') === 'airtel_money')>Airtel Money</option>
                </select>
                @error('provider')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="phone" class="form-label fw-semibold">Numéro de téléphone</label>
                <div class="input-group input-group-lg">
                    <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                    <input type="tel" name="phone" id="phone"
                           class="form-control @error('phone') is-invalid @enderror"
                           value="{{ old('phone', auth()->user()->phone ?? config('services.labpay.reference_mpesa_phone')) }}"
                           placeholder="0811234567 ou +243811234567"
                           inputmode="tel" autocomplete="tel" required>
                </div>
                <div id="phone-feedback" class="form-text mt-2" aria-live="polite"></div>
                @error('phone')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                <div class="form-text">
                    Exemple : <strong>0811234567</strong> ou <strong>+243811234567</strong><br>
                    M-Pesa : 081, 082, 083, 087, 088, 089 · Orange : 084, 085 · Airtel : 097, 098, 099
                </div>
            </div>

            <div class="mb-4">
                <label for="amount" class="form-label fw-semibold">Montant (CDF)</label>
                <div class="input-group input-group-lg">
                    <input type="number" name="amount" id="amount" step="1" min="1"
                           max="{{ $maxDeposit }}"
                           class="form-control @error('amount') is-invalid @enderror"
                           value="{{ $defaultAmount }}" required>
                    <span class="input-group-text">CDF</span>
                </div>
                @error('amount')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <div class="form-text">Montant maximum autorisé : <strong>{{ number_format($maxDeposit, 0, ',', ' ') }} CDF</strong></div>
            </div>

            <button type="submit" class="btn btn-success btn-lg w-100" id="labpay-submit-btn" disabled>
                <span class="btn-label"><i class="bi bi-lightning-charge me-2"></i>Payer maintenant</span>
                <span class="btn-loading d-none">
                    <span class="spinner-border spinner-border-sm me-2" role="status"></span>
                    Paiement en cours…
                </span>
            </button>
        </form>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const validateUrl = @json(route('payment.validate-phone'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
        || document.querySelector('#labpay-payment-form input[name="_token"]')?.value;

    const phoneInput = document.getElementById('phone');
    const providerSelect = document.getElementById('provider');
    const feedback = document.getElementById('phone-feedback');
    const submitBtn = document.getElementById('labpay-submit-btn');
    const form = document.getElementById('labpay-payment-form');
    const amountInput = document.getElementById('amount');

    let phoneValid = false;
    let lastNormalizedPhone = null;
    let debounceTimer = null;
    let requestId = 0;

    function sanitizePhoneInput(value) {
        return value.replace(/[^\d+]/g, '');
    }

    function setPhoneFeedback(html, isValid) {
        feedback.innerHTML = html;
        phoneValid = isValid;
        phoneInput.classList.toggle('is-valid', isValid);
        phoneInput.classList.toggle('is-invalid', !isValid && phoneInput.value.trim() !== '');
        updateSubmitState();
    }

    function updateSubmitState() {
        const hasAmount = amountInput?.value && parseFloat(amountInput.value) > 0;
        submitBtn.disabled = !(phoneValid && hasAmount);
    }

    async function validatePhoneViaApi() {
        const phone = phoneInput.value.trim();

        if (!phone) {
            setPhoneFeedback('', false);
            return;
        }

        const currentRequest = ++requestId;

        setPhoneFeedback('<span class="text-muted"><span class="spinner-border spinner-border-sm me-1"></span>Vérification…</span>', false);

        try {
            const response = await fetch(validateUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    phone: phone,
                    provider: providerSelect.value,
                }),
            });

            const data = await response.json();

            if (currentRequest !== requestId) {
                return;
            }

            if (response.ok && data.valid) {
                lastNormalizedPhone = data.normalized || null;

                if (data.operator && providerSelect.value !== data.operator) {
                    providerSelect.value = data.operator;
                }

                setPhoneFeedback(
                    '<span class="text-success"><i class="bi bi-check-circle me-1"></i>' + data.message + '</span>',
                    true
                );
            } else {
                lastNormalizedPhone = null;
                setPhoneFeedback(
                    '<span class="text-danger"><i class="bi bi-x-circle me-1"></i>' + (data.message || @json(\App\Services\LabPayPhoneService::INVALID_MESSAGE)) + '</span>',
                    false
                );
            }
        } catch {
            if (currentRequest !== requestId) {
                return;
            }

            setPhoneFeedback(
                '<span class="text-danger"><i class="bi bi-x-circle me-1"></i>Impossible de vérifier le numéro. Réessayez.</span>',
                false
            );
        }
    }

    function scheduleValidation() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(validatePhoneViaApi, 400);
    }

    phoneInput?.addEventListener('input', function () {
        phoneInput.value = sanitizePhoneInput(phoneInput.value);
        scheduleValidation();
    });

    providerSelect?.addEventListener('change', scheduleValidation);
    amountInput?.addEventListener('input', updateSubmitState);

    form?.addEventListener('submit', async function (event) {
        if (!phoneValid) {
            event.preventDefault();
            await validatePhoneViaApi();
            return;
        }

        submitBtn.disabled = true;
        submitBtn.querySelector('.btn-label')?.classList.add('d-none');
        submitBtn.querySelector('.btn-loading')?.classList.remove('d-none');
    });

    if (phoneInput?.value.trim()) {
        scheduleValidation();
    } else {
        updateSubmitState();
    }
})();
</script>
@endpush
