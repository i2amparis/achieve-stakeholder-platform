import { error } from '@sveltejs/kit';
import { href, localeFromParam } from '#lib/i18n/locales.ts';
import { getCards, getFeature, getPrompt, getTaxonomies } from '#lib/server/content.ts';
import { feedbackAction } from '#lib/server/feedback.ts';
import type { Actions, PageServerLoad } from './$types';

// The CoAct Database: a feature page (Drupal content type `feature`, slug `coact`).
const SLUG = 'coact';

export const load: PageServerLoad = async ({ parent }) => {
	const { locale } = await parent();
	const [feature, cards, tax, prompt] = await Promise.all([getFeature(SLUG, locale), getCards(locale), getTaxonomies(locale), getPrompt(SLUG, locale)]);
	if (!feature) error(404, 'Page not found');
	const byId = new Map(cards.map((c) => [c.id, c]));
	return {
		feature,
		outputs: feature.outputs.map((id) => byId.get(id)).filter((c): c is NonNullable<typeof c> => !!c),
		prompt,
		principleNames: Object.fromEntries(tax.principles.map((p) => [p.code, p.shortName])),
		actorNames: Object.fromEntries(tax.actors.map((a) => [a.slug, a.name]))
	};
};

export const actions: Actions = {
	feedback: async (event) => {
		const locale = localeFromParam(event.params.lang) ?? 'en';
		const prompt = await getPrompt(SLUG, locale);
		return feedbackAction(event, 'feedback', { prompt: prompt?.id ?? null, page_path: href(`/${SLUG}`, locale) }, 'suggest_research');
	}
};
