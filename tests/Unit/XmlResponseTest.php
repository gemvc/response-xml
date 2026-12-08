<?php

declare(strict_types=1);

namespace Gemvc\Response\Xml\Tests\Unit;

use Gemvc\Response\Contracts\DocumentableResponseInterface;
use Gemvc\Response\Contracts\ResponseDocSpec;
use Gemvc\Response\Contracts\ResponseInterface;
use Gemvc\Response\Xml\XmlResponse;
use PHPUnit\Framework\TestCase;

final class XmlResponseTest extends TestCase
{
    public function testEncodesNestedArraySafelyToXml(): void
    {
        $response = XmlResponse::ok([
            'title' => 'A & B <test>',
            'items' => [
                ['id' => 1, 'active' => true],
                ['id' => 2, 'active' => false],
            ],
        ]);

        $this->assertInstanceOf(ResponseInterface::class, $response);
        $this->assertInstanceOf(DocumentableResponseInterface::class, $response);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/xml; charset=utf-8', $response->getContentType());
        $this->assertStringContainsString('<title>A &amp; B &lt;test&gt;</title>', $response->getBody());
        $this->assertStringContainsString('<active>true</active>', $response->getBody());
    }

    public function testDocumentExampleReturnsXmlSpec(): void
    {
        $spec = XmlResponse::documentExample(['id' => 1, 'name' => 'Widget']);

        $this->assertSame('application/xml; charset=utf-8', $spec->mediaType);
        $this->assertSame(ResponseDocSpec::SYNTAX_XML, $spec->syntaxHint);
        $this->assertStringContainsString('<name>Widget</name>', $spec->exampleBody);
    }
}
