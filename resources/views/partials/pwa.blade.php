<script>window.PLANTDOC_BASE = @json(rtrim(request()->getBaseUrl(), '/'));</script>
<script src="{{ asset('js/offline-queue.js') }}"></script>
<script>
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register(@json(asset('sw.js')), { scope: @json(rtrim(request()->getBaseUrl(), '/').'/') })
      .catch(err => console.warn('[PWA] SW', err));
  });
}
</script>
