<?php

namespace Tests;

use App\Models\PriceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    private ?int $verifiedPriceEncoderId = null;

    private ?int $verifiedPriceReviewerId = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Create an explicitly approved observation with separate encoder/reviewer provenance.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function verifiedPrice(array $attributes): PriceRecord
    {
        $encoderId = $attributes['encoded_by_user_id'] ??= $this->verifiedPriceEncoderId
            ??= User::factory()->create()->id;
        $reviewerId = $attributes['verified_by_user_id'] ??= $this->verifiedPriceReviewerId
            ??= User::factory()->create()->id;

        if ((int) $encoderId === (int) $reviewerId) {
            $attributes['verified_by_user_id'] = User::factory()->create()->id;
        }

        return PriceRecord::create(array_merge([
            'status' => 'published',
            'verification_status' => 'approved',
            'verified_at' => now(),
            'verification_note' => 'Explicit test-fixture verification.',
        ], $attributes));
    }
}
