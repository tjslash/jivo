<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Crm\CrmAuthenticationException;
use App\Services\Crm\CrmTokenAuthenticator;
use App\Services\Crm\CrmUserSynchronizer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;

class CrmAuthenticationController extends Controller
{
    /**
     * Формирует адрес авторизации CRM и сохраняет состояние SSO в сессии.
     *
     * @param  Request  $request  Текущий HTTP-запрос и сессия браузера.
     * @return RedirectResponse Перенаправление пользователя на страницу входа CRM либо обратно на главную.
     */
    public function start(Request $request): RedirectResponse
    {
        $authorizationUrl = config('services.crm.authorization_url');
        $clientId = config('services.crm.client_id');
        $callbackUrl = route('auth.crm.callback');

        if (empty($authorizationUrl) || empty($clientId) || empty($callbackUrl)) {
            Log::error('Не настроен запуск аутентификации через CRM.');

            return redirect()->route('dashboard')->withErrors([
                'crm' => 'Вход через CRM временно недоступен.',
            ]);
        }

        $state = Str::random(64);
        $request->session()->put('crm_sso_state', $state);

        $redirectUrl = Uri::of($authorizationUrl)->withQuery([
            'client_id' => $clientId,
            'redirect_uri' => base64_encode($callbackUrl),
            'response_mode' => 'form_post',
            'state' => $state,
        ])->value();

        return redirect()->away($redirectUrl);
    }

    /**
     * Проверяет ответ CRM, синхронизирует пользователя и создаёт локальную сессию.
     *
     * @param  Request  $request  Запрос с токеном CRM и состоянием SSO.
     * @param  CrmTokenAuthenticator  $authenticator  Сервис проверки токена и получения данных пользователя.
     * @param  CrmUserSynchronizer  $synchronizer  Сервис создания или обновления пользователя.
     * @return RedirectResponse Перенаправление на главную страницу сессии либо сообщением об ошибке.
     */
    public function callback(
        Request $request,
        CrmTokenAuthenticator $authenticator,
        CrmUserSynchronizer $synchronizer,
    ): RedirectResponse {
        $validator = Validator::make($request->all(), [
            'token' => ['required', 'string', 'max:4096'],
            'state' => ['required', 'string', 'max:128'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('dashboard')->withErrors([
                'crm' => 'CRM вернула неполные данные для входа.',
            ]);
        }

        $validated = $validator->validated();
        $expectedState = $request->session()->get('crm_sso_state');
        $stateMatches = is_string($expectedState)
            && hash_equals($expectedState, $validated['state']);

        abort_unless(
            $stateMatches,
            419,
            'Проверка состояния авторизации CRM не пройдена.',
        );

        $request->session()->forget('crm_sso_state');

        try {
            $identity = $authenticator->authenticate($validated['token']);
        } catch (ConnectionException $exception) {
            Log::error('Не удалось подключиться к CRM для проверки токена.', [
                'exception' => $exception::class,
            ]);

            return redirect()->route('dashboard')->withErrors([
                'crm' => 'CRM временно недоступна. Повторите попытку позже.',
            ]);
        } catch (CrmAuthenticationException $exception) {
            Log::error('CRM вернула ошибку при проверке токена.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return redirect()->route('dashboard')->withErrors([
                'crm' => 'Не удалось подтвердить вход через CRM.',
            ]);
        }

        if ($identity === null) {
            return redirect()->route('dashboard')->withErrors([
                'crm' => 'Токен CRM недействителен или истёк. Начните вход заново.',
            ]);
        }

        $user = $synchronizer->synchronize($identity);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
