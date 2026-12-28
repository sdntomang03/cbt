<?php

namespace Tests\Unit;

use App\Support\HtmlSanitizer;
use Tests\TestCase;

class HtmlSanitizerTest extends TestCase
{
    public function test_script_and_event_handlers_are_removed(): void
    {
        $clean = HtmlSanitizer::clean(
            '<p onclick="alert(1)">Aman <strong>teks</strong></p><script>alert("xss")</script>'
        );

        $this->assertStringContainsString('<p>Aman <strong>teks</strong></p>', $clean);
        $this->assertStringNotContainsString('<script', strtolower($clean));
        $this->assertStringNotContainsString('onclick', strtolower($clean));
    }

    public function test_javascript_link_is_removed(): void
    {
        $clean = HtmlSanitizer::clean('<a href="javascript:alert(1)">tautan</a>');

        $this->assertStringNotContainsString('javascript:', strtolower($clean));
    }
}
