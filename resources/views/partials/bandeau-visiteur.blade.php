@if (! $moi || $moi->estInvite())
  <div class="guest-banner">
    <i class="fa-solid fa-user-secret"></i>
    <span>{{ t('guest.banner') }}</span>
    <a href="{{ route('register') }}">{{ t('guest.cta') }} <i class="fa-solid fa-arrow-right"></i></a>
  </div>
@endif
