<?php

declare(strict_types=1);

namespace Drupal\meck_tabs\Controller;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\AnnounceCommand;
use Drupal\Core\Ajax\CloseModalDialogCommand;
use Drupal\Core\Ajax\MessageCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_tabs\TabsContent;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Edits a component shown in a tab, in a modal dialog (1.2.0).
 *
 * The page is the component's own entity form (Custom block library block
 * or Block layout block). Opened from the Meck Tabbed block form with core's
 * use-ajax + data-dialog-type="modal". Saving runs the form's own submit
 * handlers, then closes the dialog over AJAX (the page behind, often the
 * Layout Builder tray, stays as it is) and focus goes back to the Edit link
 * that opened it. The Delete link is not offered in the dialog: a shared
 * component is never deleted from here. Access: the entity's update access.
 */
final class EditItemController extends ControllerBase {

  /**
   * The wrapper id of the form in the dialog.
   */
  public const WRAPPER = 'meck-tabs-edit-item-form';

  public function __construct(protected TabsContent $content) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static($container->get('meck_tabs.content'));
  }

  /**
   * Update access to the referenced entity.
   */
  public function access(string $kind, string $id, AccountInterface $account): AccessResultInterface {
    $entity = $this->content->editEntity($kind, $id);
    if ($entity === NULL) {
      return AccessResult::forbidden()->setCacheMaxAge(0);
    }
    return $entity->access('update', $account, TRUE);
  }

  /**
   * The dialog title: "Edit <component>".
   */
  public function title(string $kind, string $id): TranslatableMarkup {
    $entity = $this->content->editEntity($kind, $id);
    return $this->t('Edit @label', ['@label' => $entity ? $entity->label() : $id]);
  }

  /**
   * The component's own edit form.
   */
  public function edit(string $kind, string $id): array {
    $entity = $this->content->editEntity($kind, $id);
    if (!$entity instanceof EntityInterface) {
      throw new NotFoundHttpException();
    }
    $handlers = $entity->getEntityType()->getHandlerClasses()['form'] ?? [];
    $operation = isset($handlers['edit']) ? 'edit' : 'default';
    return $this->entityFormBuilder()->getForm($entity, $operation, ['meck_tabs_dialog' => TRUE]);
  }

  /**
   * Alters the entity form when it is shown by this controller.
   */
  public static function alterForm(array &$form, FormStateInterface $form_state): void {
    if (!$form_state->get('meck_tabs_dialog')) {
      return;
    }
    $form['#prefix'] = '<div id="' . self::WRAPPER . '">';
    $form['#suffix'] = '</div>';
    if (isset($form['actions']['delete'])) {
      $form['actions']['delete']['#access'] = FALSE;
    }
    if (isset($form['actions']['submit'])) {
      $form['actions']['submit']['#submit'][] = [static::class, 'stay'];
      $form['actions']['submit']['#ajax'] = [
        'callback' => [static::class, 'ajaxSave'],
        'wrapper' => self::WRAPPER,
        'disable-refocus' => TRUE,
      ];
    }
  }

  /**
   * Submit handler: no redirect (the dialog closes instead).
   */
  public static function stay(array &$form, FormStateInterface $form_state): void {
    $form_state->disableRedirect();
  }

  /**
   * AJAX: errors stay in the dialog; a saved form closes it.
   */
  public static function ajaxSave(array &$form, FormStateInterface $form_state): AjaxResponse {
    $response = new AjaxResponse();
    if ($form_state->hasAnyErrors()) {
      $form['status_messages'] = ['#type' => 'status_messages', '#weight' => -100];
      return $response->addCommand(new ReplaceCommand('#' . self::WRAPPER, $form));
    }
    $entity = $form_state->getFormObject()->getEntity();
    $message = new TranslatableMarkup('Saved @label. The tab shows it after you save this block.', ['@label' => $entity->label()]);
    \Drupal::messenger()->deleteByType('status');
    return $response
      ->addCommand(new CloseModalDialogCommand())
      ->addCommand(new MessageCommand((string) $message, NULL, ['type' => 'status']))
      ->addCommand(new AnnounceCommand((string) $message));
  }

}
