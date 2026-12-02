<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\View\Frontend\Templates;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Emico\CodeCept\Test\Unit;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Escaper;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Translate\InlineInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\TemplateEngine\Php;
use Magento\Framework\ZendEscaper;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mockery;
use ReflectionProperty;
use Tweakwise\Magento2Tweakwise\ViewModel\PersonalMerchandisingAnalytics;

class AnalyticsTemplateTest extends Unit
{
    // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
    public function _after(): void
    {
        Mockery::close();
    }

    /**
     * @dataProvider maliciousSearchTermProvider
     */
    public function testEventsDataCannotBreakOutOfTheAttribute(string $searchTerm): void
    {
        $eventsData = json_encode(
            [['type' => 'search', 'value' => $searchTerm, 'requestId' => '']],
            JSON_HEX_TAG
        );
        $element = $this->renderElement($eventsData);

        $this->assertNotNull($element);
        $this->assertFalse($element->hasAttribute('onmouseover'));
        $this->assertStringContainsString('eventsData: ' . $eventsData . ',', $element->getAttribute('x-data'));
        $this->assertStringContainsString('Tweakwise_Hyva_Analytics(', $element->getAttribute('x-init'));
    }

    public function maliciousSearchTermProvider(): array
    {
        return [
            'single quote closes the attribute' => ["x' onmouseover='alert(1)"],
            'html entity breaks the javascript string' => ['&quot;+alert(1)+&quot;'],
        ];
    }

    private function renderElement(string $eventsData): ?DOMElement
    {
        $store = Mockery::mock(StoreInterface::class);
        $store->shouldReceive('getId')->andReturn(1);
        $storeManager = Mockery::mock(StoreManagerInterface::class);
        $storeManager->shouldReceive('getStore')->andReturn($store);

        $viewModel = Mockery::mock(PersonalMerchandisingAnalytics::class);
        $viewModel->shouldReceive('getEventsData')->andReturn($eventsData);
        $viewModel->shouldReceive('getStoreManager')->andReturn($storeManager);

        $block = Mockery::mock(Template::class);
        $block->shouldReceive('getData')->with('viewModel')->andReturn($viewModel);
        $block->shouldReceive('getData')->with('tweakwise_navigation_config')->andReturn(null);
        $block->shouldReceive('getViewFileUrl')->andReturn('analytics.js');

        $templateFile = (new ComponentRegistrar())->getPath(ComponentRegistrar::MODULE, 'Tweakwise_TweakwiseHyva')
            . '/view/frontend/templates/analytics.phtml';
        $engine = new Php(Mockery::mock(ObjectManagerInterface::class));
        $html = $engine->render($block, $templateFile, ['block' => $block, 'escaper' => $this->createEscaper()]);

        $document = new DOMDocument();
        $document->loadHTML('<html><body>' . $html . '</body></html>', LIBXML_NOERROR);
        $element = (new DOMXPath($document))->query('//div[@x-data]')->item(0);

        return $element instanceof DOMElement ? $element : null;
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
