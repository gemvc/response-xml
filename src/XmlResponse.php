<?php

declare(strict_types=1);

namespace Gemvc\Response\Xml;

use Gemvc\Response\Contracts\DocumentableResponseInterface;
use Gemvc\Response\Contracts\ResponseDocSpec;
use Gemvc\Response\Contracts\ResponseInterface;

/**
 * DOM-safe XML HTTP response for GEMVC (Apache, Nginx, FrankenPHP, OpenSwoole).
 */
class XmlResponse implements ResponseInterface, DocumentableResponseInterface
{
    private string $body;
    private int $statusCode;
    /** @var array<string, string|list<string>> */
    private array $headers;

    /**
     * @param mixed $data Array/scalar encoded to XML (or raw XML string when `$raw = true`)
     * @param int $statusCode HTTP status code
     * @param string $rootElement Root XML element name
     * @param string $itemElement Element name for numeric list items
     * @param bool $prettyPrint Format output with indentation
     * @param array<string, string|list<string>> $headers Additional headers
     * @param bool $raw When true and `$data` is a string, emit `$data` verbatim
     */
    public function __construct(
        mixed $data,
        int $statusCode = 200,
        string $rootElement = 'response',
        string $itemElement = 'item',
        bool $prettyPrint = true,
        array $headers = [],
        bool $raw = false,
    ) {
        $this->statusCode = $statusCode;
        $this->body = ($raw && is_string($data))
            ? $data
            : self::encodeXml($data, $rootElement, $itemElement, $prettyPrint);
        $this->headers = array_merge(['Content-Type' => self::mediaType()], $headers);
    }

    /**
     * @param array<string, string|list<string>> $headers
     */
    public static function ok(mixed $data, string $rootElement = 'response', array $headers = []): self
    {
        return new self($data, 200, $rootElement, 'item', true, $headers);
    }

    /**
     * @param array<string, string|list<string>> $headers
     */
    public static function raw(string $xml, int $statusCode = 200, array $headers = []): self
    {
        return new self($xml, $statusCode, 'response', 'item', false, $headers, true);
    }

    /**
     * @param string|list<string> $value
     */
    public function withHeader(string $name, string|array $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getContentType(): string
    {
        $ct = $this->headers['Content-Type'] ?? self::mediaType();
        return is_string($ct) ? $ct : self::mediaType();
    }

    /**
     * @return array<string, string|list<string>>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function show(): void
    {
        http_response_code($this->statusCode);
        foreach ($this->headers as $name => $value) {
            if (is_array($value)) {
                foreach ($value as $single) {
                    header("{$name}: {$single}", false);
                }
            } else {
                header("{$name}: {$value}", true);
            }
        }
        echo $this->body;
    }

    public function showSwoole(object $response): void
    {
        foreach ($this->headers as $name => $value) {
            if (is_array($value)) {
                foreach ($value as $single) {
                    // @phpstan-ignore-next-line
                    $response->header($name, $single);
                }
            } else {
                // @phpstan-ignore-next-line
                $response->header($name, $value);
            }
        }
        // @phpstan-ignore-next-line
        $response->status($this->statusCode);
        // @phpstan-ignore-next-line
        $response->end($this->body);
    }

    public static function mediaType(): string
    {
        return 'application/xml; charset=utf-8';
    }

    public static function documentExample(mixed $example, int $statusCode = 200): ResponseDocSpec
    {
        $body = is_string($example) && $example !== ''
            ? $example
            : self::encodeXml($example !== [] && $example !== null ? $example : ['status' => 'ok']);

        return new ResponseDocSpec(
            mediaType: self::mediaType(),
            syntaxHint: ResponseDocSpec::SYNTAX_XML,
            exampleBody: $body,
            statusCode: $statusCode,
        );
    }

    public static function encodeXml(
        mixed $data,
        string $rootElement = 'response',
        string $itemElement = 'item',
        bool $prettyPrint = true,
    ): string {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = $prettyPrint;

        $root = $dom->createElement(self::sanitizeTagName($rootElement, 'response'));
        $dom->appendChild($root);

        self::appendValue($dom, $root, $data, self::sanitizeTagName($itemElement, 'item'));

        $xml = $dom->saveXML();
        return is_string($xml) ? $xml : '';
    }

    private static function appendValue(\DOMDocument $dom, \DOMElement $parent, mixed $value, string $itemElement): void
    {
        if (!is_array($value)) {
            $parent->appendChild($dom->createTextNode(self::stringifyScalar($value)));
            return;
        }

        foreach ($value as $key => $child) {
            $tagName = is_int($key) ? $itemElement : self::sanitizeTagName($key, $itemElement);
            $element = $dom->createElement($tagName);
            $parent->appendChild($element);
            self::appendValue($dom, $element, $child, $itemElement);
        }
    }

    private static function stringifyScalar(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_scalar($value)) {
            return (string) $value;
        }
        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE);
        return is_string($encoded) ? $encoded : '';
    }

    private static function sanitizeTagName(string $name, string $fallback): string
    {
        $clean = preg_replace('/[^A-Za-z0-9_.-]/', '_', $name);
        if (!is_string($clean) || $clean === '' || preg_match('/^[A-Za-z_]/', $clean) !== 1) {
            return $fallback;
        }
        return $clean;
    }
}
