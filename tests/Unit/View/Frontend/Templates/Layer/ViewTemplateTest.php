<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\View\Frontend\Templates\Layer;

use DOMDocument;
use DOMXPath;
use Emico\CodeCept\Test\Unit;
use Magento\Catalog\Model\Layer;
use Magento\Catalog\Model\Layer\State;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Escaper;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Translate\InlineInterface;
use Magento\Framework\View\TemplateEngine\Php;
use Magento\Framework\ZendEscaper;
use Magento\LayeredNavigation\Block\Navigation;
use Mockery;
use ReflectionProperty;
use Mockery\MockInterface;
use Tweakwise\Magento2Tweakwise\Model\NavigationConfig;

class ViewTemplateTest extends Unit
{
    // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
    public function _after(): void
    {
        Mockery::close();
    }

    /**
     * An assistant answer without results hides the filters, the assistant must stay available
     */
    public function testAssistantIsRenderedWhenTheFiltersAreHidden(): void
    {
        $block = $this->createBlock('<section data-tw-assistant=""></section>');
        $block->shouldNotReceive('getFilters');

        $xpath = $this->parse($this->render($block));

        $this->assertSame(
            1,
            $xpath->query('//*[contains(@class, "filter-content")]/section[@data-tw-assistant]')->length
        );
        $this->assertSame(1, $xpath->query('//form[@id="facet-filter-form"]')->length);
        $this->assertSame(0, $xpath->query('//*[@id="narrow-by-list"]')->length);
    }

    public function testNothingIsRenderedWhenTheFiltersAndTheAssistantAreHidden(): void
    {
        $this->assertSame('', trim($this->render($this->createBlock(''))));
    }

    private function createBlock(string $assistantHtml): Navigation&MockInterface
    {
        $state = Mockery::mock(State::class);
        $state->shouldReceive('getFilters')->andReturn([]);
        $layer = Mockery::mock(Layer::class);
        $layer->shouldReceive('getState')->andReturn($state);

        $navigationConfig = Mockery::mock(NavigationConfig::class);
        $navigationConfig->shouldReceive('getJsFormConfig')->andReturn('{}');
        $navigationConfig->shouldReceive('isFormFilters')->andReturn(false);
        $navigationConfig->shouldReceive('getFilterFormInput')->andReturn([]);

        $block = Mockery::mock(Navigation::class);
        $block->shouldReceive('canShowBlock')->andReturn(false);
        $block->shouldReceive('getTemplateFile')
            ->with('Tweakwise_Magento2Tweakwise::layer/assistant.phtml')
            ->andReturn('assistant.phtml');
        $block->shouldReceive('fetchView')->with('assistant.phtml')->andReturn($assistantHtml);
        $block->shouldReceive('getData')->with('tweakwise_navigation_config')->andReturn($navigationConfig);
        $block->shouldReceive('getLayer')->andReturn($layer);
        $block->shouldReceive('getChildHtml')->andReturn('');

        return $block;
    }

    private function parse(string $html): DOMXPath
    {
        $document = new DOMDocument();
        $document->loadHTML($html, LIBXML_NOERROR);

        return new DOMXPath($document);
    }

    private function render(Navigation $block): string
    {
        $templateFile = (new ComponentRegistrar())->getPath(ComponentRegistrar::MODULE, 'Tweakwise_TweakwiseHyva')
            . '/view/frontend/templates/layer/view.phtml';
        $engine = new Php(Mockery::mock(ObjectManagerInterface::class));

        return $engine->render($block, $templateFile, ['block' => $block, 'escaper' => $this->createEscaper()]);
    }

    /**
     * The escaper resolves its dependencies through the object manager, which is not available here
     */
    private function createEscaper(): Escaper
    {
        $translateInline = Mockery::mock(InlineInterface::class);
        $translateInline->shouldReceive('processResponseBody')->andReturnUsing(fn ($body) => $body);
        $translateInline->shouldReceive('isAllowed')->andReturn(false);

        $escaper = new Escaper();
        (new ReflectionProperty(Escaper::class, 'translateInline'))->setValue($escaper, $translateInline);
        (new ReflectionProperty(Escaper::class, 'escaper'))->setValue($escaper, new ZendEscaper());

        return $escaper;
    }
}
