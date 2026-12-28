@push('title')
    Feature Unavailable
@endpush

<x-app-layout>
    <div class="adm-page">
        <div class="card adm-panel text-center py-5">
            <div class="adm-empty">
                <i class="bx bx-lock-alt" aria-hidden="true" style="font-size: 40px; color: var(--ad-accent, #F26B1D);"></i>
                <h1 class="h4 fw-semibold mt-2 mb-1">{{ $featureName }} is disabled</h1>
                <p class="text-muted mb-3" style="max-width: 460px;">
                    This feature is currently turned off for your <strong>{{ $plan->plan_name }}</strong> subscription.
                    Please contact <strong>FiveNeurals</strong> to enable it or upgrade your plan.
                </p>
                <a href="{{ route('dashboard') }}" class="btn btn-primary">Back to Dashboard</a>
            </div>
        </div>
    </div>
</x-app-layout>
