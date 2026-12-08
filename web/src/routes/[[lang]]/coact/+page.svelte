<script lang="ts">
	import FeedbackPrompt from '#lib/components/FeedbackPrompt.svelte';
	import OutputCard from '#lib/components/OutputCard.svelte';
	import coactLogo from '#lib/assets/coact-logo.png';
	import { href } from '#lib/i18n/locales.ts';
	import type { PageProps } from './$types';

	let { data, form }: PageProps = $props();
	const h = (p: string) => href(p, data.locale);
	const f = $derived(data.feature);
</script>

<svelte:head>
	<title>{f.title} · ACHIEVE stakeholder platform</title>
	<meta name="description" content={f.summary} />
</svelte:head>

<section class="hero" aria-labelledby="feature-title">
	<div class="wrap hero__inner">
		<nav aria-label="Breadcrumb" class="breadcrumb">
			<ol>
				<li><a href={h('/')}>Home</a></li>
				<li aria-current="page">{f.title}</li>
			</ol>
		</nav>
		<div class="row" style="--row-gap: 24px; --col-gap: 56px; margin-top: 32px; align-items: flex-start;">
			<div class="feature-logo"><img src={coactLogo} alt="CoAct: Tracking Action for Climate and Nature" width="285" height="138" /></div>
			<div class="grow" style="max-width: 760px;">
				<p class="eyebrow">Tracking climate action</p>
				<h1 id="feature-title" class="title" style="margin-top: 4px;">{f.title}</h1>
				{#if f.body}
					<div class="lede prose" style="margin-top: 20px;">{@html f.body}</div>
				{:else}
					<p class="lede" style="margin-top: 20px;">{f.summary}</p>
				{/if}
				{#if f.url}
					<p style="margin-top: 28px;">
						<a class="ach-btn ach-btn-primary" href={f.url} rel="external">{f.linkText ?? 'Open the website'}<span class="visually-hidden"> (external website)</span></a>
					</p>
				{/if}
			</div>
		</div>
	</div>
</section>

{#if data.outputs.length}
	<section class="section section--tint" aria-labelledby="rel-title">
		<div class="wrap">
			<h2 id="rel-title" class="h2--sm">Related ACHIEVE outputs</h2>
			<ul class="cards" style="margin-top: 24px; grid-template-columns: repeat(auto-fill, minmax(min(100%, 320px), 1fr));">
				{#each data.outputs as card (card.id)}
					<OutputCard {card} locale={data.locale} principleNames={data.principleNames} actorNames={data.actorNames} />
				{/each}
			</ul>
		</div>
	</section>
{/if}

{#if data.prompt}
	<div class="wrap" style="padding: 56px var(--gutter) 64px;" id="feedback">
		<FeedbackPrompt
			id="feedback"
			action="?/feedback"
			kicker="Suggest research"
			question={data.prompt.question}
			note="Anonymous. Read by the ACHIEVE researchers who work with the CoAct Database."
			result={form}
			fullFormHref={h('/have-your-say?stream=suggest_research')}
		/>
	</div>
{/if}
