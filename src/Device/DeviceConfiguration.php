<?php

namespace App\Device;

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Schema of one device file in devices/*.yaml.
 *
 * It checks structure and types only. References between sections, such as a map shape naming an unknown
 * control, are checked by DeviceValidator. The format is described in docs/devices.md.
 *
 * An optional text that is left empty in YAML arrives as null and counts as its default (treatNullLike).
 */
final class DeviceConfiguration implements ConfigurationInterface
{
    public const SHAPE_TYPES = ['button', 'pad', 'round', 'knob', 'rotary', 'slide', 'vfader', 'hfader', 'ring', 'label', 'decor'];
    public const SHAPE_STYLES = ['plain', 'in', 'hdr', 'decor', 'front'];

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('device');
        $root = $treeBuilder->getRootNode();

        $root
            ->children()
                ->scalarNode('name')->isRequired()->cannotBeEmpty()->end()
                ->scalarNode('title')->isRequired()->cannotBeEmpty()->end()
                ->scalarNode('summary')->defaultValue('')->treatNullLike('')->end()
                ->arrayNode('intro')
                    ->isRequired()
                    ->children()
                        ->scalarNode('title')->isRequired()->cannotBeEmpty()->end()
                        ->arrayNode('steps')->isRequired()->requiresAtLeastOneElement()->scalarPrototype()->end()->end()
                        ->scalarNode('note')->defaultValue('')->treatNullLike('')->end()
                    ->end()
                ->end()
                ->scalarNode('footer')->defaultValue('')->treatNullLike('')->end()
                ->append($this->kindsNode())
                ->append($this->modesNode())
                ->append($this->mapNode())
            ->end();

        return $treeBuilder;
    }

    private function kindsNode(): ArrayNodeDefinition
    {
        $node = new ArrayNodeDefinition('kinds');
        $node
            ->isRequired()
            ->requiresAtLeastOneElement()
            ->normalizeKeys(false)
            ->useAttributeAsKey('name')
            ->arrayPrototype()
                ->children()
                    ->arrayNode('symptoms')->isRequired()->requiresAtLeastOneElement()->scalarPrototype()->end()->end()
                    ->scalarNode('hint')->defaultValue('')->treatNullLike('')->end()
                    ->scalarNode('placeholder')->defaultValue('What you saw')->treatNullLike('What you saw')->end()
                    ->booleanNode('donor')->defaultFalse()->end()
                ->end()
            ->end();

        return $node;
    }

    private function modesNode(): ArrayNodeDefinition
    {
        $node = new ArrayNodeDefinition('modes');
        $node
            ->isRequired()
            ->requiresAtLeastOneElement()
            ->arrayPrototype()
                ->children()
                    ->scalarNode('key')->isRequired()->cannotBeEmpty()->end()
                    ->scalarNode('badge')->isRequired()->cannotBeEmpty()->end()
                    ->scalarNode('title')->isRequired()->cannotBeEmpty()->end()
                    ->scalarNode('how')->defaultValue('')->treatNullLike('')->end()
                    ->arrayNode('scale')
                        ->children()
                            ->arrayNode('marks')->isRequired()->requiresAtLeastOneElement()->scalarPrototype()->end()->end()
                            ->scalarNode('label')->defaultValue('')->treatNullLike('')->end()
                        ->end()
                    ->end()
                    ->arrayNode('groups')
                        ->isRequired()
                        ->requiresAtLeastOneElement()
                        ->arrayPrototype()
                            ->children()
                                ->scalarNode('name')->isRequired()->cannotBeEmpty()->end()
                                ->arrayNode('items')
                                    ->isRequired()
                                    ->requiresAtLeastOneElement()
                                    ->arrayPrototype()
                                        ->children()
                                            ->scalarNode('id')
                                                ->isRequired()
                                                ->validate()
                                                    ->ifTrue(static fn (mixed $id): bool => !\is_string($id) || !preg_match('/^[a-z0-9-]{1,64}$/', $id))
                                                    ->thenInvalid('Control id %s must be 1 to 64 characters of a-z, 0-9 and "-".')
                                                ->end()
                                            ->end()
                                            ->scalarNode('name')->isRequired()->cannotBeEmpty()->end()
                                            ->scalarNode('kind')->isRequired()->cannotBeEmpty()->end()
                                            ->scalarNode('extra')->defaultValue('')->treatNullLike('')->end()
                                        ->end()
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $node;
    }

    private function mapNode(): ArrayNodeDefinition
    {
        $node = new ArrayNodeDefinition('map');
        $node
            ->isRequired()
            ->children()
                ->scalarNode('description')->defaultValue('')->treatNullLike('')->end()
                ->scalarNode('heat_legend')->defaultValue('')->treatNullLike('')->end()
                ->scalarNode('columns')->isRequired()->cannotBeEmpty()->end()
                ->arrayNode('areas')->isRequired()->requiresAtLeastOneElement()->scalarPrototype()->end()->end()
                ->arrayNode('off_panel')
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode('id')->isRequired()->cannotBeEmpty()->end()
                            ->scalarNode('label')->isRequired()->cannotBeEmpty()->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('panels')
                    ->isRequired()
                    ->requiresAtLeastOneElement()
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode('key')->isRequired()->cannotBeEmpty()->end()
                            ->scalarNode('title')->isRequired()->cannotBeEmpty()->end()
                            ->scalarNode('area')->isRequired()->cannotBeEmpty()->end()
                            ->integerNode('width')->isRequired()->min(1)->end()
                            ->integerNode('height')->isRequired()->min(1)->end()
                            ->arrayNode('shapes')
                                ->isRequired()
                                ->requiresAtLeastOneElement()
                                ->arrayPrototype()
                                    ->children()
                                        ->enumNode('type')->isRequired()->values(self::SHAPE_TYPES)->end()
                                        ->scalarNode('id')->end()
                                        ->floatNode('x')->end()
                                        ->floatNode('y')->end()
                                        ->floatNode('cx')->end()
                                        ->floatNode('cy')->end()
                                        ->floatNode('w')->end()
                                        ->floatNode('h')->end()
                                        ->floatNode('r')->end()
                                        ->floatNode('width')->end()
                                        ->scalarNode('label')->end()
                                        ->scalarNode('text')->end()
                                        ->booleanNode('inside')->defaultFalse()->end()
                                        ->booleanNode('heat')->defaultFalse()->end()
                                        ->enumNode('style')->values(self::SHAPE_STYLES)->end()
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $node;
    }
}
