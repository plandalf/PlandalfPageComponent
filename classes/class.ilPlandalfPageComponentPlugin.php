<?php

declare(strict_types=1);

class ilPlandalfPageComponentPlugin extends ilPageComponentPlugin
{
    protected function init(): void
    {
        global $DIC;
        if (!isset($DIC['global_screen'])) {
            return;
        }
        $this->getGlobalScreenProviderCollection()->setModificationProvider(new Plandalf\ILIAS\Layout($DIC, $this));
    }

    public function isValidParentType(string $a_type): bool
    {
        return in_array($a_type, ['copa', 'cont', 'lm'], true);
    }

    public function settings(): ilSetting
    {
        return new ilSetting('pcpld');
    }

    protected function afterUninstall(): void
    {
        $this->settings()->deleteAll();
    }
}
