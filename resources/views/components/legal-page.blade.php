@props(['title', 'page'])

@section('customPageHeader', 'true')
@section('customPageModule', 'true')

<div
    class="app-page app-legal-page"
    x-data="{
        chapters: [],
        expanded: false,
        activeChapter: '',

        init() {
            const headings = [...this.$refs.document.querySelectorAll('.app-cms-page h2')];
            const normalize = value => value.replace(/\u00ad/g, '').replace(/\s+/g, ' ').trim();
            const originalTitle = headings[0];

            if (originalTitle && normalize(originalTitle.textContent) === normalize(this.$refs.title.textContent)) {
                originalTitle.hidden = true;
            }

            if (@js($page === 'imprint')) {
                const contact = [...this.$refs.document.querySelectorAll('.app-cms-page p')]
                    .find(element => normalize(element.textContent) === 'Kontakt');
                const address = contact?.nextElementSibling;

                if (contact && address?.matches('p') && /^(E-Mail|Telefon|Fax)\b/i.test(normalize(address.textContent))) {
                    const group = document.createElement('div');
                    group.className = 'app-legal-contact';
                    contact.before(group);
                    group.append(contact, address);
                }

                return;
            }

            for (const heading of headings) {
                const label = normalize(heading.textContent);
                const chapter = label.match(/^(\d+)\.?\s+\S/);

                if (!chapter) continue;

                if (!heading.id) {
                    const base = `kapitel-${chapter[1]}`;
                    let id = base;
                    let suffix = 2;

                    while (document.getElementById(id)) id = `${base}-${suffix++}`;

                    heading.id = id;
                }

                heading.setAttribute('tabindex', '-1');
                this.chapters.push({ id: heading.id, label });
            }

            this.$nextTick(() => this.goToCurrentChapter());
        },

        goToCurrentChapter() {
            const chapter = this.chapters.find(({ id }) => `#${encodeURIComponent(id)}` === location.hash);
            this.activeChapter = chapter?.id ?? '';

            if (chapter) this.focusChapter(chapter);
        },

        focusChapter(chapter) {
            const heading = document.getElementById(chapter.id);
            heading?.focus({ preventScroll: true });
            heading?.scrollIntoView({ block: 'start', behavior: 'instant' });
        },

        followChapter(event, chapter) {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

            this.expanded = false;
            this.$nextTick(() => {
                if (location.hash === `#${encodeURIComponent(chapter.id)}`) this.goToCurrentChapter();
            });
        }
    }"
    x-on:hashchange.window="goToCurrentChapter()"
>
    <header class="app-shell app-legal-header">
        <h1 id="legal-title" class="app-page-title" x-ref="title">{{ $title }}</h1>
    </header>

    <div class="app-shell app-legal-layout" :class="{ 'app-legal-layout-indexed': chapters.length }">
        <nav class="app-legal-toc" aria-label="Inhaltsverzeichnis" x-cloak x-show="chapters.length" :class="{ 'app-legal-toc-open': expanded }">
            <p class="app-legal-toc-title" aria-hidden="true">Inhaltsverzeichnis</p>
            <button type="button" class="app-legal-toc-toggle" aria-controls="legal-chapters" :aria-expanded="expanded" x-on:click="expanded = !expanded">
                Inhaltsverzeichnis
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="m6 9 6 6 6-6" />
                </svg>
            </button>
            <ul id="legal-chapters" class="app-legal-toc-links">
                <template x-for="chapter in chapters" :key="chapter.id">
                    <li>
                        <a
                            :href="`#${encodeURIComponent(chapter.id)}`"
                            :aria-current="activeChapter === chapter.id ? 'location' : null"
                            x-on:click="followChapter($event, chapter)"
                            x-text="chapter.label"
                        ></a>
                    </li>
                </template>
            </ul>
        </nav>

        <article class="app-legal-document" aria-labelledby="legal-title" x-ref="document">
            <x-pagebuilder-module :page="$page" :normalize-headings="true" />
        </article>
    </div>
</div>
