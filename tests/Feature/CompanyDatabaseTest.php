<?php

namespace Tests\Feature;

use Illuminate\Support\ConfigurationUrlParser;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use Tests\TestCase;

class CompanyDatabaseTest extends TestCase
{
    #[WithEnvironmentVariable('DCTR_COMPANY_DATABASE', 'dctr_company')]
    #[WithEnvironmentVariable('DB_URL', 'postgresql://user:example%40test@db.example:6543/postgres?sslmode=require')]
    public function test_company_target_overrides_only_the_database_in_the_url(): void
    {
        $connection = $this->postgresConfig();

        $this->assertSame('dctr_company', $connection['database']);
        $this->assertSame('db.example', $connection['host']);
        $this->assertSame(6543, $connection['port']);
        $this->assertSame('example@test', $connection['password']);
        $this->assertSame('require', $connection['sslmode']);
    }

    #[WithEnvironmentVariable('DCTR_COMPANY_DATABASE', 'dctr_company')]
    #[WithEnvironmentVariable('DB_DATABASE', 'postgres')]
    #[WithEnvironmentVariable('DB_URL', '')]
    public function test_company_target_works_with_individual_connection_settings(): void
    {
        $this->assertSame('dctr_company', $this->postgresConfig()['database']);
    }

    #[WithEnvironmentVariable('DCTR_COMPANY_DATABASE', '')]
    #[WithEnvironmentVariable('DB_URL', 'pgsql://db.example/preview')]
    public function test_other_environments_keep_their_database(): void
    {
        $this->assertSame('preview', $this->postgresConfig()['database']);
    }

    private function postgresConfig(): array
    {
        return (new ConfigurationUrlParser)->parseConfiguration(config('database.connections.pgsql'));
    }
}
