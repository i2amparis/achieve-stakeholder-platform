<?php

namespace Drupal\achieve_core\Import;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\State\StateInterface;

/**
 * Seeds project copy that is not in the content sheet: feedback prompts (draft wording
 * from docs/content-model.md), the five roadmap records ("in preparation") and hub
 * descriptions and intros from the platform screens, and the first selection of featured
 * outputs on each hub.
 *
 * Idempotent and non-destructive: creates missing records and fills empty fields only,
 * never overwriting what editors changed. Featured outputs are seeded once per hub (recorded
 * in state), so a selection that an administrator later empties stays empty.
 */
final class ProjectCopySeeder {

  /** Draft wording; task leads still to confirm. The node title is the question. */
  private const PROMPTS = [
    ['output_published', 'output_published', 'comment', 'Is this useful for your work? What is missing?', 1],
    ['output_upcoming', 'output_upcoming', 'suggest_research', 'What should this report answer for you?', 1],
    ['actor_hub', 'actor_hub', 'share_challenge', 'What is the biggest integrity challenge your organisation faces right now?', 1],
    ['principle_page', 'principle_page', 'share_challenge', 'Which part of this principle is hardest to apply in practice?', 1],
    ['roadmap_recommendation', 'roadmap_recommendation', 'comment', 'Could your organisation act on this, and by when?', 0],
    ['library', 'library', 'suggest_research', "Didn't find what you need? Suggest a topic.", 1],
    ['home', 'home', 'all', 'Tell us what works, what is missing, and where integrity is hardest in practice.', 1],
    ['have_your_say', 'have_your_say', 'all', 'What would you like to do?', 1],
    ['coact', 'feature_page', 'suggest_research', 'What would you like to know about cooperative climate initiatives that the CoAct Database could help answer?', 1],
  ];

  /** Short public descriptions of the hubs (home tiles), from the platform screens. */
  private const HUB_DESCRIPTIONS = [
    'business' => 'ESG compliance and corporate climate targets',
    'cities' => 'Local climate action plans and their implementation',
    'regulators' => 'EU, UNFCCC, and national rules that support voluntary action',
    'carbon-markets' => 'How carbon credits are used, and the integrity concerns',
    'ccis' => 'COP-announced initiatives such as the One Planet City Challenge',
  ];

  /** Hub intros from the same design. Hubs without one show their description. */
  private const HUB_INTROS = [
    'cities' => "<p>When is a city's climate pledge credible? We look at targets that add up, emissions data that can be checked, fair sharing of costs and benefits, and the careful use of carbon offsets.</p>",
  ];

  /**
   * First selection of featured outputs per hub (December 2026), in order, by source key:
   * policy briefs and high-level reports for which the hub is a main actor (consortium
   * feedback: lead with the most accessible outputs). Cities has only two, so its third
   * slot is the journal article on carbon offsetting in city climate action.
   */
  private const HUB_FEATURED = [
    'business' => [
      'net-zero-stocktake-2025',
      'fixing-the-broken-governance-chain-aligning-private-finance-with-the-paris-agreement',
      'oxford-principles-for-responsible-use-of-article-6',
    ],
    'cities' => [
      'bridging-levels-advancing-climate-action-through-multilevel-governance-and-local-leadership',
      'net-zero-stocktake-2025',
      'carbon-offsetting-in-city-climate-action-role-determinants-and-characteristics',
    ],
    'regulators' => [
      'using-international-carbon-credits-towards-the-eu-2040-climate-target',
      'bridging-levels-advancing-climate-action-through-multilevel-governance-and-local-leadership',
      'fixing-the-broken-governance-chain-aligning-private-finance-with-the-paris-agreement',
    ],
    'carbon-markets' => [
      'using-international-carbon-credits-towards-the-eu-2040-climate-target',
      'oxford-principles-for-responsible-use-of-article-6',
      'application-of-the-ccqi-methodology-for-assessing-the-quality-of-carbon-credits',
    ],
    'ccis' => [
      'achieving-high-integrity-cooperative-climate-initiatives',
      'yearbook-of-global-climate-action-2025-marrakech-partnership-for-global-climate-action',
      'ten-years-of-global-climate-action-insights-from-the-coact-database',
    ],
  ];

  /**
   * Feature pages: a tool or database with curated outputs (by source key, in order) and a
   * short note on the listed hubs. Created once; editors own the text afterwards. The CoAct
   * description is the CoAct team's wording.
   */
  public const COACT_SECOND_PARAGRAPH = '<p>For each initiative, CoAct tracks core characteristics including its goals and activities, governance and institutional design, participating actors, and key thematic linkages. These linkages include connections to the Sustainable Development Goals (SDGs), priorities highlighted through the Global Stocktake under the Paris Agreement, and potential contributions to implementing the Kunming-Montreal Global Biodiversity Framework, especially where climate action is designed to also protect, restore, or improve nature. Initiatives in this latter category are captured under the integrated nature–climate action (INCA) subset.</p>';

  private const FEATURES = [
    'coact' => [
      'title' => 'The CoAct Database',
      'summary' => 'The CoAct Database captures over a decade of climate action by cooperative climate initiatives, in which governments, cities, businesses, civil society organisations and international bodies work together across borders and sectors.',
      'body' => "<p>The CoAct Database is a platform that captures over a decade of climate action from cooperative climate initiatives (CCIs). It compiles information on collaborative efforts in which multiple actors, such as governments, cities, businesses, civil society organisations and international bodies, work together to advance climate action across borders and sectors.</p>\n" . self::COACT_SECOND_PARAGRAPH,
      'url' => 'https://globaldatalab.org/coact/',
      'link_text' => 'Explore the CoAct Database',
      'hubs' => ['ccis'],
      'outputs' => [
        'ten-years-of-global-climate-action-insights-from-the-coact-database',
        'yearbook-of-global-climate-action-2025-marrakech-partnership-for-global-climate-action',
        'd1.3',
        'd3.4',
        'oxford-climate-policy-monitor-2024-annual-review',
        'net-zero-stocktake-2025',
      ],
    ],
  ];

  private const FEATURED_STATE = 'achieve_core.featured_outputs_seeded';

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly StateInterface $state,
  ) {}

  /**
   * @return array{created: string[], filled: string[]}
   */
  public function seed(): array {
    $created = $filled = [];
    $nodes = $this->entityTypeManager->getStorage('node');
    $terms = $this->entityTypeManager->getStorage('taxonomy_term');

    foreach (self::PROMPTS as [$key, $placement, $stream, $question, $status]) {
      if (!$nodes->loadByProperties(['type' => 'feedback_prompt', 'field_key' => $key])) {
        $nodes->create(['type' => 'feedback_prompt', 'title' => $question, 'field_key' => $key, 'field_placement' => $placement, 'field_stream' => $stream, 'status' => $status, 'uid' => 1])->save();
        $created[] = "feedback prompt $key";
      }
    }

    $d46 = $nodes->loadByProperties(['type' => 'output', 'field_code' => 'D4.6']);
    $d46 = $d46 ? reset($d46) : NULL;
    foreach ($terms->loadByProperties(['vid' => 'actor', 'field_is_hub' => 1]) as $actor) {
      $slug = $actor->get('field_slug')->value;
      $roadmap = $nodes->loadByProperties(['type' => 'roadmap', 'field_actor' => $actor->id()]);
      if (!$roadmap) {
        $nodes->create(['type' => 'roadmap', 'title' => 'Roadmap for ' . $actor->label(), 'field_actor' => $actor->id(), 'field_roadmap_status' => 'in_preparation', 'field_deliverable' => $d46?->id(), 'status' => 1, 'uid' => 1])->save();
        $created[] = "roadmap $slug";
      }
      else {
        $roadmap = reset($roadmap);
        if ($d46 && $roadmap->get('field_deliverable')->isEmpty()) {
          $roadmap->set('field_deliverable', $d46->id())->save();
          $filled[] = "roadmap $slug: deliverable";
        }
      }
      $changed = FALSE;
      if (isset(self::HUB_DESCRIPTIONS[$slug]) && trim((string) $actor->getDescription()) === '') {
        $actor->set('description', ['value' => self::HUB_DESCRIPTIONS[$slug], 'format' => 'plain_text']);
        $filled[] = "actor $slug: description";
        $changed = TRUE;
      }
      if (isset(self::HUB_INTROS[$slug]) && $actor->get('field_intro')->isEmpty()) {
        $actor->set('field_intro', ['value' => self::HUB_INTROS[$slug], 'format' => 'basic_html']);
        $filled[] = "actor $slug: intro";
        $changed = TRUE;
      }
      $seeded = $this->state->get(self::FEATURED_STATE, []);
      if (isset(self::HUB_FEATURED[$slug]) && !in_array($slug, $seeded, TRUE) && $actor->hasField('field_featured_outputs')) {
        if ($actor->get('field_featured_outputs')->isEmpty()) {
          $ids = [];
          foreach (self::HUB_FEATURED[$slug] as $key) {
            $found = $nodes->loadByProperties(['type' => 'output', 'field_source_key' => $key]);
            if ($found) {
              $ids[] = (int) reset($found)->id();
            }
          }
          // Outputs not imported yet: try again on the next run.
          if (count($ids) === count(self::HUB_FEATURED[$slug])) {
            $actor->set('field_featured_outputs', $ids);
            $filled[] = "actor $slug: featured outputs";
            $changed = TRUE;
            $this->state->set(self::FEATURED_STATE, [...$seeded, $slug]);
          }
        }
        else {
          $this->state->set(self::FEATURED_STATE, [...$seeded, $slug]);
        }
      }
      if ($changed) {
        $actor->save();
      }
    }

    foreach (self::FEATURES as $slug => $f) {
      if ($nodes->loadByProperties(['type' => 'feature', 'field_slug' => $slug])) {
        continue;
      }
      $outputs = [];
      foreach ($f['outputs'] as $key) {
        $found = $nodes->loadByProperties(['type' => 'output', 'field_source_key' => $key]);
        if ($found) {
          $outputs[] = (int) reset($found)->id();
        }
      }
      $hubs = [];
      foreach ($f['hubs'] as $hub) {
        $found = $terms->loadByProperties(['vid' => 'actor', 'field_slug' => $hub]);
        if ($found) {
          $hubs[] = (int) reset($found)->id();
        }
      }
      // Outputs or hubs not imported yet: try again on the next run.
      if (count($outputs) < count($f['outputs']) || count($hubs) < count($f['hubs'])) {
        continue;
      }
      $nodes->create([
        'type' => 'feature', 'title' => $f['title'], 'field_slug' => $slug, 'field_summary' => $f['summary'],
        'field_body' => ['value' => $f['body'], 'format' => 'basic_html'],
        'field_url' => ['uri' => $f['url'], 'title' => $f['link_text']],
        'field_references' => $outputs, 'field_actors' => $hubs, 'status' => 1, 'uid' => 1,
      ])->save();
      $created[] = "feature page $slug";
    }
    return ['created' => $created, 'filled' => $filled];
  }

}
