<div @class(['app-shell app-page app-auth-layout', 'app-auth-layout-split' => isset($aside)])>
    @isset($aside)
        <aside class="app-auth-aside">{{ $aside }}</aside>
    @endisset

    <section
        class="app-auth-card"
        aria-labelledby="auth-title"
        x-data="{
            submitted: false,
            removeHook: null,
            init() {
                const card = this.$el;
                this.removeHook = Livewire.hook('morphed', ({ el }) => {
                    if (!this.submitted || !el.contains(card)) return;
                    this.submitted = false;
                    const target = card.querySelector('[aria-invalid=true]') ?? card.querySelector('[data-auth-feedback]');
                    target?.focus();
                });
            },
            destroy() {
                this.removeHook?.();
            },
        }"
        x-on:submit.capture="submitted = true"
    >
        <header class="app-auth-intro">
            <h1 id="auth-title" class="app-heading">{{ $title }}</h1>
            @isset($description)
                <p>{{ $description }}</p>
            @endisset
        </header>
        {{ $form }}
    </section>
</div>
