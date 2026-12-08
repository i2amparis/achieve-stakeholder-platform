<script lang="ts">
	import { page } from '$app/state';
	import logo from '#lib/design-system/assets/achieve-logo.png';
	import { href, type Locale } from '#lib/i18n/locales.ts';

	let { locale, hubs = [] }: { locale: Locale; hubs?: { slug: string; name: string }[] } = $props();
	let open = $state(false);
	let hubsOpen = $state(false);
	let hubsButton: HTMLButtonElement | undefined = $state();

	// "Integrity principles" points at the home section until its page exists. Roadmaps are
	// reached from each hub.
	const items = $derived([
		{ label: 'Integrity principles', path: href('/', locale) + '#principles', match: (p: string) => p.startsWith(href('/principles', locale)) },
		{ label: 'Library', path: href('/library', locale), match: (p: string) => p.startsWith(href('/library', locale)) },
		{ label: 'Have your say', path: href('/have-your-say', locale), match: (p: string) => p.startsWith(href('/have-your-say', locale)) },
		{ label: 'About', path: href('/about', locale), match: (p: string) => p.startsWith(href('/about', locale)) }
	]);
	const path = $derived(page.url.pathname);
	const inHubs = $derived(path.startsWith(href('/actors/', locale)));

	// close the menus after navigating
	$effect(() => {
		page.url.pathname;
		open = false;
		hubsOpen = false;
	});

	// The hub list is a disclosure: Escape closes it (focus back on its button), and so does
	// moving focus or clicking outside it.
	function hubsKey(event: KeyboardEvent) {
		if (event.key === 'Escape' && hubsOpen) {
			const inside = (document.activeElement as HTMLElement | null)?.closest('.has-sub');
			hubsOpen = false;
			if (inside) hubsButton?.focus();
		}
	}
	function hubsFocusOut(event: FocusEvent) {
		const li = event.currentTarget as HTMLElement;
		if (!li.contains(event.relatedTarget as Node | null)) hubsOpen = false;
	}
	function outside(event: MouseEvent) {
		if (hubsOpen && !(event.target as HTMLElement).closest('.has-sub')) hubsOpen = false;
	}
</script>

<svelte:document onclick={outside} onkeydown={hubsKey} />

<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
	<div class="brand-band" aria-hidden="true"></div>
	<div class="wrap site-header__row">
		<a class="site-header__logo" href={href('/', locale)} aria-label="ACHIEVE stakeholder platform, home"><img src={logo} alt="ACHIEVE" width="150" height="23" /></a>
		<div class="site-header__tools">
			<a class="icon-btn" href={href('/library', locale) + '#search'} aria-label="Search the library">
				<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4.5 4.5"></path></svg>
			</a>
			<button type="button" class="menu-btn" aria-expanded={open} aria-controls="site-nav" onclick={() => (open = !open)}>
				<span class="visually-hidden">{open ? 'Close menu' : 'Open menu'}</span>
				<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#283b8d" stroke-width="2" stroke-linecap="round">
					{#if open}<path d="M6 6l12 12M18 6 6 18"></path>{:else}<path d="M4 7h16M4 12h16M4 17h16"></path>{/if}
				</svg>
			</button>
		</div>
		<nav id="site-nav" class="site-nav" class:is-open={open} aria-label="Main">
			<ul>
				<li><a href={href('/', locale)} aria-current={path === href('/', locale) ? 'page' : undefined}>Home</a></li>
				<li class="has-sub" class:is-current={inHubs} onfocusout={hubsFocusOut}>
					<a class="has-sub__link" href={href('/', locale) + '#actors'}>Actor hubs</a>
					{#if hubs.length}
						<button type="button" class="has-sub__btn" bind:this={hubsButton} aria-expanded={hubsOpen} aria-controls="nav-hubs" onclick={() => (hubsOpen = !hubsOpen)}>
							Actor hubs
							<svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"></path></svg>
						</button>
						<ul id="nav-hubs" class="site-nav__sub" class:is-open={hubsOpen}>
							{#each hubs as hub (hub.slug)}
								{@const to = href(`/actors/${hub.slug}`, locale)}
								<li><a href={to} aria-current={path === to ? 'page' : undefined}>{hub.name}</a></li>
							{/each}
						</ul>
					{/if}
				</li>
				{#each items as item (item.label)}
					<li><a href={item.path} aria-current={item.match(page.url.pathname) ? 'page' : undefined}>{item.label}</a></li>
				{/each}
			</ul>
		</nav>
	</div>
</header>

<style>
	/* keep the tools on the right of the logo on wide screens */
	@media (min-width: 861px) {
		.site-header__tools { order: 3; }
	}
</style>
