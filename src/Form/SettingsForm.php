<?php

namespace Drupal\ai_detector\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * The API key form. The saved key is never written into the page.
 */
final class SettingsForm extends ConfigFormBase {

  public function getFormId(): string {
    return 'ai_detector_settings';
  }

  protected function getEditableConfigNames(): array {
    return ['ai_detector.settings'];
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $has_key = (string) $this->config('ai_detector.settings')->get('api_key') !== '';
    $form['api_key'] = [
      '#type' => 'password',
      '#title' => $this->t('AssetFeed API key'),
      '#description' => $this->t('Get a key at <a href="https://assetfeed.com/api-keys?utm_source=drupal-ai-detector&utm_medium=plugin">assetfeed.com/api-keys</a>. @state', [
        '@state' => $has_key ? $this->t('A key is saved. Leave this empty to keep it.') : $this->t('No key is saved yet.'),
      ]),
      '#maxlength' => 255,
      '#attributes' => ['autocomplete' => 'off'],
    ];
    $form['remove'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Remove the saved key'),
      '#access' => $has_key,
    ];

    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config('ai_detector.settings');
    $new = trim((string) $form_state->getValue('api_key'));
    if ($form_state->getValue('remove')) {
      $config->set('api_key', '');
    }
    elseif ($new !== '') {
      $config->set('api_key', $new);
    }
    $config->save();
    parent::submitForm($form, $form_state);
  }

}
