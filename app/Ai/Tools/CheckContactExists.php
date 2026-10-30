<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Tools\Request;
use Stringable;

class CheckContactExists extends SupportBotTool
{
    public function description(): Stringable|string
    {
        return 'Проверяет наличие контакта клиента в локальной CRM-синхронизации.';
    }

    public function handle(Request $request): Stringable|string
    {
        $arguments = $request->validate([
            'phone_or_email' => ['required', 'string', 'max:191'],
        ]);
        $value = trim($arguments['phone_or_email']);
        $client = $this->chat->client()->where(function ($query) use ($value): void {
            $query->where('phone', $value)->orWhere('email', $value);
        })->first();
        $result = $client === null ? null : [
            'id' => $client->id,
            'name' => $client->name,
            'phone' => $client->phone,
            'email' => $client->email,
        ];
        $this->audit($arguments, $result);

        return json_encode(['contact' => $result], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * Возвращает схему аргументов инструмента.
     *
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return ['phone_or_email' => $schema->string()->required()];
    }
}
