<?php

declare(strict_types=1);

use Plandalf\ILIAS\Fields;
use Plandalf\ILIAS\Markup;
use PHPUnit\Framework\TestCase;

final class ComponentTest extends TestCase
{
    public function testPage(): void
    {
        global $DIC;
        require_once 'ilias_version.php';
        $structure = (new ilCtrlStructureArtifactObjective())->build()->serialize();
        foreach (['ilplandalfpagecomponentconfiggui','ilplandalfpagecomponentplugingui'] as $controller) {
            $this->assertSame(!getenv('REMOVED'), str_contains($structure, $controller));
        }
        $factory = new ILIAS\Data\Factory();
        $state = $this->createStub(ilPluginStateDB::class);
        $state->method('isPluginActivated')->willReturn(true);
        $state->method('getCurrentPluginVersion')->willReturn($factory->version('1.0.0'));
        $state->method('getCurrentPluginDBVersion')->willReturn(0);
        $repo = new class ($factory, $state, $factory->version(ILIAS_VERSION_NUMERIC)) extends ilArtifactComponentRepository {
            protected function readComponentData(): array
            {
                return $this->data(new ilComponentBuildComponentInfoObjective());
            }

            protected function readPluginData(): array
            {
                return $this->data(new ilComponentBuildPluginInfoObjective());
            }

            private function data($builder): array
            {
                $file = tempnam(dirname(getcwd()), 'artifact');
                file_put_contents($file, $builder->build()->serialize());
                $result = require $file;
                unlink($file);
                return $result;
            }
        };
        $DIC = new ILIAS\DI\Container();
        $DIC['component.repository'] = $repo;
        $plugins = $this->createStub(ilComponentFactory::class);
        $DIC['component.factory'] = $plugins;
        $language = $this->createStub(ilLanguage::class);
        $DIC['lng'] = $language;
        $DIC["tpl"] = $this->createStub(ilGlobalTemplateInterface::class);
        $ctrl = $this->createStub(ilCtrl::class);
        $ctrl->method('getFormAction')->willReturn('ilias.php');
        $DIC['ilCtrl'] = $ctrl;
        $pc = (new ReflectionClass(ilPCPlugged::class))->newInstanceWithoutConstructor();
        $pc->setPage((new ReflectionClass(ilContentPagePage::class))->newInstanceWithoutConstructor());
        $pc->init();
        $marker = '{{{{{Plugged<pl/>PlandalfPageComponent<pl/>1.0.0<pl/>kind<pl/>checkout<pl/>link<pl/>course}}}}}';
        $this->assertSame('plain [plandalf]', $pc->modifyPageContentPostXsl('plain [plandalf]', 'presentation'));
        if (getenv('REMOVED')) {
            $this->assertFalse($repo->hasPluginId('pcpld'));
            $this->assertSame('before after', $pc->modifyPageContentPostXsl('before' . $marker . 'after', 'presentation'));
            return;
        }

        $info = $repo->getPluginSlotById('pgcp')->getPluginById('pcpld');
        $this->assertTrue($info->isActive());
        $this->assertTrue(class_exists($info->getConfigGUIClassName()));
        $this->assertTrue(class_exists(Plandalf\ILIAS\Layout::class));
        $this->assertSame('en', (new ilPluginLanguage($info))->getAvailableLangFiles()[0]['key']);
        $strings = [];
        foreach (file($info->getPath() . '/lang/ilias_en.lang', FILE_IGNORE_NEW_LINES) as $line) {
            [$k,$v] = explode('#:#', $line);
            $strings[$k] = $v;
        }
        $plugin = $this->getMockBuilder($info->getClassName())->disableOriginalConstructor()
            ->onlyMethods(['settings','txt','getPluginName','getId'])->getMock();
        $plugin->method('getPluginName')->willReturn($info->getName());
        $plugin->method('txt')->willReturnCallback(static fn($key) => $strings[$key]);
        $settings = (new ReflectionClass(ilSetting::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty(ilSetting::class, 'setting'))->setValue($settings, [
            'host' => 'webflow-review-studio.plandalf.dev','default_mode' => 'test',
        ]);
        $plugin->method('settings')->willReturn($settings);
        $plugin->method('getId')->willReturn('pcpld');
        $refinery = new ILIAS\Refinery\Factory($factory, $language);
        $post = [];
        $request = $this->createStub(Psr\Http\Message\ServerRequestInterface::class);
        $request->method('getParsedBody')->willReturnCallback(static function () use (&$post) {
            return $post;
        });
        $http = $this->createStub(ILIAS\HTTP\Services::class);
        $http->method('request')->willReturn($request);
        $http->method('wrapper')->willReturn(new ILIAS\HTTP\Wrapper\WrapperFactory($request));
        $DIC['http'] = $http;
        $DIC['refinery'] = $refinery;
        $global = new ILIAS\GlobalScreen\Services(
            $this->createStub(ILIAS\GlobalScreen\Provider\ProviderFactory::class),
            $this->createStub(ILIAS\DI\UIServices::class)
        );
        $DIC['global_screen'] = $global;
        (new ReflectionProperty(ilPlugin::class, 'provider_collection'))->setValue($plugin, new ILIAS\GlobalScreen\Provider\PluginProviderCollection());
        (new ReflectionMethod($plugin, 'init'))->invoke($plugin);
        $provider = $plugin->getGlobalScreenProviderCollection()->getModificationProvider();
        $this->assertNotEmpty($provider->isInterestedInContexts()->getStack());
        $contexts = new ILIAS\GlobalScreen\ScreenContext\Stack\CalledContexts(new ILIAS\GlobalScreen\ScreenContext\ContextRepository());
        $provider->getContentModification($contexts);
        $this->assertCount(0, iterator_to_array($global->layout()->meta()->getOnLoadCode()->getItems()));
        (new ReflectionProperty(ilSetting::class, 'setting'))->setValue($settings, $settings->getAll() + ['everywhere' => 'yes']);
        $provider->getContentModification($contexts);
        $codes = iterator_to_array($global->layout()->meta()->getOnLoadCode()->getItems());
        $this->assertCount(1, $codes);
        $this->assertStringContainsString('webflow-review-studio.plandalf.dev', $codes[0]->getContent());
        $plugins->method('getPlugin')->willReturn($plugin);
        $this->assertFalse($plugin->isValidParentType('wpg'));
        $this->assertSame('', $plugin->getUIClassInstance()->getElementHTML('presentation', ['kind' => 'checkout','link' => 'x'], '1.0.0'));
        foreach (['checkout' => 'present','embed' => 'mount','timer' => 'promo'] as $kind => $attr) {
            (new ReflectionProperty(ilPlandalfPageComponentPluginGUI::class, 'loaded'))->setValue(null, false);
            $m = '{{{{{Plugged<pl/>PlandalfPageComponent<pl/>1.0.0<pl/>kind<pl/>' . $kind
                . '<pl/>link<pl/>https://example.org/o/photography-course-bundle-ZJqYbR5lP36?x=1<pl/>label<pl/>Buy now for $249'
                . ($kind === 'timer' ? '<pl/>timer<pl/>spring' : '') . '}}}}}';
            $html = $pc->modifyPageContentPostXsl($m, 'presentation');
            $this->assertStringContainsString('data-plandalf-' . $attr, $html);
            $this->assertStringContainsString(Markup::script($settings->get('host')), $html);
            if ($kind !== 'timer') {
                $this->assertStringContainsString('mode="test"', $html);
            }
            echo $html . PHP_EOL;
            $this->assertStringNotContainsString('<script', $pc->modifyPageContentPostXsl($m, 'presentation'));
            $this->assertStringNotContainsString('<script', $pc->modifyPageContentPostXsl($m, 'edit'));
        }


        foreach ([Fields::shop(), Fields::element($plugin)] as $fields) {
            $form = Fields::build($plugin, $plugin, $fields, []);
            foreach ($fields as $key => [$value,$options]) {
                $input = $form->getItemByPostVar($key);
                $this->assertNotEmpty($input->getTitle());
                if ($options) {
                    $this->assertSame(array_keys($options), array_keys($input->getOptions()));
                    foreach ($input->getOptions() as $label) {
                        $this->assertNotEmpty($label);
                    }
                }
                if ($key === 'mode' || $key === 'default_mode') {
                    $this->assertStringContainsString('Test domains', $input->getInfo());
                }
                if ($key === 'host') {
                    (new ReflectionProperty($input, 'refinery'))->setValue($input, $refinery);
                    foreach (['bad.com','plandalf.dev','bad..plandalf.dev','x.plandalf.dev:80','bad.plandalf.dev"'] as $host) {
                        $input->setRequestParam('host', $host);
                        $this->assertFalse($input->checkInput());
                        $this->assertStringContainsString('shop.plandalf.dev', $input->getAlert());
                        $this->assertSame('', Markup::script($host));
                    }
                    $input->setRequestParam('host', 'school.plandalf.dev');
                    $this->assertTrue($input->checkInput());
                }
            }
        }
        $post = ['host' => 'bad.example','default_mode' => 'test','everywhere' => 'no'];
        $shop = Fields::build($plugin, $plugin, Fields::shop(), []);
        $this->assertNull(Fields::read($shop, Fields::shop(), $plugin));
        $this->assertNotEmpty($shop->getItemByPostVar('host')->getAlert());
        $post['host'] = 'studio.plandalf.dev';
        $shop = Fields::build($plugin, $plugin, Fields::shop(), []);
        $this->assertSame($post, Fields::read($shop, Fields::shop(), $plugin));
        $fields = Fields::element($plugin);
        $post = array_map(static fn($field) => $field[0], $fields);
        $post['label'] = 'Remember this';
        $form = Fields::build($plugin, $plugin, $fields, []);
        $this->assertNull(Fields::read($form, $fields, $plugin));
        $this->assertSame('Remember this', $form->getItemByPostVar('label')->getValue());
        $this->assertNotEmpty($form->getItemByPostVar('link')->getAlert());
        $this->assertSame('', Markup::render('timer', ['timer' => 'bad"']));
        $this->assertSame('', Markup::render('checkout', ['link' => 'https://example.org/']));
        $this->assertStringNotContainsString('<script>', Markup::render('checkout', ['link' => 'x','class' => '"><script>','label' => '<script>']));
    }
}
