@if(session('status') || session('error'))
    <div class="toast-stack" data-toasts aria-live="polite" aria-atomic="true">
        @if(session('status'))
            <div class="toast toast--success" role="status">
                <svg class="toast__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="m5 12.5 4.2 4.2L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>{{ session('status') }}</span>
                <button class="toast__close" type="button" data-toast-close aria-label="Закрыть уведомление">×</button>
            </div>
        @endif
        @if(session('error'))
            <div class="toast toast--error" role="alert">
                <svg class="toast__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M12 8v5m0 3.5v.1M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
                <span>{{ session('error') }}</span>
                <button class="toast__close" type="button" data-toast-close aria-label="Закрыть уведомление">×</button>
            </div>
        @endif
    </div>
@endif
