<?php

namespace App\Device;

/**
 * Checks the references inside a device definition that the schema in DeviceConfiguration cannot express.
 *
 * Every control must belong to a known kind and appear on the map or in map.off_panel, every map shape must
 * name a known control and carry the fields its type draws with, and every panel must sit in a grid area.
 */
final class DeviceValidator
{
    /** Fields each shape type needs; see docs/devices.md#shapes. */
    public const SHAPE_FIELDS = [
        'button' => ['id', 'x', 'y', 'w', 'h', 'label'],
        'pad' => ['id', 'x', 'y', 'w', 'h', 'label'],
        'round' => ['id', 'cx', 'cy', 'r'],
        'knob' => ['id', 'cx', 'cy', 'r', 'label'],
        'rotary' => ['id', 'cx', 'cy', 'label'],
        'slide' => ['id', 'cx', 'cy', 'label'],
        'vfader' => ['id', 'cx', 'y', 'h', 'label'],
        'hfader' => ['id', 'cx', 'cy', 'w', 'label'],
        'ring' => ['id', 'cx', 'cy', 'r', 'width'],
        'label' => ['x', 'y', 'text'],
        'decor' => ['x', 'y', 'w', 'h'],
    ];

    /**
     * @param array<string, mixed> $definition the processed device definition
     *
     * @return list<string> one message per problem, empty when the definition is consistent
     */
    public function validate(array $definition): array
    {
        $errors = [];
        $controls = $this->collectControls($definition, $errors);
        $placed = $this->checkMap($definition['map'], $controls, $errors);

        foreach (array_keys($controls) as $id) {
            if (!isset($placed[$id])) {
                $errors[] = \sprintf('Control "%s" is neither on a map panel nor in map.off_panel.', $id);
            }
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $definition
     * @param list<string>         $errors
     *
     * @return array<string, true> control ids
     */
    private function collectControls(array $definition, array &$errors): array
    {
        $controls = [];
        $modeKeys = [];

        foreach ($definition['modes'] as $mode) {
            if (isset($modeKeys[$mode['key']])) {
                $errors[] = \sprintf('Mode key "%s" is used twice.', $mode['key']);
            }
            $modeKeys[$mode['key']] = true;

            foreach ($mode['groups'] as $group) {
                foreach ($group['items'] as $item) {
                    if (isset($controls[$item['id']])) {
                        $errors[] = \sprintf('Control id "%s" is used twice.', $item['id']);
                    }
                    if (!isset($definition['kinds'][$item['kind']])) {
                        $errors[] = \sprintf('Control "%s" has the unknown kind "%s".', $item['id'], $item['kind']);
                    }
                    $controls[$item['id']] = true;
                }
            }
        }

        return $controls;
    }

    /**
     * @param array<string, mixed> $map
     * @param array<string, true>  $controls
     * @param list<string>         $errors
     *
     * @return array<string, true> control ids that appear on the map or off the panel
     */
    private function checkMap(array $map, array $controls, array &$errors): array
    {
        $placed = [];
        $areaRows = array_map(static fn (string $row): array => preg_split('/\s+/', trim($row)) ?: [], $map['areas']);
        $areaNames = array_fill_keys(array_merge(...$areaRows), true);

        $columnCount = \count($areaRows[0]);
        foreach ($areaRows as $index => $row) {
            if (\count($row) !== $columnCount) {
                $errors[] = \sprintf('map.areas row %d has %d cells, the first row has %d.', $index + 1, \count($row), $columnCount);
            }
        }

        $panelKeys = [];
        foreach ($map['panels'] as $panel) {
            if (isset($panelKeys[$panel['key']])) {
                $errors[] = \sprintf('Panel key "%s" is used twice.', $panel['key']);
            }
            $panelKeys[$panel['key']] = true;

            if (!isset($areaNames[$panel['area']])) {
                $errors[] = \sprintf('Panel "%s" uses the area "%s", which map.areas does not name.', $panel['key'], $panel['area']);
            }

            foreach ($panel['shapes'] as $index => $shape) {
                $where = \sprintf('Panel "%s" shape %d (%s)', $panel['key'], $index + 1, $shape['type']);
                foreach (self::SHAPE_FIELDS[$shape['type']] as $field) {
                    if (!isset($shape[$field])) {
                        $errors[] = \sprintf('%s lacks "%s".', $where, $field);
                    }
                }
                if (!\in_array('id', self::SHAPE_FIELDS[$shape['type']], true)) {
                    if (isset($shape['id'])) {
                        $errors[] = \sprintf('%s is decoration and must not have an id.', $where);
                    }
                    continue;
                }
                if (isset($shape['id'])) {
                    if (!isset($controls[$shape['id']])) {
                        $errors[] = \sprintf('%s names the unknown control "%s".', $where, $shape['id']);
                    }
                    $placed[$shape['id']] = true;
                }
            }
        }

        foreach ($map['off_panel'] as $entry) {
            if (!isset($controls[$entry['id']])) {
                $errors[] = \sprintf('map.off_panel names the unknown control "%s".', $entry['id']);
            }
            $placed[$entry['id']] = true;
        }

        return $placed;
    }
}
