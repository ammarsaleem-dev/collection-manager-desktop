<?php

namespace App\Services;

use App\Models\WhatsAppNotificationLog;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Throwable;

class WhatsAppCloudService
{
    public function sendToEmployee(User $user, string $eventKey, string $message): bool
    {
        $phone = preg_replace('/[^0-9]/', '', (string) $user->phone);

        $log = WhatsAppNotificationLog::firstOrCreate(
            ['event_key' => $eventKey.':'.$user->id],
            [
                'user_id' => $user->id,
                'recipient' => $phone ?: '',
                'message' => $message,
                'status' => $phone ? 'pending' : 'failed',
                'error' => $phone ? null : 'Employee phone number is not configured.',
            ]
        );
        if ($log->status === 'sent') return true;
        if (! $phone) {
            $log->update(['status' => 'failed', 'error' => 'Employee phone number is not configured.']);
            return false;
        }
        $log->update(['recipient' => $phone, 'error' => null]);

        $token = config('services.whatsapp.token');
        $phoneNumberId = config('services.whatsapp.phone_number_id');
        if (! $token || ! $phoneNumberId) {
            $log->update(['status' => 'failed', 'error' => 'WhatsApp Cloud API credentials are not configured.']);
            return false;
        }

        try {
            $response = Http::withToken($token)->acceptJson()->post(
                'https://graph.facebook.com/'.config('services.whatsapp.api_version').'/'.$phoneNumberId.'/messages',
                [
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => $phone,
                    ...(config('services.whatsapp.template_name')
                        ? [
                            'type' => 'template',
                            'template' => [
                                'name' => config('services.whatsapp.template_name'),
                                'language' => ['code' => config('services.whatsapp.template_language', 'ar')],
                                'components' => [[
                                    'type' => 'body',
                                    'parameters' => [['type' => 'text', 'text' => $message]],
                                ]],
                            ],
                        ]
                        : [
                            'type' => 'text',
                            'text' => ['preview_url' => false, 'body' => $message],
                        ]),
                ]
            );
            if (! $response->successful()) {
                $log->update(['status' => 'failed', 'error' => $response->body()]);
                return false;
            }
            $log->update(['status' => 'sent', 'provider_message_id' => data_get($response->json(), 'messages.0.id'), 'sent_at' => now(), 'error' => null]);
            return true;
        } catch (Throwable $exception) {
            $log->update(['status' => 'failed', 'error' => $exception->getMessage()]);
            return false;
        }
    }
}
