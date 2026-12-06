@php($current = app()->getLocale())
@php($next = $current === 'zh_CN' ? 'en' : 'zh_CN')
<form method="POST" action="{{ route('console.locale.switch') }}" style="display:inline-flex;align-items:center;margin-inline-start:0.5rem;">
    @csrf
    <input type="hidden" name="locale" value="{{ $next }}">
    <button
        type="submit"
        style="border-radius:0.5rem;border:1px solid rgba(156,163,175,0.35);background:transparent;padding:0.25rem 0.5rem;font-size:0.75rem;cursor:pointer;"
    >
        {{ $current === 'zh_CN' ? 'EN' : '中文' }}
    </button>
</form>
