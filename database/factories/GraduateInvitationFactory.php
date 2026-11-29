<?php

namespace Database\Factories;

use App\Models\GraduateInvitation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An invitation that was emailed. Use GraduateFactory::invited() to make a
 * graduate with one.
 *
 * @extends Factory<GraduateInvitation>
 */
class GraduateInvitationFactory extends Factory
{
    protected $model = GraduateInvitation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'token' => GraduateInvitation::newToken(),
            'status' => 'sent',
            'sent_at' => now()->subDays(fake()->numberBetween(1, 60)),
            'reminder_count' => 0,
        ];
    }
}
