<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\View\Frontend\Templates;

use DOMDocument;
use DOMXPath;
use Emico\AttributeLanding\Api\Data\LandingPageInterface;
use Emico\AttributeLanding\Api\UrlRewriteGeneratorInterface;
use Emico\CodeCept\Test\Unit;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Escaper;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Translate\InlineInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\TemplateEngine\Php;
use Magento\Framework\ZendEscaper;
use Mockery;
use Mockery\MockInterface;
use ReflectionProperty;

class OverviewPageViewTemplateTest extends Unit
{
    // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
    public function _after(): void
    {
        Mockery::close();
    }

    public function testLandingPageLinkContainsCategoryUrlSuffix(): void
    {
        if (!interface_exists(UrlRewriteGeneratorInterface::class)) {
            $this->markTestSkipped('Emico_AttributeLanding is not installed');
        }

        $landingPage = $this->createLandingPage(UrlRewriteGeneratorInterface::class);
        $landingPage->shouldReceive('getUrlRewriteRequestPath')->andReturn('red-pants.html');

        $this->assertSame('red-pants.html', $this->renderLandingPageLink($landingPage));
    }

    public function testLandingPageLinkFallsBackToUrlPathForOtherLandingPageImplementations(): void
    {
        $this->assertSame('red-pants', $this->renderLandingPageLink($this->createLandingPage()));
    }

    private function createLandingPage(string ...$interfaces): MockInterface
    {
        $landingPage = Mockery::mock(LandingPageInterface::class, ...$interfaces);
        $landingPage->shouldReceive('getUrlPath')->andReturn('red-pants');
        $landingPage->shouldReceive('getHeading')->andReturn('Red pants');

        return $landingPage;
    }

    private function renderLandingPageLink(MockInterface $landingPage): string
    {
        // The template only renders for Emico_AttributeLanding, which is not a dependency of this module
        $block = Mockery::mock(Template::class);
        $block->shouldReceive('getContentFirst')->andReturn('');
        $block->shouldReceive('getContentLast')->andReturn('');
        $block->shouldReceive('getLandingPages')->andReturn([$landingPage]);
        $block->shouldReceive('getLandingPageImage')->andReturn('image.jpg');

        $templateFile = (new ComponentRegistrar())->getPath(ComponentRegistrar::MODULE, 'Tweakwise_TweakwiseHyva')
            . '/view/frontend/templates/overview-page/view.phtml';
        $engine = new Php(Mockery::mock(ObjectManagerInterface::class));
        $html = $engine->render($block, $templateFile, ['block' => $block, 'escaper' => $this->createEscaper()]);

        $document = new DOMDocument();
        $document->loadHTML('<html><body>' . $html . '</body></html>', LIBXML_NOERROR);

        return (string) (new DOMXPath($document))->evaluate('string(//a/@href)');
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
