<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Model;

/**
 * Sites whose videos may be linked, e.g. ["youtube.com", "vimeo.com"]; subdomains (www., m., player.) are included.
 * An empty list allows any site. The values come from configuration, so the domain stays configuration-agnostic.
 */
final readonly class AllowedVideoHosts
{
    /** @var list<string> */
    public array $domains;

    /**
     * @param  array<array-key, string>  $domains
     */
    public function __construct(array $domains)
    {
        $this->domains = array_values(array_filter(array_map(
            fn (string $domain): string => strtolower(trim($domain)),
            $domains,
        )));
    }

    public function allows(string $host): bool
    {
        if ($this->domains === []) {
            return true;
        }

        foreach ($this->domains as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }
}
