<?php

declare(strict_types=1);

use Plandalf\ILIAS\Fields;

/**
 * @ilCtrl_isCalledBy ilPlandalfPageComponentConfigGUI: ilObjComponentSettingsGUI
 */
class ilPlandalfPageComponentConfigGUI extends ilPluginConfigGUI
{
    public function performCommand(string $cmd): void
    {
        global $DIC;
        $plugin = $this->getPluginObject();
        $settings = $plugin->settings();
        $fields = Fields::shop();
        $form = Fields::build($this, $plugin, $fields, $settings->getAll());
        $form->addCommandButton('save', $DIC->language()->txt('save'));
        if ($cmd === 'save' && $DIC->http()->request()->getMethod() === 'POST') {
            $values = Fields::read($form, $fields, $plugin);
            if ($values !== null) {
                foreach ($values as $key => $value) {
                    $settings->set($key, $value);
                }
                $DIC['tpl']->setOnScreenMessage('success', $plugin->txt('saved'));
            }
        }
        $DIC['tpl']->setContent($form->getHTML());
    }
}
