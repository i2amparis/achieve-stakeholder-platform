import { error } from '@sveltejs/kit';
import { localeFromParam } from '#lib/i18n/locales.ts';
import { getTaxonomies } from '#lib/server/content.ts';
import type { LayoutServerLoad } from './$types';

export const load: LayoutServerLoad = async ({ params }) => {
	const locale = localeFromParam(params.lang);
	if (!locale) error(404, 'Page not found');
	// Hubs for the menu. If Drupal cannot be reached, the menu keeps a plain "Actor hubs"
	// link and the page itself reports the problem.
	const hubs = await getTaxonomies(locale)
		.then((t) => t.hubs.map((a) => ({ slug: a.slug, name: a.name })))
		.catch(() => []);
	return { locale, hubs };
};
