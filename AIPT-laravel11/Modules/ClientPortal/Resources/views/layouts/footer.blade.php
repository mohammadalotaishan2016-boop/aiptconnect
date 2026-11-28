<footer class="cp-footer">
    <div class="container-xl">
        <div class="row g-4">
            <div class="col-lg-5">
                <h5>AIP&amp;T</h5>
                <p>{{ __('clientportal::portal.footer_about') }}</p>
            </div>
            <div class="col-lg-3">
                <h6>{{ __('clientportal::portal.portal') }}</h6>
                @auth('client')
                    <p><a href="{{ route('client.dashboard') }}">{{ __('clientportal::portal.dashboard') }}</a></p>
                    @if(auth('client')->user()->hasAccessTo('trademark'))
                        <p><a href="{{ route('client.trademarks.index') }}">{{ __('clientportal::portal.trademarks') }}</a></p>
                    @endif
                    @if(auth('client')->user()->hasAccessTo('patent'))
                        <p><a href="{{ route('client.patents.index') }}">{{ __('clientportal::portal.patents') }}</a></p>
                    @endif
                    @if(auth('client')->user()->hasAccessTo('litigation'))
                        <p><a href="{{ route('client.cases.index') }}">{{ __('clientportal::portal.cases') }}</a></p>
                    @endif
                    <p><a href="{{ route('client.poa.create') }}">{{ __('clientportal::portal.power_of_attorney') }}</a></p>
                    <p><a href="{{ route('client.profile') }}">{{ __('clientportal::portal.profile') }}</a></p>
                    <p><a href="{{ route('client.updates.index') }}">{{ __('clientportal::portal.updates') }}</a></p>
                    <p><a href="{{ route('client.guide') }}">{{ __('clientportal::guide.menu') }}</a></p>
                @else
                    <p><a href="{{ route('client.login') }}">{{ __('clientportal::portal.client_login') }}</a></p>
                    <p><a href="{{ route('client.password.request') }}">{{ __('clientportal::portal.reset_password') }}</a></p>
                    <p><a href="{{ route('client.guide') }}">{{ __('clientportal::guide.menu') }}</a></p>
                @endauth
            </div>
            <div class="col-lg-4">
                <h6>{{ __('clientportal::portal.contact') }}</h6>
                <p>{{ __('clientportal::portal.riyadh') }}</p>
                <p><a href="mailto:info@aiptlaw.com">info@aiptlaw.com</a></p>
                <p><a href="tel:+966114544765">+966 11 454 4765</a></p>
                <p><a href="tel:+966503190075">+966 50 319 0075</a></p>
            </div>
        </div>
        <p class="cp-footer-copy">&copy; {{ date('Y') }} AIP&amp;T. {{ __('clientportal::portal.rights') }}</p>
    </div>
</footer>
