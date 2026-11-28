<?php

namespace Modules\TradeMarks\Database\Factories;

use Modules\TradeMarks\Entities\POASignature;
use Modules\TradeMarks\Entities\POATemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class POASignatureFactory extends Factory
{
    protected $model = POASignature::class;

    public function definition()
    {
        return [
            'poa_template_id' => POATemplate::factory(),
            'document_reference' => 'POA-' . strtoupper($this->faker->bothify('??##??##')) . '-' . now()->format('Ymd'),
            'variables_data' => [
                'client_name' => $this->faker->name(),
                'date' => now()->format('Y-m-d'),
            ],
            'signature_data' => 'data:image/png;base64,' . base64_encode($this->faker->text(100)),
            'signer_name' => $this->faker->name(),
            'signer_email' => $this->faker->safeEmail(),
            'signer_ip' => $this->faker->ipv4(),
            'signer_user_agent' => $this->faker->userAgent(),
            'signed_at' => now(),
            'signed_by' => User::factory(),
            'signature_notes' => $this->faker->sentence(),
            'is_verified' => false,
            'verification_code' => strtoupper(substr(md5(uniqid()), 0, 8)),
        ];
    }

    public function verified()
    {
        return $this->state(function (array $attributes) {
            return [
                'is_verified' => true,
            ];
        });
    }

    public function withoutUser()
    {
        return $this->state(function (array $attributes) {
            return [
                'signed_by' => null,
            ];
        });
    }
}






