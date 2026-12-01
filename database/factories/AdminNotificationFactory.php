<?php

namespace Database\Factories;

use App\Models\AdminNotification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdminNotification>
 */
class AdminNotificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'whatsapp_enquiry',
            'title' => 'New WhatsApp enquiry',
            'message' => 'A customer opened WhatsApp enquiry for a product.',
            'data' => [],
            'read_at' => null,
        ];
    }
}
