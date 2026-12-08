<?php

/**
 * @file
 * One-time content updates, run by `drush deploy` (after config import).
 */

use Drupal\achieve_core\Import\ProjectCopySeeder;

/**
 * CoAct page: replace the drafted second paragraph with the CoAct team's text.
 *
 * Only if the drafted paragraph is still there unchanged, so edits made in Drupal are kept.
 */
function achieve_core_deploy_coact_second_paragraph(): string {
  $old = '<p>The database was formerly known as N-CID. ACHIEVE draws on it to study how CCIs develop and perform: for example, Section II of the Yearbook of Global Climate Action 2025 analyses 387 initiatives in the CoAct Database, in work by the ACHIEVE, BioCAM4 and CAMDA projects.</p>';
  $nodes = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'feature', 'field_slug' => 'coact']);
  $node = $nodes ? reset($nodes) : NULL;
  if (!$node) {
    return 'No CoAct page yet: achieve:seed creates it with the new text.';
  }
  $body = (string) $node->get('field_body')->value;
  if (!str_contains($body, $old)) {
    return 'CoAct page: the drafted paragraph is not there (edited in Drupal); left unchanged.';
  }
  $node->set('field_body', ['value' => str_replace($old, ProjectCopySeeder::COACT_SECOND_PARAGRAPH, $body), 'format' => $node->get('field_body')->format ?: 'basic_html']);
  $node->setNewRevision(TRUE);
  $node->setRevisionLogMessage('CoAct team text for the second paragraph (deploy hook).');
  $node->save();
  return 'CoAct page: second paragraph replaced with the CoAct team text.';
}
