<?php

declare(strict_types=1);

namespace Plandalf\ILIAS;

use ILIAS\GlobalScreen\Scope\Layout\Factory\ContentModification;
use ILIAS\GlobalScreen\Scope\Layout\Provider\AbstractModificationPluginProvider;
use ILIAS\GlobalScreen\ScreenContext\Stack\CalledContexts;
use ILIAS\GlobalScreen\ScreenContext\Stack\ContextCollection;

final class Layout extends AbstractModificationPluginProvider
{
    protected \ILIAS\GlobalScreen\Identification\PluginIdentificationProvider $if;

    public function isInterestedInContexts(): ContextCollection
    {
        return $this->context_collection->main()->repository()->desktop()->internal()->external()->administration()->lti();
    }

    public function getContentModification(CalledContexts $screen_context_stack): ?ContentModification
    {
        $settings = $this->plugin->settings();
        $host = $settings->get('host', 'admin.plandalf.dev');
        if ($settings->get('everywhere') === 'yes' && Markup::host($host)) {
            $this->globalScreen()->layout()->meta()->addOnloadCode(
                'if(!document.querySelector(\'script[src$="/js/plandalf-sdk.js"]\')){'
                . 'const s=document.createElement("script");s.async=true;s.src="https://' . strtolower($host)
                . '/js/plandalf-sdk.js";document.head.appendChild(s);}'
            );
        }
        return null;
    }
}
