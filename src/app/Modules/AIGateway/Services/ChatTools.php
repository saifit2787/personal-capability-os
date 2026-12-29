<?php

namespace App\Modules\AIGateway\Services;

/** Registry tool yang ditawarkan ke model saat opsi tools diaktifkan. */
class ChatTools
{
    public function __construct(
        private ProjectFileTools $files,
        private BrowserTools $browser,
    ) {}

    public function definitions(): array
    {
        $definitions = $this->files->definitions();
        if (config('browser_tools.enabled', true)) {
            $definitions = array_merge($definitions, $this->browser->definitions());
        }

        return $definitions;
    }

    public function execute(string $name, array $arguments): array
    {
        if ($this->browser->handles($name)) {
            return $this->browser->execute($name, $arguments);
        }

        return $this->files->execute($name, $arguments);
    }
}
