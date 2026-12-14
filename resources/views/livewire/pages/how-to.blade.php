<div
    class="app-page app-howto-page"
    x-data
    x-init="
        const steps = $el.querySelector('#if49r > .grid > div:last-child > .grid');
        const links = Array.from($el.querySelectorAll('.app-cms-page a[href]'));
        const reviews = links.find(link => link.origin === location.origin && link.pathname === @js(route('reviews', absolute: false)));
        const insurances = links.find(link => link.origin === location.origin && link.pathname === @js(route('insurances', absolute: false)));
        const actions = reviews?.parentElement;

        steps?.classList.add('app-howto-steps');
        steps?.querySelectorAll(':scope > div > .flex > div:first-child')
            .forEach(icon => icon.setAttribute('aria-hidden', 'true'));

        if (steps && actions && actions === insurances?.parentElement && actions.children.length === 2) {
            actions.classList.add('app-howto-actions');
            reviews.classList.add('app-howto-reviews-action');
            insurances.classList.add('app-howto-insurances-action');
            actions.querySelectorAll('a > i').forEach(icon => icon.setAttribute('aria-hidden', 'true'));
            actions.append($refs.faq);
            steps.after(actions);
        }
    "
>
    @section('customPageHeader', 'true')

    <header class="app-shell flex items-center gap-3">
        <x-back-button />
        <h1 class="app-page-title">So funktioniert’s</h1>
    </header>

    <x-pagebuilder-module page="howto" :normalize-headings="true" />

    <div class="app-shell">
        <a x-ref="faq" href="{{ route('faqs') }}" class="app-howto-faq">
            Häufige Fragen
            <i class="fal fa-arrow-right" aria-hidden="true"></i>
        </a>
    </div>
</div>
