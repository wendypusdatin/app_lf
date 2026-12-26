<?php

namespace Database\Seeders;

use App\Models\LibraryPolicy;
use App\Enums\PolicyTier;
use Illuminate\Database\Seeder;

class LibraryPolicySeeder extends Seeder
{
    public function run(): void
    {
        $policies = [
            // PHP
            ['name' => 'laravel/framework', 'language' => 'php', 'tier' => PolicyTier::GOLD, 'allowed_versions' => ['>=10.0'], 'reason' => null, 'replacement_suggestion' => null],
            ['name' => 'guzzlehttp/guzzle', 'language' => 'php', 'tier' => PolicyTier::GOLD, 'allowed_versions' => ['>=7.0'], 'reason' => null, 'replacement_suggestion' => null],
            
            // JavaScript
            ['name' => 'lodash', 'language' => 'javascript', 'tier' => PolicyTier::GOLD, 'allowed_versions' => ['>=4.17.21'], 'reason' => null, 'replacement_suggestion' => null],
            ['name' => 'axios', 'language' => 'javascript', 'tier' => PolicyTier::GOLD, 'allowed_versions' => null, 'reason' => null, 'replacement_suggestion' => null],
            ['name' => 'moment', 'language' => 'javascript', 'tier' => PolicyTier::SILVER, 'allowed_versions' => null, 'reason' => 'Sudah tidak dirawat aktif, gunakan dayjs sebagai pengganti', 'replacement_suggestion' => 'dayjs'],
            
            // Python
            ['name' => 'requests', 'language' => 'python', 'tier' => PolicyTier::GOLD, 'allowed_versions' => null, 'reason' => null, 'replacement_suggestion' => null],
            ['name' => 'pycrypto', 'language' => 'python', 'tier' => PolicyTier::BLACKLIST, 'allowed_versions' => null, 'reason' => 'Abandoned & memiliki CVE kritis yang tidak dipatch', 'replacement_suggestion' => 'pycryptodome'],
            ['name' => 'flask', 'language' => 'python', 'tier' => PolicyTier::GOLD, 'allowed_versions' => ['>=2.0'], 'reason' => null, 'replacement_suggestion' => null],
            
            // Java
            ['name' => 'org.springframework.boot:spring-boot-starter', 'language' => 'java', 'tier' => PolicyTier::GOLD, 'allowed_versions' => ['>=3.0'], 'reason' => null, 'replacement_suggestion' => null],
            ['name' => 'org.apache.logging.log4j:log4j-core', 'language' => 'java', 'tier' => PolicyTier::BLACKLIST, 'allowed_versions' => ['<2.17.0'], 'reason' => 'Log4Shell vulnerability (CVE-2021-44228)', 'replacement_suggestion' => 'log4j-slf4j-impl >=2.17.0'],
        ];

        foreach ($policies as $policy) {
            LibraryPolicy::updateOrCreate(
                ['name' => $policy['name'], 'language' => $policy['language']],
                $policy
            );
        }

        $this->command->info('Library policies seeded successfully!');
    }
}