<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use SensitiveParameter;

class CustomLogin extends BaseLogin
{
    protected function getAuthenticateFormAction(): Action
    {
        return Action::make('authenticate')
            ->label('පිවිසෙන්න (Sign In)')
            ->submit('authenticate')
            ->extraAttributes([
                'class' => '!w-full !bg-emerald-700 hover:!bg-emerald-800 !text-white !font-bold !py-2.5 !px-4 !rounded-xl !text-sm !shadow-md cursor-pointer !transition !duration-200',
            ]);
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('විද්‍යුත් තැපෑල හෝ දුරකථන අංකය (Email or Mobile Phone)')
            ->placeholder('superadmin@govipola.lk හෝ 0700000001')
            ->required()
            ->autocomplete()
            ->autofocus();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $login = trim($data['email']);

        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            return [
                'email' => $login,
                'password' => $data['password'],
            ];
        }

        $phone = User::normalizePhone($login);

        return [
            'phone' => $phone,
            'password' => $data['password'],
        ];
    }

    public function getSubheading(): string | Htmlable | null
    {
        if (config('app.env') === 'local' && (bool) config('app.qa_switcher_enabled', false)) {
            return new HtmlString('
                <div class="mt-4 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-xs text-emerald-900 text-left shadow-sm dark:bg-emerald-950/60 dark:border-emerald-800 dark:text-emerald-200">
                    <p class="font-bold text-sm text-emerald-800 dark:text-emerald-300 mb-2">🔑 සංවර්ධන පරිපාලක පිවිසුම් (Demo Admin Logins):</p>
                    <div class="space-y-1.5 font-mono">
                        <div class="flex items-center justify-between">
                            <span>🛡️ <b>Super Admin:</b> superadmin@govipola.lk</span>
                            <a href="/qa/switch/super_admin" class="font-bold text-emerald-700 underline dark:text-emerald-300 hover:text-emerald-900">[1-Click Login]</a>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>⚖️ <b>Moderator:</b> moderator@govipola.lk</span>
                            <a href="/qa/switch/moderator" class="font-bold text-emerald-700 underline dark:text-emerald-300 hover:text-emerald-900">[1-Click Login]</a>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>💳 <b>Finance:</b> finance@govipola.lk</span>
                            <a href="/qa/switch/finance" class="font-bold text-emerald-700 underline dark:text-emerald-300 hover:text-emerald-900">[1-Click Login]</a>
                        </div>
                        <p class="text-[11px] text-gray-700 dark:text-gray-300 pt-1 border-t border-emerald-200 dark:border-emerald-800 font-sans">
                            මුරපදය (Password): <code class="font-bold">AdminSecure@2026!</code> (දුරකථන අංකයෙන්ද පිවිසිය හැක: <code>0700000001</code>)
                        </p>
                    </div>
                </div>
            ');
        }

        return parent::getSubheading();
    }
}
