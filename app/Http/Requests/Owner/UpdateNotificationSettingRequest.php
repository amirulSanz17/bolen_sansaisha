<?php

namespace App\Http\Requests\Owner;

use App\Models\NotificationSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateNotificationSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'triggers' => ['present', 'array'],
            'triggers.*' => ['string', Rule::in(array_keys(NotificationSetting::TRIGGERS))],
            'priority_mode' => ['required', Rule::in(array_keys(NotificationSetting::PRIORITY_MODES))],
            'recipient_roles' => ['present', 'array'],
            'recipient_roles.*' => ['string', Rule::in(array_keys(NotificationSetting::RECIPIENT_ROLES))],
            'due_soon_hours' => ['required', 'integer', 'min:1', 'max:24'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (
                    is_array($this->input('triggers'))
                    && $this->input('triggers') !== []
                    && empty($this->input('recipient_roles'))
                ) {
                    $validator->errors()->add('recipient_roles', 'Pilih setidaknya satu penerima saat notifikasi aktif.');
                }
            },
        ];
    }
}
