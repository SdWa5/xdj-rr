<?php

namespace App\Device;

/**
 * One device to test, as defined by a validated file in devices/.
 *
 * The slug is the file name without .yaml. The definition keeps the processed structure of
 * DeviceConfiguration; controls() flattens its modes and groups into one lookup by control id.
 */
final class Device
{
    /** @var array<string, array{id: string, name: string, kind: string, extra: string, group: string, mode: string}> */
    private readonly array $controls;

    /**
     * @param array<string, mixed> $definition
     */
    public function __construct(
        private readonly string $slug,
        private readonly array $definition,
    ) {
        $controls = [];
        foreach ($definition['modes'] as $mode) {
            foreach ($mode['groups'] as $group) {
                foreach ($group['items'] as $item) {
                    $controls[$item['id']] = [
                        'id' => $item['id'],
                        'name' => $item['name'],
                        'kind' => $item['kind'],
                        'extra' => $item['extra'],
                        'group' => $group['name'],
                        'mode' => $mode['badge'],
                    ];
                }
            }
        }
        $this->controls = $controls;
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function name(): string
    {
        return $this->definition['name'];
    }

    public function title(): string
    {
        return $this->definition['title'];
    }

    public function summary(): string
    {
        return $this->definition['summary'];
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return $this->definition;
    }

    /**
     * @return array<string, array{id: string, name: string, kind: string, extra: string, group: string, mode: string}>
     */
    public function controls(): array
    {
        return $this->controls;
    }

    public function hasControl(string $id): bool
    {
        return isset($this->controls[$id]);
    }

    /**
     * @return list<string> the symptom chips offered for the control's kind
     */
    public function symptomsOf(string $id): array
    {
        $kind = $this->controls[$id]['kind'] ?? null;

        return null === $kind ? [] : array_values($this->definition['kinds'][$kind]['symptoms']);
    }

    /**
     * The part of the definition the browser needs to draw the list and the map.
     *
     * @return array<string, mixed>
     */
    public function clientData(): array
    {
        return [
            'slug' => $this->slug,
            'kinds' => $this->definition['kinds'],
            'modes' => $this->definition['modes'],
            'map' => $this->definition['map'],
        ];
    }
}
