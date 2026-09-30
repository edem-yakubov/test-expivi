<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Model;

final readonly class TextContent implements PostContent
{
    public function __construct(public PostText $text) {}

    public function type(): PostType
    {
        return PostType::Text;
    }

    public function text(): PostText
    {
        return $this->text;
    }
}
