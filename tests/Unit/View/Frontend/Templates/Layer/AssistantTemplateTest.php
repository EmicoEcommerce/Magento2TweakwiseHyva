<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\View\Frontend\Templates\Layer;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Emico\CodeCept\Test\Unit;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Escaper;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Translate\InlineInterface;
use Magento\Framework\View\TemplateEngine\Php;
use Magento\Framework\ZendEscaper;
use Magento\LayeredNavigation\Block\Navigation;
use Mockery;
use ReflectionProperty;
use Tweakwise\Magento2Tweakwise\ViewModel\Assistant;

class AssistantTemplateTest extends Unit
{
    // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
    public function _after(): void
    {
        Mockery::close();
    }

    public function testJsConfigCannotBreakOutOfTheAttribute(): void
    {
        $jsConfig = json_encode(['searchTerm' => 'x" autofocus onfocus="alert(1)', 'label' => "a & 'b'"]);
        $section = $this->renderSection($this->createViewModel(true, null, $jsConfig));

        $this->assertNotNull($section);
        $this->assertFalse($section->hasAttribute('autofocus'));
        $this->assertFalse($section->hasAttribute('onfocus'));
        $this->assertSame('initTweakwiseAssistant(' . $jsConfig . ')', $section->getAttribute('x-data'));
    }

    public function testQuotaReasonDisablesTheComposer(): void
    {
        $xpath = new DOMXPath($this->renderDocument($this->createViewModel(true, 'quota-reached', '{}')));

        $this->assertSame(1, $xpath->query('//textarea[@data-role="tw-assistant-input"][@disabled]')->length);
        $this->assertStringContainsString(
            'usage limit',
            $xpath->query('//*[@data-role="tw-assistant-quota"]')->item(0)->textContent
        );
    }

    public function testNothingIsRenderedWhenTheAssistantIsUnavailable(): void
    {
        $this->assertNull($this->renderSection($this->createViewModel(false, null, '{}')));
    }

    private function createViewModel(bool $available, ?string $reason, string $jsConfig): Assistant
    {
        $viewModel = Mockery::mock(Assistant::class);
        $viewModel->shouldReceive('isAvailable')->andReturn($available);
        $viewModel->shouldReceive('getUnavailableReason')->andReturn($reason);
        $viewModel->shouldReceive('getJsConfig')->andReturn($jsConfig);

        return $viewModel;
    }

    private function renderSection(Assistant $viewModel): ?DOMElement
    {
        $section = (new DOMXPath($this->renderDocument($viewModel)))->query('//section[@data-tw-assistant]')->item(0);

        return $section instanceof DOMElement ? $section : null;
    }

    private function renderDocument(Assistant $viewModel): DOMDocument
    {
        $block = Mockery::mock(Navigation::class);
        $block->shouldReceive('getData')->with('tweakwise_assistant_view_model')->andReturn($viewModel);

        $templateFile = (new ComponentRegistrar())->getPath(ComponentRegistrar::MODULE, 'Tweakwise_TweakwiseHyva')
            . '/view/frontend/templates/layer/assistant.phtml';
        $engine = new Php(Mockery::mock(ObjectManagerInterface::class));
        $html = $engine->render($block, $templateFile, ['block' => $block, 'escaper' => $this->createEscaper()]);

        $document = new DOMDocument();
        $document->loadHTML('<html><body>' . $html . '</body></html>', LIBXML_NOERROR);

        return $document;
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
