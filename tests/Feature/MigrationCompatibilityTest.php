<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Tok3\SectionEngineAudience\Tests\TestCase;

class MigrationCompatibilityTest extends TestCase
{
    public function test_offer_test_run_indexes_have_explicit_mysql_safe_names(): void
    {
        $migration = file_get_contents(__DIR__.'/../../database/migrations/create_section_engine_audience_offer_test_runs_table.php.stub');

        $this->assertIsString($migration);
        $this->assertStringContainsString("->unique('sea_audience_test_confirmation_unique')", $migration);
        $this->assertStringContainsString("->unique('sea_audience_test_access_unique')", $migration);
        $this->assertStringContainsString("->index('sea_audience_test_confirmation_expiry')", $migration);
        $this->assertStringContainsString("->index('sea_audience_test_access_expiry')", $migration);
    }
}
