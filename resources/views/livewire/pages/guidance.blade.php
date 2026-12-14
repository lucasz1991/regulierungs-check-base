<div
    class="app-page app-guidance-page"
    x-data
    x-init="
        const editorial = $el.querySelector('.app-cms-page');
        const title = editorial?.querySelector('#i4ci2');
        const introduction = editorial?.querySelector('#ii8yz');
        const introCopy = title?.parentElement;
        const hero = introCopy?.parentElement;
        const visual = introCopy?.nextElementSibling;
        const features = introduction?.nextElementSibling;
        const editorialNote = features?.nextElementSibling;
        const notice = editorial?.querySelector('#ibfql');
        const availability = notice?.querySelector('h2');
        const links = Array.from(notice?.querySelectorAll('a[href]') ?? []);
        const faq = links.find(link => link.origin === location.origin && link.pathname === @js(route('faqs', absolute: false)));
        const home = links.find(link => link.origin === location.origin && link.pathname === @js(route('home', absolute: false)));
        const actions = faq?.parentElement;
        const status = introCopy?.querySelector('#i2cwq');

        if (!status || title.nextElementSibling !== introduction || !visual?.querySelector('img')
            || features?.children.length !== 2 || editorialNote?.tagName !== 'P' || !availability
            || !actions || actions !== home?.parentElement || actions.children.length !== 2) return;

        hero.classList.add('app-guidance-hero');
        introCopy.classList.add('app-guidance-intro');
        visual.classList.add('app-guidance-visual');
        title.classList.add('app-guidance-name');
        introduction.classList.add('app-guidance-lead');
        status.parentElement.classList.add('app-guidance-badge');
        availability.classList.add('app-guidance-availability');
        actions.classList.add('app-guidance-actions');
        actions.querySelectorAll('a i').forEach(icon => icon.setAttribute('aria-hidden', 'true'));
        faq.classList.add('app-guidance-faq');
        home.classList.add('app-guidance-home');
        notice.classList.add('app-guidance-notice');
        features.classList.add('app-guidance-features');
        editorialNote.classList.add('app-guidance-editorial-note');

        actions.prepend(faq);
        introduction.after(availability, actions);
        hero.after(features, editorialNote);
        $refs.pageTitle.classList.remove('app-shell');
        introCopy.prepend($refs.pageTitle);
        $el.classList.add('app-guidance-arranged');
    "
>
    @section('customPageHeader', 'true')

    <header class="app-shell app-guidance-heading" x-ref="pageTitle">
        <x-back-button />
        <h1 class="app-page-title">Beratung</h1>
    </header>

    <x-pagebuilder-module page="guidance" :normalize-headings="true" />
</div>
