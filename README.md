# gemvc/response-xml

DOM-safe XML HTTP response package for [GEMVC](https://gemvc.de), implementing [`gemvc/response-contracts`](https://github.com/gemvc/response-contracts).

## Installation

```bash
composer require gemvc/response-xml
```

## Usage

```php
use Gemvc\Response\Xml\XmlResponse;

public function feed(): XmlResponse
{
    return XmlResponse::ok(['status' => 'ok', 'items' => [['id' => 1, 'name' => 'Alpha']]]);
}
```

## License

MIT
