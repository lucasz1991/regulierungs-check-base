<div
    class="app-page app-about-page"
    x-data="{ sections: [] }"
    x-init="
        const editorial = $el.querySelector('.app-cms-page');
        const candidates = Array.from(editorial?.querySelectorAll('a[href]') ?? []);
        const reviews = candidates.find(link => link.origin === location.origin && link.pathname === @js(route('reviews', absolute: false)));
        const insurers = candidates.find(link => link.origin === location.origin && link.pathname === @js(route('insurances', absolute: false)));
        const actions = reviews?.parentElement;
        const intro = actions?.parentElement;
        const headline = intro?.querySelector(':scope > h2');
        const grid = intro?.parentElement;
        const heroContent = grid?.parentElement;
        const hero = heroContent?.parentElement;
        const visual = intro?.nextElementSibling;

        if (headline && insurers && insurers.parentElement === actions && hero?.matches('section') && visual?.querySelector('img')) {
            hero.classList.add('app-about-hero');
            heroContent.classList.add('app-about-hero-content');
            grid.classList.add('app-about-grid');
            intro.classList.add('app-about-intro');
            visual.classList.add('app-about-visual');
            actions.classList.add('app-about-actions');
            reviews.classList.add('app-about-primary');
            insurers.classList.add('app-about-secondary');
            actions.querySelectorAll('a > i').forEach(icon => icon.setAttribute('aria-hidden', 'true'));

            $refs.pageTitle.replaceChildren(...headline.childNodes);
            headline.replaceWith($refs.pageTitle);
            $refs.fallbackHeading.hidden = true;
            $el.classList.add('app-about-arranged');
        }

        const headings = Array.from(editorial?.querySelectorAll('h2, h3') ?? []);
        const values = headings.find(heading => heading.textContent.trim() === 'Unabhängigkeit')?.closest('section');
        const destinations = [
            ['Werte', 'about-werte', values],
            ['Unsere Herkunft', 'about-herkunft'],
            ['Unser Team', 'about-team'],
            ['Unsere Vision', 'about-vision'],
        ];

        sections = destinations.flatMap(([label, slug, node]) => {
            const target = node ?? headings.find(heading => heading.textContent.trim() === label);
            if (!target || (!target.id && document.getElementById(slug))) return [];

            target.id ||= slug;
            target.tabIndex = -1;
            target.classList.add('app-about-target');
            return [{ label, id: target.id }];
        });

        if (values) values.classList.add('app-about-values');
        headings.find(heading => heading.textContent.trim() === 'Unsere Herkunft')?.closest('section')?.classList.add('app-about-details');

        if (sections.length && actions?.classList.contains('app-about-actions')) actions.after($refs.navigation);

        $nextTick(() => {
            const target = document.getElementById(location.hash.slice(1));
            if (target?.classList.contains('app-about-target') && $el.contains(target)) {
                target.scrollIntoView({ behavior: 'instant', block: 'start' });
            }
        });
    "
>
    @section('customPageHeader', 'true')
    @section('customPageModule', 'true')

    <header class="app-shell app-about-heading" x-ref="fallbackHeading">
        <h1 class="app-about-title" x-ref="pageTitle">Über uns</h1>
    </header>

    <x-pagebuilder-module page="aboutus" :normalize-headings="true" />

    <nav class="app-about-jump" aria-label="Abschnitte auf dieser Seite" x-ref="navigation" x-show="sections.length" x-cloak>
        <ul>
            <template x-for="section in sections" :key="section.id">
                <li>
                    <a :href="'#' + section.id">
                        <span x-text="section.label"></span>
                        <svg viewBox="0 0 16 16" width="13" height="13" fill="none" aria-hidden="true">
                            <path d="M4 6l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </a>
                </li>
            </template>
        </ul>
    </nav>
</div>
