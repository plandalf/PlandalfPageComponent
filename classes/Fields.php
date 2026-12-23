<?php

declare(strict_types=1);

namespace Plandalf\ILIAS;

use ilPlugin;
use ilPropertyFormGUI;
use ilSelectInputGUI;
use ilTextInputGUI;

final class Fields
{
    public const HOST = '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+plandalf\.dev$/iD';

    public static function shop(): array
    {
        return [
            'host' => ['admin.plandalf.dev', [], 'host_help'],
            'default_mode' => ['live', Markup::MODES, 'mode_help'],
            'everywhere' => ['no', ['no' => '', 'yes' => '']],
        ];
    }

    public static function element(ilPlugin $plugin): array
    {
        return [
            'kind' => ['checkout', ['checkout' => '', 'embed' => '', 'timer' => 'timer_type'], 'enrolment'],
            'link' => ['', [], 'link_help'],
            'timer' => ['', [], 'timer_help'],
            'label' => [$plugin->txt('buy'), []],
            'frame' => ['modal', Markup::OPEN],
            'show' => ['inline', Markup::SHOW],
            'size' => ['standard', Markup::SIZE],
            'align' => ['left', Markup::ALIGN],
            'class' => ['btn btn-primary', []],
            'mode' => ['default', ['default' => ''] + Markup::MODES, 'mode_help'],
        ];
    }

    public static function build(object $gui, ilPlugin $plugin, array $fields, array $values): ilPropertyFormGUI
    {
        global $DIC;
        $form = new ilPropertyFormGUI();
        $form->setFormAction($DIC->ctrl()->getFormAction($gui));
        $form->setTitle('Plandalf');
        foreach ($fields as $key => $field) {
            [$default, $options] = $field;
            $label = $plugin->txt($key);
            if ($options) {
                $input = new ilSelectInputGUI($label, $key);
                $choices = [];
                foreach (array_keys($options) as $value) {
                    $choices[$value] = $plugin->txt($value === 'timer' ? 'timer_type' : $value);
                }
                $input->setOptions($choices);
            } else {
                $input = new ilTextInputGUI($label, $key);
                $input->setMaxLength(null);
                if ($key === 'host') {
                    $input->setValidationRegexp(self::HOST);
                    $input->setValidationFailureMessage($plugin->txt('invalid_host'));
                }
            }
            if (isset($field[2])) {
                $input->setInfo($plugin->txt($field[2]));
            }
            $input->setValue($values[$key] ?? $default);
            $form->addItem($input);
        }
        return $form;
    }

    public static function read(ilPropertyFormGUI $form, array $fields, ilPlugin $plugin): ?array
    {
        $form->setValuesByPost();
        if (!$form->checkInput()) {
            return null;
        }
        $values = [];
        foreach (array_keys($fields) as $key) {
            $values[$key] = trim($form->getInput($key));
        }
        $error = null;
        if (isset($values['host']) && !Markup::host($values['host'])) {
            $error = 'host';
        } elseif (isset($values['kind'])) {
            $kind = $values['kind'];
            if (($kind === 'timer' || ($kind === 'checkout' && $values['timer'] !== '')) && !Markup::render('timer', $values)) {
                $error = 'timer';
            } elseif ($kind !== 'timer' && !Markup::render('embed', $values)) {
                $error = 'link';
            }
        }
        if ($error) {
            $form->getItemByPostVar($error)->setAlert($plugin->txt('invalid_' . $error));
            return null;
        }
        return $values;
    }
}
