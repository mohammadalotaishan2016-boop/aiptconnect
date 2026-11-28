@auth('client')
    @php
        $client = auth('client')->user();
        $whatsappUrl = $client->whatsapp_chat_url;
    @endphp

    @if($client->whatsapp_enabled && $whatsappUrl)
        <div class="whatsapp-float" aria-hidden="true">
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="whatsapp-btn" aria-label="{{ __('clientportal::portal.chat_whatsapp') }}">
                <i class="fab fa-whatsapp"></i>
                <span class="whatsapp-label">{{ __('clientportal::portal.chat') }}</span>
            </a>
        </div>

        <style>
            .whatsapp-float {
                position: fixed;
                bottom: 1.5rem;
                right: 1.5rem;
                z-index: 1050;
            }
            .whatsapp-btn {
                display: inline-flex;
                align-items: center;
                gap: 0.5rem;
                width: 56px;
                height: 56px;
                border-radius: 50%;
                background: #25D366;
                color: #fff;
                font-size: 1.6rem;
                box-shadow: 0 4px 14px rgba(37, 211, 102, 0.45);
                transition: transform 0.2s ease, box-shadow 0.2s ease;
                text-decoration: none;
                justify-content: center;
            }
            .whatsapp-btn .whatsapp-label {
                display: none;
                font-size: 0.85rem;
                font-weight: 600;
            }
            .whatsapp-btn:hover {
                transform: scale(1.08);
                box-shadow: 0 6px 20px rgba(37, 211, 102, 0.5);
                color: #fff;
            }
            @media (min-width: 768px) {
                .whatsapp-btn {
                    width: auto;
                    padding: 0 1rem;
                    border-radius: 9999px;
                }
                .whatsapp-btn .whatsapp-label { display: inline; }
            }
            @media (max-width: 767px) {
                .whatsapp-float { bottom: 1rem; right: 1rem; }
                .whatsapp-btn { width: 50px; height: 50px; font-size: 1.4rem; }
            }
        </style>
    @endif
@endauth
