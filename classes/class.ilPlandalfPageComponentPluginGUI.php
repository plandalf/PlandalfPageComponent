<?php

declare(strict_types=1);

use Plandalf\ILIAS\Fields;
use Plandalf\ILIAS\Markup;

/**
 * @ilCtrl_isCalledBy ilPlandalfPageComponentPluginGUI: ilPCPluggedGUI
 */
class ilPlandalfPageComponentPluginGUI extends ilPageComponentPluginGUI
{
    private static bool $loaded = false;

    public function executeCommand(): void
    {
        global $DIC;
        match ($DIC->ctrl()->getCmd()) {
            'create_plug' => $this->create(),
            'update' => $this->form(false, true),
            'cancel' => $this->returnToParent(),
            default => $this->edit(),
        };
    }

    public function insert(): void
    {
        $this->form(true, false);
    }

    public function edit(): void
    {
        $this->form(false, false);
    }

    public function create(): void
    {
        $this->form(true, true);
    }

    private function form(bool $create, bool $save): void
    {
        global $DIC;
        $fields = Fields::element($this->plugin);
        $form = Fields::build($this, $this->plugin, $fields, $create ? [] : $this->getProperties());
        if ($create) {
            $this->addCreationButton($form);
        } else {
            $form->addCommandButton('update', $this->lng->txt('save'));
        }
        $form->addCommandButton('cancel', $this->lng->txt('cancel'));
        if ($save && $DIC->http()->request()->getMethod() === 'POST') {
            $values = Fields::read($form, $fields, $this->plugin);
            if ($values !== null) {
                if ($create ? $this->createElement($values) : $this->updateElement($values)) {
                    $this->returnToParent();
                    return;
                }
                $DIC['tpl']->setOnScreenMessage('failure', $this->plugin->txt('failed'));
            }
        }
        $DIC['tpl']->setContent($form->getHTML());
    }

    public function getElementHTML(string $a_mode, array $a_properties, string $plugin_version): string
    {
        $kind = $a_properties['kind'] ?? '';
        if (!$this->plugin->isValidParentType($this->plugin->getParentType()) || !in_array($kind, ['checkout','embed','timer'], true)) {
            return '';
        }
        if ($a_mode === 'edit') {
            return htmlspecialchars($this->plugin->txt($kind === 'timer' ? 'timer_type' : $kind), ENT_QUOTES, 'UTF-8');
        }
        if (!in_array($a_mode, ['presentation', 'preview'], true)) {
            return '';
        }
        $settings = $this->plugin->settings();
        $script = Markup::script($settings->get('host', 'admin.plandalf.dev'));
        if (!$script) {
            return '';
        }
        if ($kind === 'timer') {
            $a_properties['frame'] = $a_properties['show'] ?? 'inline';
        }
        $html = Markup::render($kind, $a_properties, $settings->get('default_mode'));
        if ($html && !self::$loaded) {
            self::$loaded = true;
            return $html . $script;
        }
        return $html;
    }
}
