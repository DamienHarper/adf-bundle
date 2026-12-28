<?php

declare(strict_types=1);

namespace DH\AdfBundle\Tests\Docs;

use DH\AdfBundle\DHAdfBundle;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ConfigurationExtensionInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * @internal
 */
#[Small]
final class ConfigurationPageTest extends TestCase
{
    public function testOptionsAreDocumentedWithTheirDefaultValue(): void
    {
        $extension = new DHAdfBundle()->getContainerExtension();
        $this->assertInstanceOf(ConfigurationExtensionInterface::class, $extension);
        $configuration = $extension->getConfiguration([], new ContainerBuilder());
        $this->assertInstanceOf(ConfigurationInterface::class, $configuration);

        $page = (string) file_get_contents(\dirname(__DIR__, 2).'/docs/configuration.md');
        $this->assertSame(1, preg_match('/^```yaml\n(.+?)^```$/ms', $page, $matches));

        $this->assertSame(['dh_adf' => new Processor()->processConfiguration($configuration, [])], Yaml::parse($matches[1]));
    }
}
