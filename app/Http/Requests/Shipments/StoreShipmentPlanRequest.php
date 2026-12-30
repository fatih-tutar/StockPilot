<?php

namespace App\Http\Requests\Shipments;

use App\Models\Shipment;
use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreShipmentPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Shipment::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'vehicle_id' => ['required', 'integer', Rule::exists(Vehicle::class, 'id')],
            'weight_kg' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_id.required' => 'Firma seçin.',
            'vehicle_id.required' => 'Araç seçin.',
            'weight_kg.required' => 'Kilo bilgisi yazın.',
            'weight_kg.numeric' => 'Kilo sayısal olmalıdır.',
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('vehicle_id')) {
                    return;
                }

                $isDeliveryVehicle = Vehicle::query()
                    ->whereKey($this->integer('vehicle_id'))
                    ->where('is_delivery_vehicle', true)
                    ->exists();

                if (! $isDeliveryVehicle) {
                    $validator->errors()->add('vehicle_id', 'Teslimat aracı seçin.');
                }
            },
        ];
    }
}
